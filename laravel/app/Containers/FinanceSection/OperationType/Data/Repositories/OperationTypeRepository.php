<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Data\Repositories;

use App\Containers\FinanceSection\OperationType\Data\DTO\CreateOperationTypeDto;
use App\Containers\FinanceSection\OperationType\Data\DTO\UpdateOperationTypeDto;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Ship\Parents\QueryBuilder\QueryBuilder;
use App\Ship\Support\TechnicalKey;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Optional;
use Spatie\QueryBuilder\AllowedFilter;

class OperationTypeRepository
{
    public function list(int $userId): Collection
    {
        return QueryBuilder::for(
            OperationType::query()->forUser($userId),
        )
            ->allowedFilters([
                AllowedFilter::partial('name'),
                AllowedFilter::exact('key'),
            ])
            ->allowedSorts(['name', 'key', 'created_at', 'id'])
            ->defaultSort('name')
            ->get();
    }

    public function create(CreateOperationTypeDto $dto): OperationType
    {
        $key = $dto->key;

        if ($key === null || $key === '') {
            $key = $this->makeKey($dto->user_id, $dto->name);
        }

        return OperationType::query()->create([
            'user_id' => $dto->user_id,
            'name' => $dto->name,
            'key' => $key,
        ]);
    }

    public function firstOrCreateByName(int $userId, string $name): OperationType
    {
        $name = trim($name);

        $existing = OperationType::query()
            ->where('user_id', $userId)
            ->where('name', $name)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return $this->create(CreateOperationTypeDto::from([
            'user_id' => $userId,
            'name' => $name,
        ]));
    }

    public function update(OperationType $operationType, UpdateOperationTypeDto $dto): OperationType
    {
        $attributes = [];

        foreach (['name', 'key'] as $field) {
            if (! ($dto->{$field} instanceof Optional)) {
                $attributes[$field] = $dto->{$field};
            }
        }

        if ($attributes !== []) {
            $operationType->fill($attributes);
            $operationType->save();
        }

        return $operationType->refresh();
    }

    public function delete(OperationType $operationType): bool
    {
        return (bool) $operationType->delete();
    }

    private function makeKey(int $userId, string $name): string
    {
        return TechnicalKey::unique($name, function (string $key) use ($userId): bool {
            return OperationType::query()
                ->where('user_id', $userId)
                ->where('key', $key)
                ->exists();
        });
    }
}
