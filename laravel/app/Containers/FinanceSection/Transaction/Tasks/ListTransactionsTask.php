<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tasks;

use App\Containers\FinanceSection\Transaction\Data\DTO\ListTransactionsDto;
use App\Containers\FinanceSection\Transaction\Data\Repositories\TransactionRepository;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Pagination\CursorPaginator;

class ListTransactionsTask extends ParentTask
{
    public function __construct(
        private readonly TransactionRepository $transactionRepository,
    ) {}

    public function run(ListTransactionsDto $dto): CursorPaginator
    {
        return $this->transactionRepository->list($dto->user_id, $dto->per_page);
    }
}
