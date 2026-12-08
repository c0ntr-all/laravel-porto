<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\UI\Actions;

use App\Containers\FinanceSection\SpendingCategory\Data\DTO\ListSpendingCategoriesDto;
use App\Containers\FinanceSection\SpendingCategory\Tasks\ListSpendingCategoriesTask;
use App\Containers\FinanceSection\SpendingCategory\UI\API\Requests\ListRequest;
use App\Containers\FinanceSection\SpendingCategory\UI\API\Transformers\SpendingCategoryTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

class ListSpendingCategoriesAction extends BaseAction
{
    public function __construct(
        private readonly ListSpendingCategoriesTask $listSpendingCategoriesTask,
    ) {}

    public function handle(ListSpendingCategoriesDto $dto): Collection
    {
        return $this->listSpendingCategoriesTask->run($dto);
    }

    public function asController(ListRequest $request): JsonResponse
    {
        $categories = $this->handle(ListSpendingCategoriesDto::from([
            'user_id' => (int) auth()->id(),
        ]));

        return fractal($categories, new SpendingCategoryTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_SPENDING_CATEGORY->value)
            ->addMeta(['count' => $categories->count()])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
