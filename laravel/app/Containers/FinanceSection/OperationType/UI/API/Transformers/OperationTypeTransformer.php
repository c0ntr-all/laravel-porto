<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\UI\API\Transformers;

use App\Containers\FinanceSection\OperationType\Models\OperationType;
use League\Fractal\TransformerAbstract;

class OperationTypeTransformer extends TransformerAbstract
{
    public function transform(OperationType $operationType): array
    {
        return [
            'id' => (string) $operationType->id,
            'name' => $operationType->name,
            'key' => $operationType->key,
            'created_at' => $operationType->created_at?->format(OperationType::TIMESTAMP_FORMAT),
            'updated_at' => $operationType->updated_at?->format(OperationType::TIMESTAMP_FORMAT),
        ];
    }
}
