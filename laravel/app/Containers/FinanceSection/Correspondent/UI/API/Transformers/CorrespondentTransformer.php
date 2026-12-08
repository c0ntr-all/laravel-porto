<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\UI\API\Transformers;

use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use League\Fractal\TransformerAbstract;

class CorrespondentTransformer extends TransformerAbstract
{
    public function transform(Correspondent $correspondent): array
    {
        return [
            'id' => (string) $correspondent->id,
            'name' => $correspondent->name,
            'key' => $correspondent->key,
            'spending_category' => $this->spendingCategory($correspondent),
            'created_at' => $correspondent->created_at?->format(Correspondent::TIMESTAMP_FORMAT),
            'updated_at' => $correspondent->updated_at?->format(Correspondent::TIMESTAMP_FORMAT),
        ];
    }

    /**
     * @return array{id: string, name: string, icon: string}|null
     */
    private function spendingCategory(Correspondent $correspondent): ?array
    {
        $category = $correspondent->spendingAssignment?->category;

        if ($category === null) {
            return null;
        }

        return [
            'id' => (string) $category->id,
            'name' => $category->name,
            'icon' => $category->icon,
        ];
    }
}
