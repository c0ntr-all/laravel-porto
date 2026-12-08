<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\UI\Actions;

use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\Correspondent\UI\API\Transformers\CorrespondentTransformer;
use App\Containers\FinanceSection\SpendingCategory\Tasks\AssignSpendingCategoryTask;
use App\Containers\FinanceSection\SpendingCategory\UI\API\Requests\AssignRequest;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Containers\FinanceSection\Transaction\UI\API\Transformers\TransactionTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class AssignSpendingCategoryAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_SPENDING_CATEGORY;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::UPDATED;

    public function __construct(
        private readonly AssignSpendingCategoryTask $assignSpendingCategoryTask,
    ) {
        parent::__construct();
    }

    public function handle(int $userId, string $spendableType, int $spendableId, ?int $categoryId): Model
    {
        $spendable = $this->assignSpendingCategoryTask->run($userId, $spendableType, $spendableId, $categoryId);

        $this->recordUseCase($spendable);

        return $spendable;
    }

    public function asController(AssignRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $categoryId = $validated['spending_category_id'] ?? null;

        $spendable = $this->handle(
            (int) auth()->id(),
            $validated['spendable_type'],
            (int) $validated['spendable_id'],
            $categoryId === null ? null : (int) $categoryId,
        );

        if ($spendable instanceof Transaction) {
            return fractal($spendable, new TransactionTransformer)
                ->withResourceName(ContainerAliasEnum::FINANCE_TRANSACTION->value)
                ->addMeta(['message' => 'Вид трат назначен'])
                ->respond(200, [], JSON_PRETTY_PRINT);
        }

        /** @var Correspondent $spendable */
        return fractal($spendable, new CorrespondentTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_CORRESPONDENT->value)
            ->addMeta(['message' => 'Вид трат назначен'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
