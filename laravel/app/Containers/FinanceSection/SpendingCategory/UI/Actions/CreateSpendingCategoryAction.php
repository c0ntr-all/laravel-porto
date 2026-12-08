<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\UI\Actions;

use App\Containers\FinanceSection\SpendingCategory\Data\DTO\CreateSpendingCategoryDto;
use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Containers\FinanceSection\SpendingCategory\Tasks\CreateSpendingCategoryTask;
use App\Containers\FinanceSection\SpendingCategory\UI\API\Requests\CreateRequest;
use App\Containers\FinanceSection\SpendingCategory\UI\API\Transformers\SpendingCategoryTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;

class CreateSpendingCategoryAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_SPENDING_CATEGORY;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::CREATED;

    public function __construct(
        private readonly CreateSpendingCategoryTask $createSpendingCategoryTask,
    ) {
        parent::__construct();
    }

    public function handle(CreateSpendingCategoryDto $dto): SpendingCategory
    {
        $category = $this->createSpendingCategoryTask->run($dto);

        $this->recordUseCase($category);

        return $category;
    }

    public function asController(CreateRequest $request): JsonResponse
    {
        $dto = CreateSpendingCategoryDto::from($request->validated());
        $dto->user_id = (int) auth()->id();

        $category = $this->handle($dto);

        return fractal($category, new SpendingCategoryTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_SPENDING_CATEGORY->value)
            ->addMeta(['message' => 'Вид трат создан'])
            ->respond(201, [], JSON_PRETTY_PRINT);
    }
}
