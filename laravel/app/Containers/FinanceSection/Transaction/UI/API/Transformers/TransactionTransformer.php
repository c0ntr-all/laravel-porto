<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\API\Transformers;

use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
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
            'counterparty_id' => (string) $transaction->counterparty_id,
            'operation_type_id' => (string) $transaction->operation_type_id,
            'counterparty' => $this->dictionary($transaction->counterparty),
            'operation_type' => $this->dictionary($transaction->operationType),
            'occurred_on' => $transaction->occurred_on?->format(Transaction::DATE_FORMAT),
            'occurred_time' => $transaction->formattedTime(),
            'created_at' => $transaction->created_at?->format(Transaction::TIMESTAMP_FORMAT),
            'updated_at' => $transaction->updated_at?->format(Transaction::TIMESTAMP_FORMAT),
        ];
    }

    /**
     * @return array{id: string, name: string, key: string}|null
     */
    private function dictionary(Counterparty|OperationType|null $model): ?array
    {
        if ($model === null) {
            return null;
        }

        return [
            'id' => (string) $model->id,
            'name' => $model->name,
            'key' => $model->key,
        ];
    }
}
