<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\API\Requests;

use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Parents\Requests\AuthenticatedRequest;
use Illuminate\Validation\Rule;

class CreateRequest extends AuthenticatedRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->exists('occurred_time') && is_string($this->input('occurred_time'))) {
            $this->merge([
                'occurred_time' => $this->normalizeTime($this->input('occurred_time')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'direction' => ['required', Rule::enum(TransactionDirectionEnum::class)],
            'counterparty_id' => ['required', 'integer', $this->existsForCurrentUser(Counterparty::class)],
            'operation_type_id' => ['required', 'integer', $this->existsForCurrentUser(OperationType::class)],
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
