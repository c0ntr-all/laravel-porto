<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\UI\API\Transformers;

use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use League\Fractal\TransformerAbstract;

class SpendingCategoryTransformer extends TransformerAbstract
{
    public function transform(SpendingCategory $category): array
    {
        return [
            'id' => (string) $category->id,
            'name' => $category->name,
            'icon' => $category->icon,
            'created_at' => $category->created_at?->format(SpendingCategory::TIMESTAMP_FORMAT),
            'updated_at' => $category->updated_at?->format(SpendingCategory::TIMESTAMP_FORMAT),
        ];
    }
}
