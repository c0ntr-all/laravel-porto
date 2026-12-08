<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\UI\Actions;

use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Containers\FinanceSection\SpendingCategory\Tasks\GetSpendingCategoryTask;
use App\Containers\FinanceSection\SpendingCategory\UI\API\Requests\GetRequest;
use App\Containers\FinanceSection\SpendingCategory\UI\API\Transformers\SpendingCategoryTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class GetSpendingCategoryAction extends BaseAction
{
    public function __construct(
        private readonly GetSpendingCategoryTask $getSpendingCategoryTask,
    ) {}

    public function handle(SpendingCategory $category): SpendingCategory
    {
        return $this->getSpendingCategoryTask->run($category);
    }

    public function asController(SpendingCategory $spendingCategory, GetRequest $request): JsonResponse
    {
        return fractal($this->handle($spendingCategory), new SpendingCategoryTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_SPENDING_CATEGORY->value)
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
