<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\UI\API\Requests;

use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Ship\Parents\Requests\AuthenticatedRequest;

class ListRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'filter.name' => 'sometimes|nullable|string|max:'.SpendingCategory::NAME_MAX_LENGTH,
            'sort' => 'sometimes|string|in:name,-name,created_at,-created_at,id,-id',
        ];
    }
}
