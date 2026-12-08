<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\UI\Actions;

use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Containers\FinanceSection\SpendingCategory\Tasks\DeleteSpendingCategoryTask;
use App\Containers\FinanceSection\SpendingCategory\UI\API\Requests\DeleteRequest;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DeleteSpendingCategoryAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_SPENDING_CATEGORY;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::DELETED;

    public function __construct(
        private readonly DeleteSpendingCategoryTask $deleteSpendingCategoryTask,
    ) {
        parent::__construct();
    }

    public function handle(SpendingCategory $category): bool
    {
        return DB::transaction(function () use ($category): bool {
            $this->recordUseCase($category);

            return $this->deleteSpendingCategoryTask->run($category);
        });
    }

    public function asController(SpendingCategory $spendingCategory, DeleteRequest $request): JsonResponse
    {
        $this->handle($spendingCategory);

        return response()->json([
            'meta' => [
                'message' => 'Вид трат удалён',
            ],
        ]);
    }
}
