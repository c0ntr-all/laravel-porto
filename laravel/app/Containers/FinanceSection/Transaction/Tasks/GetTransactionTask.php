<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tasks;

use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Tasks\Task as ParentTask;

class GetTransactionTask extends ParentTask
{
    public function run(Transaction $transaction): Transaction
    {
        $transaction->load([
            'correspondent.spendingAssignment.category',
            'operationType',
            'spendingAssignment.category',
            'bonusTransactions',
        ]);

        return $transaction;
    }
}
