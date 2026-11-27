<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\Repositories;

use App\Containers\FinanceSection\Transaction\Data\DTO\CreateTransactionDto;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\QueryBuilder\QueryBuilder;
use Illuminate\Pagination\CursorPaginator;
use Spatie\LaravelData\Optional;
use Spatie\QueryBuilder\AllowedFilter;

class TransactionRepository
{
    public function list(int $userId, int $perPage): CursorPaginator
    {
        return QueryBuilder::for(
            Transaction::query()->forUser($userId),
        )
            ->allowedFilters([
                AllowedFilter::exact('direction'),
                AllowedFilter::exact('operation_type'),
                AllowedFilter::partial('counterparty'),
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
        return Transaction::query()->create([
            'user_id' => $dto->user_id,
            'amount' => $this->normalizeAmount($dto->amount),
            'direction' => $dto->direction,
            'counterparty' => $dto->counterparty,
            'operation_type' => $dto->operation_type,
            'occurred_on' => $dto->occurred_on,
            'occurred_time' => $dto->occurred_time,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Transaction $transaction, array $attributes): Transaction
    {
        if ($attributes !== []) {
            $transaction->fill($attributes);
            $transaction->save();
        }

        return $transaction->refresh();
    }

    public function delete(Transaction $transaction): bool
    {
        return (bool) $transaction->delete();
    }

    /**
     * @param  object{
     *     amount: mixed,
     *     direction: mixed,
     *     counterparty: mixed,
     *     operation_type: mixed,
     *     occurred_on: mixed,
     *     occurred_time: mixed
     * }  $dto
     * @return array<string, mixed>
     */
    public function attributesFromUpdateDto(object $dto): array
    {
        $attributes = [];

        foreach (['amount', 'direction', 'counterparty', 'operation_type', 'occurred_on', 'occurred_time'] as $field) {
            if (! ($dto->{$field} instanceof Optional)) {
                $attributes[$field] = $dto->{$field};
            }
        }

        if (array_key_exists('amount', $attributes)) {
            $attributes['amount'] = $this->normalizeAmount($attributes['amount']);
        }

        return $attributes;
    }

    private function normalizeAmount(string|float|int $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }
}
