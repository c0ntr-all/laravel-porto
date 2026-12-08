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
    protected function prepareForValidation(): void
    {
        $filter = $this->input('filter');

        if (! is_array($filter)) {
            return;
        }

        foreach (['correspondent_id', 'operation_type_id', 'spending_category_id'] as $key) {
            if (! array_key_exists($key, $filter) || $filter[$key] === null || $filter[$key] === '') {
                unset($filter[$key]);

                continue;
            }

            $value = $filter[$key];

            if (is_string($value)) {
                $value = explode(',', $value);
            }

            if (! is_array($value)) {
                $value = [$value];
            }

            $filter[$key] = array_values(array_filter(
                $value,
                static fn (mixed $item): bool => $item !== null && $item !== '',
            ));

            if ($filter[$key] === []) {
                unset($filter[$key]);
            }
        }

        $this->merge(['filter' => $filter]);
    }

    public function rules(): array
    {
        return [
            'per_page' => 'sometimes|integer|min:1|max:50',
            'filter.direction' => ['sometimes', Rule::enum(TransactionDirectionEnum::class)],
            'filter.currency' => ['sometimes', 'string', 'size:'.Transaction::CURRENCY_LENGTH],
            'filter.state' => ['sometimes', Rule::enum(TransactionStateEnum::class)],
            'filter.payment_type' => ['sometimes', Rule::enum(TransactionPaymentTypeEnum::class)],
            'filter.is_nfc' => ['sometimes', 'boolean'],
            'filter.operation_type_id' => ['sometimes', 'array'],
            'filter.operation_type_id.*' => ['integer', 'min:1'],
            'filter.correspondent_id' => ['sometimes', 'array'],
            'filter.correspondent_id.*' => ['integer', 'min:1'],
            'filter.spending_category_id' => ['sometimes', 'array'],
            'filter.spending_category_id.*' => ['integer', 'min:1'],
            'filter.operation_type' => ['sometimes', 'nullable', 'string', 'max:255'],
            'filter.correspondent' => ['sometimes', 'nullable', 'string', 'max:255'],
            'filter.date_from' => ['sometimes', 'nullable', 'date_format:'.Transaction::DATE_FORMAT],
            'filter.date_to' => ['sometimes', 'nullable', 'date_format:'.Transaction::DATE_FORMAT],
            'sort' => 'sometimes|string|in:amount,-amount,date,-date,balance_after_transaction,-balance_after_transaction,created_at,-created_at,updated_at,-updated_at,id,-id',
        ];
    }
}
