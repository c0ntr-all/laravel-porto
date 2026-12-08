<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Tasks;

use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class AssignSpendingCategoryTask extends ParentTask
{
    public function run(int $userId, string $spendableType, int $spendableId, ?int $categoryId): Model
    {
        $spendable = $this->spendable($userId, $spendableType, $spendableId);

        if ($categoryId === null) {
            $spendable->spendingAssignment()->delete();

            return $this->fresh($spendable);
        }

        $category = SpendingCategory::query()
            ->forUser($userId)
            ->find($categoryId);

        if ($category === null) {
            throw (new ModelNotFoundException)->setModel(SpendingCategory::class, [$categoryId]);
        }

        $spendable->spendingAssignment()->updateOrCreate(
            [],
            [
                'user_id' => $userId,
                'spending_category_id' => $category->id,
            ],
        );

        return $this->fresh($spendable);
    }

    private function spendable(int $userId, string $spendableType, int $spendableId): Transaction|Correspondent
    {
        $model = match ($spendableType) {
            ContainerAliasEnum::FINANCE_TRANSACTION->value => Transaction::query()->forUser($userId)->find($spendableId),
            ContainerAliasEnum::FINANCE_CORRESPONDENT->value => Correspondent::query()->forUser($userId)->find($spendableId),
            default => null,
        };

        if ($model === null) {
            $class = $spendableType === ContainerAliasEnum::FINANCE_CORRESPONDENT->value
                ? Correspondent::class
                : Transaction::class;

            throw (new ModelNotFoundException)->setModel($class, [$spendableId]);
        }

        return $model;
    }

    private function fresh(Transaction|Correspondent $spendable): Transaction|Correspondent
    {
        $spendable->unsetRelation('spendingAssignment');

        if ($spendable instanceof Transaction) {
            return $spendable->load([
                'correspondent.spendingAssignment.category',
                'operationType',
                'spendingAssignment.category',
                'bonusTransactions',
            ]);
        }

        return $spendable->load(['spendingAssignment.category']);
    }
}
