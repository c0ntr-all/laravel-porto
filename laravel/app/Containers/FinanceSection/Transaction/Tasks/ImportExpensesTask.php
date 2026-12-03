<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tasks;

use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Containers\FinanceSection\Counterparty\Tasks\FindOrCreateCounterpartyByNameTask;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\OperationType\Tasks\FindOrCreateOperationTypeByNameTask;
use App\Containers\FinanceSection\Transaction\Data\DTO\CreateTransactionDto;
use App\Containers\FinanceSection\Transaction\Data\DTO\ImportExpensesDto;
use App\Containers\FinanceSection\Transaction\Data\DTO\ImportExpensesResult;
use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\DB;

class ImportExpensesTask extends ParentTask
{
    public function __construct(
        private readonly ParseExpenseCsvTask $parseExpenseCsvTask,
        private readonly FindOrCreateCounterpartyByNameTask $findOrCreateCounterpartyByNameTask,
        private readonly FindOrCreateOperationTypeByNameTask $findOrCreateOperationTypeByNameTask,
        private readonly CreateTransactionTask $createTransactionTask,
    ) {}

    public function run(ImportExpensesDto $dto): ImportExpensesResult
    {
        $rows = $this->parseExpenseCsvTask->run($dto->contents);

        return DB::transaction(function () use ($rows, $dto): ImportExpensesResult {
            /** @var array<string, Counterparty> $counterparties */
            $counterparties = [];
            /** @var array<string, OperationType> $operationTypes */
            $operationTypes = [];
            /** @var list<Transaction> $transactions */
            $transactions = [];
            $counterpartiesCreated = 0;
            $operationTypesCreated = 0;

            foreach ($rows as $row) {
                $counterpartyKey = mb_strtolower($row->counterparty_name);
                $operationKey = mb_strtolower($row->operation_name);

                if (! isset($counterparties[$counterpartyKey])) {
                    $counterparty = $this->findOrCreateCounterpartyByNameTask->run($dto->user_id, $row->counterparty_name);
                    $counterparties[$counterpartyKey] = $counterparty;

                    if ($counterparty->wasRecentlyCreated) {
                        $counterpartiesCreated++;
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
                    'direction' => TransactionDirectionEnum::EXPENSE,
                    'counterparty_id' => $counterparties[$counterpartyKey]->id,
                    'operation_type_id' => $operationTypes[$operationKey]->id,
                    'occurred_on' => $row->occurred_on,
                    'occurred_time' => null,
                ]));
            }

            return new ImportExpensesResult($transactions, $counterpartiesCreated, $operationTypesCreated);
        });
    }
}
