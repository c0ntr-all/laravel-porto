<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\UI\API\Requests;

use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Ship\Parents\Requests\AuthenticatedRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends AuthenticatedRequest
{
    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->exists('name') && is_string($this->input('name'))) {
            $payload['name'] = trim($this->input('name'));
        }

        if ($this->exists('key') && is_string($this->input('key'))) {
            $payload['key'] = trim($this->input('key'));
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    public function rules(): array
    {
        $counterparty = $this->route('counterparty');
        $id = $counterparty instanceof Counterparty ? $counterparty->id : $counterparty;
        $userId = (int) $this->user()->id;

        return [
            'name' => [
                'sometimes',
                'string',
                'min:1',
                'max:'.Counterparty::NAME_MAX_LENGTH,
                Rule::unique('finance_counterparties', 'name')->where('user_id', $userId)->ignore($id),
            ],
            'key' => [
                'sometimes',
                'string',
                'min:1',
                'max:'.Counterparty::KEY_MAX_LENGTH,
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('finance_counterparties', 'key')->where('user_id', $userId)->ignore($id),
            ],
        ];
    }
}
