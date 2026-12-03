<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\UI\API\Transformers;

use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use League\Fractal\TransformerAbstract;

class CounterpartyTransformer extends TransformerAbstract
{
    public function transform(Counterparty $counterparty): array
    {
        return [
            'id' => (string) $counterparty->id,
            'name' => $counterparty->name,
            'key' => $counterparty->key,
            'created_at' => $counterparty->created_at?->format(Counterparty::TIMESTAMP_FORMAT),
            'updated_at' => $counterparty->updated_at?->format(Counterparty::TIMESTAMP_FORMAT),
        ];
    }
}
