<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tasks;

use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Tasks\Task as ParentTask;

class UpdateTransactionNoteTask extends ParentTask
{
    public function run(Transaction $transaction, ?string $note): Transaction
    {
        $note = $note === null ? null : trim($note);

        if ($note === '') {
            $note = null;
        }

        $transaction->note = $note;
        $transaction->save();

        return $transaction->load([
            'correspondent.spendingAssignment.category',
            'operationType',
            'spendingAssignment.category',
            'bonusTransactions',
        ]);
    }
}
