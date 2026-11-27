<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tasks;

use App\Containers\FinanceSection\Transaction\Data\DTO\UpdateTransactionDto;
use App\Containers\FinanceSection\Transaction\Data\Repositories\TransactionRepository;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Tasks\Task as ParentTask;

class UpdateTransactionTask extends ParentTask
{
    public function __construct(
        private readonly TransactionRepository $transactionRepository,
    ) {}

    public function run(Transaction $transaction, UpdateTransactionDto $dto): Transaction
    {
        $attributes = $this->transactionRepository->attributesFromUpdateDto($dto);

        if (array_key_exists('counterparty', $attributes) && is_string($attributes['counterparty'])) {
            $attributes['counterparty'] = trim($attributes['counterparty']);
        }

        return $this->transactionRepository->update($transaction, $attributes);
    }
}
