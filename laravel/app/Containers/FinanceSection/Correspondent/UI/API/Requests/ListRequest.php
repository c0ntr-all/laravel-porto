<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\UI\API\Requests;

use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Ship\Parents\Requests\AuthenticatedRequest;

class ListRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'filter.name' => 'sometimes|nullable|string|max:'.Correspondent::NAME_MAX_LENGTH,
            'filter.key' => 'sometimes|nullable|string|max:'.Correspondent::KEY_MAX_LENGTH,
            'sort' => 'sometimes|string|in:name,-name,key,-key,created_at,-created_at,id,-id',
        ];
    }
}
