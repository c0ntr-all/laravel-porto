<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\UI\API\Requests;

use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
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
        $correspondent = $this->route('correspondent');
        $id = $correspondent instanceof Correspondent ? $correspondent->id : $correspondent;
        $userId = (int) $this->user()->id;

        return [
            'name' => [
                'sometimes',
                'string',
                'min:1',
                'max:'.Correspondent::NAME_MAX_LENGTH,
                Rule::unique('finance_correspondents', 'name')->where('user_id', $userId)->ignore($id),
            ],
            'key' => [
                'sometimes',
                'string',
                'min:1',
                'max:'.Correspondent::KEY_MAX_LENGTH,
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('finance_correspondents', 'key')->where('user_id', $userId)->ignore($id),
            ],
        ];
    }
}
