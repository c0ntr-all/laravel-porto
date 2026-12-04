<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\API\Requests;

use App\Ship\Parents\Requests\AuthenticatedRequest;

class ImportSberOperationsRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:jsonl,json,txt', 'max:10240'],
        ];
    }
}
