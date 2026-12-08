<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\Repositories;

use App\Containers\FinanceSection\Transaction\Data\DTO\CreateTransactionDto;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Containers\FinanceSection\Transaction\Support\TransactionFlow;
use App\Ship\Parents\QueryBuilder\QueryBuilder;
use Illuminate\Pagination\CursorPaginator;
use Spatie\QueryBuilder\AllowedFilter;

class TransactionRepository
{
    public function list(int $userId, int $perPage): CursorPaginator
    {
        return $this->filtered($userId)
            ->with([
                'correspondent.spendingAssignment.category',
                'operationType',
                'spendingAssignment.category',
            ])
            ->allowedSorts(['amount', 'date', 'balance_after_transaction', 'created_at', 'updated_at', 'id'])
            ->defaultSort('-date', '-id')
            ->cursorPaginate($perPage);
    }

    /**
     * @return array{
     *     income: array{amount: string, count: int},
     *     expense: array{amount: string, count: int},
     *     transfer: array{amount: string, count: int},
     *     categories: list<array{id: string|null, name: string, icon: string, amount: string, count: int}>
     * }
     */
    public function summary(int $userId): array
    {
        $buckets = [
            TransactionFlow::INCOME => ['cents' => 0, 'count' => 0],
            TransactionFlow::EXPENSE => ['cents' => 0, 'count' => 0],
            TransactionFlow::TRANSFER => ['cents' => 0, 'count' => 0],
        ];
        /** @var array<string, array{id: string|null, name: string, icon: string, cents: int, count: int}> $categories */
        $categories = [];

        $transactions = $this->filtered($userId)
            ->with([
                'operationType:id,name',
                'spendingAssignment.category:id,name,icon',
                'correspondent.spendingAssignment.category:id,name,icon',
            ])
            ->get();

        foreach ($transactions as $transaction) {
            $bucket = TransactionFlow::bucket($transaction);
            $buckets[$bucket]['count']++;
            $cents = $this->cents($transaction->amount);
            $buckets[$bucket]['cents'] += $cents;

            if ($bucket === TransactionFlow::INCOME) {
                continue;
            }

            $category = $transaction->effectiveSpendingCategory();
            $key = $category['id'] ?? 'none';

            if (! isset($categories[$key])) {
                $categories[$key] = [
                    'id' => $category['id'] ?? null,
                    'name' => $category['name'] ?? 'Без вида',
                    'icon' => $category['icon'] ?? 'category',
                    'cents' => 0,
                    'count' => 0,
                ];
            }

            $categories[$key]['count']++;
            $categories[$key]['cents'] += $cents;
        }

        return [
            TransactionFlow::INCOME => $this->bucket($buckets[TransactionFlow::INCOME]),
            TransactionFlow::EXPENSE => $this->bucket($buckets[TransactionFlow::EXPENSE]),
            TransactionFlow::TRANSFER => $this->bucket($buckets[TransactionFlow::TRANSFER]),
            'categories' => $this->spendingCategories($categories),
        ];
    }

    private function filtered(int $userId): QueryBuilder
    {
        return QueryBuilder::for(Transaction::query()->forUser($userId))
            ->allowedFilters([
                AllowedFilter::exact('direction'),
                AllowedFilter::exact('currency'),
                AllowedFilter::exact('state'),
                AllowedFilter::exact('payment_type'),
                AllowedFilter::exact('is_nfc'),
                AllowedFilter::exact('operation_type_id'),
                AllowedFilter::exact('correspondent_id'),
                AllowedFilter::callback('spending_category_id', function ($query, mixed $value): void {
                    $ids = collect(is_array($value) ? $value : [$value])
                        ->map(static fn (mixed $id): int => (int) $id)
                        ->filter(static fn (int $id): bool => $id > 0)
                        ->values()
                        ->all();

                    if ($ids === []) {
                        return;
                    }

                    $query->whereEffectiveSpendingCategory($ids);
                }),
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
            ]);
    }

    /**
     * @param  array{cents: int, count: int}  $bucket
     * @return array{amount: string, count: int}
     */
    private function bucket(array $bucket): array
    {
        return [
            'amount' => number_format($bucket['cents'] / 100, 2, '.', ''),
            'count' => $bucket['count'],
        ];
    }

    private function cents(mixed $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        return (int) round(abs((float) $amount) * 100);
    }

    /**
     * @param  array<string, array{id: string|null, name: string, icon: string, cents: int, count: int}>  $categories
     * @return list<array{id: string|null, name: string, icon: string, amount: string, count: int}>
     */
    private function spendingCategories(array $categories): array
    {
        $items = array_values($categories);

        usort($items, static function (array $left, array $right): int {
            return $right['cents'] <=> $left['cents'] ?: strcmp($left['name'], $right['name']);
        });

        return array_map(fn (array $item): array => [
            'id' => $item['id'],
            'name' => $item['name'],
            'icon' => $item['icon'],
            'amount' => number_format($item['cents'] / 100, 2, '.', ''),
            'count' => $item['count'],
        ], $items);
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

        return $transaction->load([
            'correspondent.spendingAssignment.category',
            'operationType',
            'spendingAssignment.category',
        ]);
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
