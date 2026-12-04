<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\Repositories;

use App\Containers\FinanceSection\Transaction\Data\DTO\CreateTransactionDto;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\QueryBuilder\QueryBuilder;
use Illuminate\Pagination\CursorPaginator;
use Spatie\QueryBuilder\AllowedFilter;

class TransactionRepository
{
    public function list(int $userId, int $perPage): CursorPaginator
    {
        return QueryBuilder::for(
            Transaction::query()
                ->forUser($userId)
                ->with(['correspondent', 'operationType']),
        )
            ->allowedFilters([
                AllowedFilter::exact('direction'),
                AllowedFilter::exact('currency'),
                AllowedFilter::exact('state'),
                AllowedFilter::exact('payment_type'),
                AllowedFilter::exact('is_nfc'),
                AllowedFilter::exact('operation_type_id'),
                AllowedFilter::exact('correspondent_id'),
                AllowedFilter::callback('operation_type', function ($query, mixed $value): void {
                    if (! is_string($value) || $value === '') {
                        return;
                    }

                    $like = $this->like($value);
                    $query->whereHas('operationType', function ($relation) use ($value, $like): void {
                        $relation->where(function ($inner) use ($value, $like): void {
                            $inner->where('key', $value)
                                ->orWhere('name', 'like', $like);
                        });
                    });
                }),
                AllowedFilter::callback('correspondent', function ($query, mixed $value): void {
                    if (! is_string($value) || $value === '') {
                        return;
                    }

                    $like = $this->like($value);
                    $query->whereHas('correspondent', function ($relation) use ($like): void {
                        $relation->where('name', 'like', $like);
                    });
                }),
                AllowedFilter::callback('date_from', function ($query, mixed $value): void {
                    if (is_string($value) && $value !== '') {
                        $query->where('date', '>=', $value);
                    }
                }),
                AllowedFilter::callback('date_to', function ($query, mixed $value): void {
                    if (is_string($value) && $value !== '') {
                        $query->where('date', '<=', $value);
                    }
                }),
            ])
            ->allowedSorts(['amount', 'date', 'balance_after_transaction', 'created_at', 'updated_at', 'id'])
            ->defaultSort('-date', '-id')
            ->cursorPaginate($perPage);
    }

    public function create(CreateTransactionDto $dto): Transaction
    {
        $transaction = Transaction::query()->create([
            'user_id' => $dto->user_id,
            'correspondent_id' => $dto->correspondent_id,
            'operation_type_id' => $dto->operation_type_id,
            'is_nfc' => $dto->is_nfc,
            'external_transaction_id' => $dto->external_transaction_id,
            'card' => $dto->card,
            'amount' => $this->normalizeAmount($dto->amount),
            'currency' => $dto->currency,
            'state' => $dto->state,
            'payment_type' => $dto->payment_type,
            'balance_after_transaction' => $this->normalizeAmount($dto->balance_after_transaction),
            'date' => $dto->date,
            'time' => $dto->time,
        ]);

        $transaction->refresh();

        return $transaction->load(['correspondent', 'operationType']);
    }

    public function externalIdExists(int $userId, string $externalId): bool
    {
        return Transaction::withTrashed()
            ->forUser($userId)
            ->where('external_transaction_id', $externalId)
            ->exists();
    }

    public function delete(Transaction $transaction): bool
    {
        return (bool) $transaction->delete();
    }

    private function normalizeAmount(string|float|int|null $amount): ?string
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        return number_format((float) $amount, 2, '.', '');
    }

    private function like(string $value): string
    {
        return '%'.addcslashes($value, '%_\\').'%';
    }
}
