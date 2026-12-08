<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Tasks;

use App\Containers\FinanceSection\SpendingCategory\Data\Repositories\SpendingCategoryRepository;
use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Ship\Parents\Tasks\Task as ParentTask;

class DeleteSpendingCategoryTask extends ParentTask
{
    public function __construct(
        private readonly SpendingCategoryRepository $spendingCategoryRepository,
    ) {}

    public function run(SpendingCategory $category): bool
    {
        return $this->spendingCategoryRepository->delete($category);
    }
}
