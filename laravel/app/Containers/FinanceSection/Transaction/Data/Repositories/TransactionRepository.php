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
                ->with(['counterparty', 'operationType']),
        )
            ->allowedFilters([
                AllowedFilter::exact('direction'),
                AllowedFilter::exact('operation_type_id'),
                AllowedFilter::exact('counterparty_id'),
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
                AllowedFilter::callback('counterparty', function ($query, mixed $value): void {
                    if (! is_string($value) || $value === '') {
                        return;
                    }

                    $like = $this->like($value);
                    $query->whereHas('counterparty', function ($relation) use ($like): void {
                        $relation->where('name', 'like', $like);
                    });
                }),
                AllowedFilter::callback('occurred_on_from', function ($query, mixed $value): void {
                    if (is_string($value) && $value !== '') {
                        $query->whereDate('occurred_on', '>=', $value);
                    }
                }),
                AllowedFilter::callback('occurred_on_to', function ($query, mixed $value): void {
                    if (is_string($value) && $value !== '') {
                        $query->whereDate('occurred_on', '<=', $value);
                    }
                }),
            ])
            ->allowedSorts(['amount', 'occurred_on', 'created_at', 'updated_at', 'id'])
            ->defaultSort('-occurred_on', '-id')
            ->cursorPaginate($perPage);
    }

    public function create(CreateTransactionDto $dto): Transaction
    {
        $transaction = Transaction::query()->create([
            'user_id' => $dto->user_id,
            'amount' => $this->normalizeAmount($dto->amount),
            'direction' => $dto->direction,
            'counterparty_id' => $dto->counterparty_id,
            'operation_type_id' => $dto->operation_type_id,
            'occurred_on' => $dto->occurred_on,
            'occurred_time' => $dto->occurred_time,
        ]);

        return $transaction->load(['counterparty', 'operationType']);
    }

    public function delete(Transaction $transaction): bool
    {
        return (bool) $transaction->delete();
    }

    private function normalizeAmount(string|float|int $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    private function like(string $value): string
    {
        return '%'.addcslashes($value, '%_\\').'%';
    }
}
