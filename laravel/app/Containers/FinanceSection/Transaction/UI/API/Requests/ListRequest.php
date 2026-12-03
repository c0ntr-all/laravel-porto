<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\API\Requests;

use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Requests\AuthenticatedRequest;
use Illuminate\Validation\Rule;

class ListRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'per_page' => 'sometimes|integer|min:1|max:50',
            'filter.direction' => ['sometimes', Rule::enum(TransactionDirectionEnum::class)],
            'filter.operation_type_id' => ['sometimes', 'integer', 'min:1'],
            'filter.counterparty_id' => ['sometimes', 'integer', 'min:1'],
            'filter.operation_type' => ['sometimes', 'nullable', 'string', 'max:255'],
            'filter.counterparty' => ['sometimes', 'nullable', 'string', 'max:255'],
            'filter.occurred_on_from' => ['sometimes', 'nullable', 'date_format:'.Transaction::DATE_FORMAT],
            'filter.occurred_on_to' => ['sometimes', 'nullable', 'date_format:'.Transaction::DATE_FORMAT],
            'sort' => 'sometimes|string|in:amount,-amount,occurred_on,-occurred_on,created_at,-created_at,updated_at,-updated_at,id,-id',
        ];
    }
}
