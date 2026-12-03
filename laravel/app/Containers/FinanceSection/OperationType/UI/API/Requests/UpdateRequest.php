<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\UI\API\Requests;

use App\Containers\FinanceSection\OperationType\Models\OperationType;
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
        $operationType = $this->route('operationType');
        $id = $operationType instanceof OperationType ? $operationType->id : $operationType;
        $userId = (int) $this->user()->id;

        return [
            'name' => [
                'sometimes',
                'string',
                'min:1',
                'max:'.OperationType::NAME_MAX_LENGTH,
                Rule::unique('finance_operation_types', 'name')->where('user_id', $userId)->ignore($id),
            ],
            'key' => [
                'sometimes',
                'string',
                'min:1',
                'max:'.OperationType::KEY_MAX_LENGTH,
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('finance_operation_types', 'key')->where('user_id', $userId)->ignore($id),
            ],
        ];
    }
}
