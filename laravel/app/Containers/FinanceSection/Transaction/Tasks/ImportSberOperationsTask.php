<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tasks;

use App\Containers\FinanceSection\BonusTransaction\Models\BonusTransaction;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\Correspondent\Tasks\FindOrCreateCorrespondentByNameTask;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\OperationType\Tasks\FindOrCreateOperationTypeByNameTask;
use App\Containers\FinanceSection\Transaction\Data\DTO\CreateTransactionDto;
use App\Containers\FinanceSection\Transaction\Data\DTO\ImportSberOperationsDto;
use App\Containers\FinanceSection\Transaction\Data\DTO\ImportSberOperationsResult;
use App\Containers\FinanceSection\Transaction\Data\Repositories\TransactionRepository;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\DB;

class ImportSberOperationsTask extends ParentTask
{
    public function __construct(
        private readonly ParseSberOperationsTask $parseSberOperationsTask,
        private readonly FindOrCreateCorrespondentByNameTask $findOrCreateCorrespondentByNameTask,
        private readonly FindOrCreateOperationTypeByNameTask $findOrCreateOperationTypeByNameTask,
        private readonly CreateTransactionTask $createTransactionTask,
        private readonly TransactionRepository $transactionRepository,
    ) {}

    public function run(ImportSberOperationsDto $dto): ImportSberOperationsResult
    {
        $rows = $this->parseSberOperationsTask->run($dto->contents);

        return DB::transaction(function () use ($rows, $dto): ImportSberOperationsResult {
            /** @var array<string, Correspondent> $correspondents */
            $correspondents = [];
            /** @var array<string, OperationType> $operationTypes */
            $operationTypes = [];
            /** @var list<Transaction> $transactions */
            $transactions = [];
            $correspondentsCreated = 0;
            $operationTypesCreated = 0;
            $bonusesCreated = 0;
            $skipped = 0;

            foreach ($rows as $row) {
                if ($this->transactionRepository->externalIdExists($dto->user_id, $row->externalId)) {
                    $skipped++;

                    continue;
                }

                $correspondentKey = mb_strtolower($row->correspondentName);
                $operationKey = mb_strtolower($row->operationName);

                if (! isset($correspondents[$correspondentKey])) {
                    $correspondent = $this->findOrCreateCorrespondentByNameTask->run($dto->user_id, $row->correspondentName);
                    $correspondents[$correspondentKey] = $correspondent;

                    if ($correspondent->wasRecentlyCreated) {
                        $correspondentsCreated++;
                    }
                }

                if (! isset($operationTypes[$operationKey])) {
                    $operationType = $this->findOrCreateOperationTypeByNameTask->run($dto->user_id, $row->operationName);
                    $operationTypes[$operationKey] = $operationType;

                    if ($operationType->wasRecentlyCreated) {
                        $operationTypesCreated++;
                    }
                }

                $transaction = $this->createTransactionTask->run(CreateTransactionDto::from([
                    'user_id' => $dto->user_id,
                    'correspondent_id' => $correspondents[$correspondentKey]->id,
                    'operation_type_id' => $operationTypes[$operationKey]->id,
                    'is_nfc' => $row->isNfc,
                    'external_transaction_id' => $row->externalId,
                    'card' => $row->card,
                    'amount' => $row->amount,
                    'currency' => $row->currency,
                    'state' => $row->state,
                    'payment_type' => $row->paymentType,
                    'balance_after_transaction' => $row->balanceAfter,
                    'date' => $row->date,
                    'time' => $row->time,
                ]));
                $transactions[] = $transaction;

                foreach ($row->bonuses as $bonus) {
                    BonusTransaction::query()->create([
                        'transaction_id' => $transaction->id,
                        'name' => $bonus->name,
                        'income' => $bonus->income,
                        'outcome' => $bonus->outcome,
                    ]);
                    $bonusesCreated++;
                }
            }

            return new ImportSberOperationsResult(
                $transactions,
                $correspondentsCreated,
                $operationTypesCreated,
                $bonusesCreated,
                $skipped,
            );
        });
    }
}
