<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\UI\Actions;

use App\Containers\FinanceSection\SpendingCategory\Data\DTO\UpdateSpendingCategoryDto;
use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Containers\FinanceSection\SpendingCategory\Tasks\UpdateSpendingCategoryTask;
use App\Containers\FinanceSection\SpendingCategory\UI\API\Requests\UpdateRequest;
use App\Containers\FinanceSection\SpendingCategory\UI\API\Transformers\SpendingCategoryTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;

class UpdateSpendingCategoryAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_SPENDING_CATEGORY;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::UPDATED;

    public function __construct(
        private readonly UpdateSpendingCategoryTask $updateSpendingCategoryTask,
    ) {
        parent::__construct();
    }

    public function handle(SpendingCategory $category, UpdateSpendingCategoryDto $dto): SpendingCategory
    {
        $category = $this->updateSpendingCategoryTask->run($category, $dto);

        $this->recordUseCase($category);

        return $category;
    }

    public function asController(SpendingCategory $spendingCategory, UpdateRequest $request): JsonResponse
    {
        $category = $this->handle($spendingCategory, UpdateSpendingCategoryDto::from($request->validated()));

        return fractal($category, new SpendingCategoryTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_SPENDING_CATEGORY->value)
            ->addMeta(['message' => 'Вид трат обновлён'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
