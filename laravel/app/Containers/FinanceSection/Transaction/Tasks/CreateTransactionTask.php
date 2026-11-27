<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tasks;

use App\Containers\FinanceSection\Transaction\Data\DTO\CreateTransactionDto;
use App\Containers\FinanceSection\Transaction\Data\Repositories\TransactionRepository;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Tasks\Task as ParentTask;

class CreateTransactionTask extends ParentTask
{
    public function __construct(
        private readonly TransactionRepository $transactionRepository,
    ) {}

    public function run(CreateTransactionDto $dto): Transaction
    {
        $dto->counterparty = trim($dto->counterparty);

        return $this->transactionRepository->create($dto);
    }
}
