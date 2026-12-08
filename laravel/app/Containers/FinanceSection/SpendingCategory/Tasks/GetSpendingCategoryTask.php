<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Tasks;

use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Ship\Parents\Tasks\Task as ParentTask;

class GetSpendingCategoryTask extends ParentTask
{
    public function run(SpendingCategory $category): SpendingCategory
    {
        return $category;
    }
}
