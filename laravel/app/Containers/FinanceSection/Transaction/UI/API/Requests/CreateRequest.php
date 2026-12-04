<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\API\Requests;

use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Enums\TransactionPaymentTypeEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionStateEnum;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Requests\AuthenticatedRequest;
use Illuminate\Validation\Rule;

class CreateRequest extends AuthenticatedRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('time') && is_string($this->input('time'))) {
            $merge['time'] = $this->normalizeTime($this->input('time'));
        }

        foreach (['amount', 'balance_after_transaction', 'external_transaction_id', 'card'] as $field) {
            if ($this->exists($field) && is_string($this->input($field)) && trim($this->input($field)) === '') {
                $merge[$field] = null;
            }
        }

        if ($this->exists('currency') && is_string($this->input('currency'))) {
            $currency = strtoupper(trim($this->input('currency')));
            $merge['currency'] = $currency === '' ? null : $currency;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'correspondent_id' => ['required', 'integer', $this->existsForCurrentUser(Correspondent::class)],
            'operation_type_id' => ['required', 'integer', $this->existsForCurrentUser(OperationType::class)],
            'is_nfc' => ['sometimes', 'boolean'],
            'external_transaction_id' => ['nullable', 'string', 'max:'.Transaction::EXTERNAL_ID_MAX_LENGTH],
            'card' => ['nullable', 'string', 'max:'.Transaction::CARD_MAX_LENGTH],
            'currency' => ['nullable', 'string', 'size:'.Transaction::CURRENCY_LENGTH, 'regex:/^[A-Za-z]{3}$/'],
            'amount' => ['nullable', 'numeric', 'decimal:0,2', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value !== null && (float) $value == 0.0) {
                    $fail('Сумма не может быть нулём.');
                }
            }],
            'state' => ['sometimes', Rule::enum(TransactionStateEnum::class)],
            'payment_type' => ['nullable', Rule::enum(TransactionPaymentTypeEnum::class)],
            'balance_after_transaction' => ['nullable', 'numeric', 'decimal:0,2'],
            'date' => ['required', 'date_format:'.Transaction::DATE_FORMAT],
            'time' => ['sometimes', 'nullable', 'date_format:'.Transaction::TIME_FORMAT],
        ];
    }

    private function normalizeTime(string $time): ?string
    {
        $time = trim($time);

        if ($time === '') {
            return null;
        }

        if (preg_match('/^\d{2}:\d{2}$/', $time) === 1) {
            return $time.':00';
        }

        return $time;
    }
}
