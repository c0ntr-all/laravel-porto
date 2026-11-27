<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\API\Transformers;

use App\Containers\FinanceSection\Transaction\Models\Transaction;
use League\Fractal\TransformerAbstract;

class TransactionTransformer extends TransformerAbstract
{
    public function transform(Transaction $transaction): array
    {
        return [
            'id' => (string) $transaction->id,
            'amount' => (string) $transaction->amount,
            'direction' => $transaction->direction->value,
            'counterparty' => $transaction->counterparty,
            'operation_type' => $transaction->operation_type->value,
            'occurred_on' => $transaction->occurred_on?->format(Transaction::DATE_FORMAT),
            'occurred_time' => $transaction->formattedTime(),
            'created_at' => $transaction->created_at?->format(Transaction::TIMESTAMP_FORMAT),
            'updated_at' => $transaction->updated_at?->format(Transaction::TIMESTAMP_FORMAT),
        ];
    }
}
