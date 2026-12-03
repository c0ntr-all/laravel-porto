<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\Data\Repositories;

use App\Containers\FinanceSection\Counterparty\Data\DTO\CreateCounterpartyDto;
use App\Containers\FinanceSection\Counterparty\Data\DTO\UpdateCounterpartyDto;
use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Ship\Parents\QueryBuilder\QueryBuilder;
use App\Ship\Support\TechnicalKey;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Optional;
use Spatie\QueryBuilder\AllowedFilter;

class CounterpartyRepository
{
    public function list(int $userId): Collection
    {
        return QueryBuilder::for(
            Counterparty::query()->forUser($userId),
        )
            ->allowedFilters([
                AllowedFilter::partial('name'),
                AllowedFilter::exact('key'),
            ])
            ->allowedSorts(['name', 'key', 'created_at', 'id'])
            ->defaultSort('name')
            ->get();
    }

    public function create(CreateCounterpartyDto $dto): Counterparty
    {
        $key = $dto->key;

        if ($key === null || $key === '') {
            $key = $this->makeKey($dto->user_id, $dto->name);
        }

        return Counterparty::query()->create([
            'user_id' => $dto->user_id,
            'name' => $dto->name,
            'key' => $key,
        ]);
    }

    public function firstOrCreateByName(int $userId, string $name): Counterparty
    {
        $name = trim($name);

        $existing = Counterparty::query()
            ->where('user_id', $userId)
            ->where('name', $name)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return $this->create(CreateCounterpartyDto::from([
            'user_id' => $userId,
            'name' => $name,
        ]));
    }

    public function update(Counterparty $counterparty, UpdateCounterpartyDto $dto): Counterparty
    {
        $attributes = [];

        foreach (['name', 'key'] as $field) {
            if (! ($dto->{$field} instanceof Optional)) {
                $attributes[$field] = $dto->{$field};
            }
        }

        if ($attributes !== []) {
            $counterparty->fill($attributes);
            $counterparty->save();
        }

        return $counterparty->refresh();
    }

    public function delete(Counterparty $counterparty): bool
    {
        return (bool) $counterparty->delete();
    }

    private function makeKey(int $userId, string $name): string
    {
        return TechnicalKey::unique($name, function (string $key) use ($userId): bool {
            return Counterparty::query()
                ->where('user_id', $userId)
                ->where('key', $key)
                ->exists();
        });
    }
}
