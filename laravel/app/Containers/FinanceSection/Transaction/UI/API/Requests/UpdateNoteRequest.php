<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\API\Requests;

use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Requests\AuthenticatedRequest;

class UpdateNoteRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'note' => ['present', 'nullable', 'string', 'max:'.Transaction::NOTE_MAX_LENGTH],
        ];
    }
}
