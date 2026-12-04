<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\API\Requests;

use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionPaymentTypeEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionStateEnum;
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
            'filter.currency' => ['sometimes', 'string', 'size:'.Transaction::CURRENCY_LENGTH],
            'filter.state' => ['sometimes', Rule::enum(TransactionStateEnum::class)],
            'filter.payment_type' => ['sometimes', Rule::enum(TransactionPaymentTypeEnum::class)],
            'filter.is_nfc' => ['sometimes', 'boolean'],
            'filter.operation_type_id' => ['sometimes', 'integer', 'min:1'],
            'filter.correspondent_id' => ['sometimes', 'integer', 'min:1'],
            'filter.operation_type' => ['sometimes', 'nullable', 'string', 'max:255'],
            'filter.correspondent' => ['sometimes', 'nullable', 'string', 'max:255'],
            'filter.date_from' => ['sometimes', 'nullable', 'date_format:'.Transaction::DATE_FORMAT],
            'filter.date_to' => ['sometimes', 'nullable', 'date_format:'.Transaction::DATE_FORMAT],
            'sort' => 'sometimes|string|in:amount,-amount,date,-date,balance_after_transaction,-balance_after_transaction,created_at,-created_at,updated_at,-updated_at,id,-id',
        ];
    }
}
