<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\API\Transformers;

use App\Containers\FinanceSection\BonusTransaction\Models\BonusTransaction;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use League\Fractal\TransformerAbstract;

class TransactionTransformer extends TransformerAbstract
{
    public function transform(Transaction $transaction): array
    {
        return [
            'id' => (string) $transaction->id,
            'is_nfc' => $transaction->is_nfc,
            'external_transaction_id' => $transaction->external_transaction_id,
            'correspondent_id' => (string) $transaction->correspondent_id,
            'operation_type_id' => (string) $transaction->operation_type_id,
            'correspondent' => $this->dictionary($transaction->correspondent),
            'operation_type' => $this->dictionary($transaction->operationType),
            'card' => $transaction->card,
            'amount' => $transaction->amount,
            'currency' => $transaction->currency,
            'direction' => $transaction->direction?->value,
            'state' => $transaction->state->value,
            'payment_type' => $transaction->payment_type?->value,
            'balance_after_transaction' => $transaction->balance_after_transaction,
            'date' => $transaction->date?->format(Transaction::DATE_FORMAT),
            'time' => $transaction->formattedTime(),
            'note' => $transaction->note,
            'spending_category' => $transaction->effectiveSpendingCategory(),
            'bonuses' => $this->bonuses($transaction),
            'created_at' => $transaction->created_at?->format(Transaction::TIMESTAMP_FORMAT),
            'updated_at' => $transaction->updated_at?->format(Transaction::TIMESTAMP_FORMAT),
        ];
    }

    /**
     * @return array{id: string, name: string, key: string}|null
     */
    private function dictionary(Correspondent|OperationType|null $model): ?array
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

    /**
     * @return list<array{id: string, name: string, income: string, outcome: string}>
     */
    private function bonuses(Transaction $transaction): array
    {
        if (! $transaction->relationLoaded('bonusTransactions')) {
            return [];
        }

        return $transaction->bonusTransactions
            ->map(fn (BonusTransaction $bonus): array => [
                'id' => (string) $bonus->id,
                'name' => $bonus->name,
                'income' => (string) $bonus->income,
                'outcome' => (string) $bonus->outcome,
            ])
            ->values()
            ->all();
    }
}
