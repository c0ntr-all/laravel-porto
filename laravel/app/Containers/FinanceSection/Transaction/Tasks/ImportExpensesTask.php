<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tasks;

use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\Correspondent\Tasks\FindOrCreateCorrespondentByNameTask;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\OperationType\Tasks\FindOrCreateOperationTypeByNameTask;
use App\Containers\FinanceSection\Transaction\Data\DTO\CreateTransactionDto;
use App\Containers\FinanceSection\Transaction\Data\DTO\ExpenseCsvRowDto;
use App\Containers\FinanceSection\Transaction\Data\DTO\ImportExpensesDto;
use App\Containers\FinanceSection\Transaction\Data\DTO\ImportExpensesResult;
use App\Containers\FinanceSection\Transaction\Data\Repositories\TransactionRepository;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\DB;

class ImportExpensesTask extends ParentTask
{
    public function __construct(
        private readonly ParseExpenseCsvTask $parseExpenseCsvTask,
        private readonly FindOrCreateCorrespondentByNameTask $findOrCreateCorrespondentByNameTask,
        private readonly FindOrCreateOperationTypeByNameTask $findOrCreateOperationTypeByNameTask,
        private readonly CreateTransactionTask $createTransactionTask,
        private readonly TransactionRepository $transactionRepository,
    ) {}

    public function run(ImportExpensesDto $dto): ImportExpensesResult
    {
        $rows = $this->parseExpenseCsvTask->run($dto->contents);

        return DB::transaction(function () use ($rows, $dto): ImportExpensesResult {
            /** @var array<string, Correspondent> $correspondents */
            $correspondents = [];
            /** @var array<string, OperationType> $operationTypes */
            $operationTypes = [];
            /** @var list<Transaction> $transactions */
            $transactions = [];
            /** @var array<string, int> $occurrences */
            $occurrences = [];
            $correspondentsCreated = 0;
            $operationTypesCreated = 0;
            $skipped = 0;

            foreach ($rows as $row) {
                $fingerprint = $this->fingerprint($row);
                $occurrences[$fingerprint] = ($occurrences[$fingerprint] ?? 0) + 1;
                $externalId = $this->externalId($fingerprint, $occurrences[$fingerprint]);

                if ($this->transactionRepository->externalIdExists($dto->user_id, $externalId)) {
                    $skipped++;

                    continue;
                }

                $correspondentKey = mb_strtolower($row->correspondent_name);
                $operationKey = mb_strtolower($row->operation_name);

                if (! isset($correspondents[$correspondentKey])) {
                    $correspondent = $this->findOrCreateCorrespondentByNameTask->run($dto->user_id, $row->correspondent_name);
                    $correspondents[$correspondentKey] = $correspondent;

                    if ($correspondent->wasRecentlyCreated) {
                        $correspondentsCreated++;
                    }
                }

                if (! isset($operationTypes[$operationKey])) {
                    $operationType = $this->findOrCreateOperationTypeByNameTask->run($dto->user_id, $row->operation_name);
                    $operationTypes[$operationKey] = $operationType;

                    if ($operationType->wasRecentlyCreated) {
                        $operationTypesCreated++;
                    }
                }

                $transactions[] = $this->createTransactionTask->run(CreateTransactionDto::from([
                    'user_id' => $dto->user_id,
                    'amount' => $row->amount,
                    'correspondent_id' => $correspondents[$correspondentKey]->id,
                    'operation_type_id' => $operationTypes[$operationKey]->id,
                    'external_transaction_id' => $externalId,
                    'date' => $row->date,
                    'time' => null,
                ]));
            }

            return new ImportExpensesResult($transactions, $correspondentsCreated, $operationTypesCreated, $skipped);
        });
    }

    private function fingerprint(ExpenseCsvRowDto $row): string
    {
        return hash('sha256', implode('|', [
            $row->date,
            mb_strtolower(trim($row->correspondent_name)),
            mb_strtolower(trim($row->operation_name)),
            $row->amount ?? '',
        ]));
    }

    private function externalId(string $fingerprint, int $occurrence): string
    {
        return 'csv:'.substr($fingerprint, 0, 36).':'.$occurrence;
    }
}
