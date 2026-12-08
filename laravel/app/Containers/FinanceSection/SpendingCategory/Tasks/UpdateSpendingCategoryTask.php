<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Tasks;

use App\Containers\FinanceSection\SpendingCategory\Data\DTO\UpdateSpendingCategoryDto;
use App\Containers\FinanceSection\SpendingCategory\Data\Repositories\SpendingCategoryRepository;
use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Spatie\LaravelData\Optional;

class UpdateSpendingCategoryTask extends ParentTask
{
    public function __construct(
        private readonly SpendingCategoryRepository $spendingCategoryRepository,
    ) {}

    public function run(SpendingCategory $category, UpdateSpendingCategoryDto $dto): SpendingCategory
    {
        if (! ($dto->name instanceof Optional)) {
            $dto->name = trim($dto->name);
        }

        return $this->spendingCategoryRepository->update($category, $dto);
    }
}
