<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Tasks;

use App\Containers\FinanceSection\SpendingCategory\Data\DTO\ListSpendingCategoriesDto;
use App\Containers\FinanceSection\SpendingCategory\Data\Repositories\SpendingCategoryRepository;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Collection;

class ListSpendingCategoriesTask extends ParentTask
{
    public function __construct(
        private readonly SpendingCategoryRepository $spendingCategoryRepository,
    ) {}

    public function run(ListSpendingCategoriesDto $dto): Collection
    {
        return $this->spendingCategoryRepository->list($dto->user_id);
    }
}
