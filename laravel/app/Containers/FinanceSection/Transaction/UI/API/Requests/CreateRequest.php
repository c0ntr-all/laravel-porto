<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\API\Requests;

use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionOperationTypeEnum;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Requests\AuthenticatedRequest;
use Illuminate\Validation\Rule;

class CreateRequest extends AuthenticatedRequest
{
    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->exists('counterparty') && is_string($this->input('counterparty'))) {
            $payload['counterparty'] = trim($this->input('counterparty'));
        }

        if ($this->exists('occurred_time') && is_string($this->input('occurred_time'))) {
            $payload['occurred_time'] = $this->normalizeTime($this->input('occurred_time'));
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'direction' => ['required', Rule::enum(TransactionDirectionEnum::class)],
            'counterparty' => ['required', 'string', 'min:1', 'max:'.Transaction::COUNTERPARTY_MAX_LENGTH],
            'operation_type' => ['required', Rule::enum(TransactionOperationTypeEnum::class)],
            'occurred_on' => ['required', 'date_format:'.Transaction::DATE_FORMAT],
            'occurred_time' => ['sometimes', 'nullable', 'date_format:'.Transaction::TIME_FORMAT],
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
