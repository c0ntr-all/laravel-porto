<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Data\Repositories;

use App\Containers\FinanceSection\SpendingCategory\Data\DTO\CreateSpendingCategoryDto;
use App\Containers\FinanceSection\SpendingCategory\Data\DTO\UpdateSpendingCategoryDto;
use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Ship\Parents\QueryBuilder\QueryBuilder;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Optional;
use Spatie\QueryBuilder\AllowedFilter;

class SpendingCategoryRepository
{
    public function list(int $userId): Collection
    {
        return QueryBuilder::for(
            SpendingCategory::query()->forUser($userId),
        )
            ->allowedFilters([
                AllowedFilter::partial('name'),
            ])
            ->allowedSorts(['name', 'created_at', 'id'])
            ->defaultSort('name')
            ->get();
    }

    public function create(CreateSpendingCategoryDto $dto): SpendingCategory
    {
        return SpendingCategory::query()->create([
            'user_id' => $dto->user_id,
            'name' => $dto->name,
            'icon' => $dto->icon,
        ]);
    }

    public function update(SpendingCategory $category, UpdateSpendingCategoryDto $dto): SpendingCategory
    {
        $attributes = [];

        foreach (['name', 'icon'] as $field) {
            if (! ($dto->{$field} instanceof Optional)) {
                $attributes[$field] = $dto->{$field};
            }
        }

        if ($attributes !== []) {
            $category->fill($attributes);
            $category->save();
        }

        return $category->refresh();
    }

    public function delete(SpendingCategory $category): bool
    {
        return (bool) $category->delete();
    }
}
