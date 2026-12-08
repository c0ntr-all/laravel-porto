<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Data\Repositories;

use App\Containers\FinanceSection\Correspondent\Data\DTO\CreateCorrespondentDto;
use App\Containers\FinanceSection\Correspondent\Data\DTO\UpdateCorrespondentDto;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Ship\Parents\QueryBuilder\QueryBuilder;
use App\Ship\Support\TechnicalKey;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Optional;
use Spatie\QueryBuilder\AllowedFilter;

class CorrespondentRepository
{
    public function list(int $userId): Collection
    {
        return QueryBuilder::for(
            Correspondent::query()->forUser($userId),
        )
            ->allowedFilters([
                AllowedFilter::partial('name'),
                AllowedFilter::exact('key'),
            ])
            ->allowedSorts(['name', 'key', 'created_at', 'id'])
            ->defaultSort('name')
            ->with(['spendingAssignment.category'])
            ->get();
    }

    public function create(CreateCorrespondentDto $dto): Correspondent
    {
        $key = $dto->key;

        if ($key === null || $key === '') {
            $key = $this->makeKey($dto->user_id, $dto->name);
        }

        return Correspondent::query()->create([
            'user_id' => $dto->user_id,
            'name' => $dto->name,
            'key' => $key,
        ]);
    }

    public function firstOrCreateByName(int $userId, string $name): Correspondent
    {
        $name = trim($name);

        $existing = Correspondent::query()
            ->where('user_id', $userId)
            ->where('name', $name)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return $this->create(CreateCorrespondentDto::from([
            'user_id' => $userId,
            'name' => $name,
        ]));
    }

    public function update(Correspondent $correspondent, UpdateCorrespondentDto $dto): Correspondent
    {
        $attributes = [];

        foreach (['name', 'key'] as $field) {
            if (! ($dto->{$field} instanceof Optional)) {
                $attributes[$field] = $dto->{$field};
            }
        }

        if ($attributes !== []) {
            $correspondent->fill($attributes);
            $correspondent->save();
        }

        return $correspondent->refresh();
    }

    public function delete(Correspondent $correspondent): bool
    {
        return (bool) $correspondent->delete();
    }

    private function makeKey(int $userId, string $name): string
    {
        return TechnicalKey::unique($name, function (string $key) use ($userId): bool {
            return Correspondent::query()
                ->where('user_id', $userId)
                ->where('key', $key)
                ->exists();
        });
    }
}
