<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\UI\API\Requests;

use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Ship\Parents\Requests\AuthenticatedRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends AuthenticatedRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->exists('name') && is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        $category = $this->route('spendingCategory');
        $id = $category instanceof SpendingCategory ? $category->id : $category;
        $userId = (int) $this->user()->id;

        return [
            'name' => [
                'sometimes',
                'string',
                'min:1',
                'max:'.SpendingCategory::NAME_MAX_LENGTH,
                Rule::unique('finance_spending_categories', 'name')->where('user_id', $userId)->ignore($id),
            ],
            'icon' => [
                'sometimes',
                'string',
                Rule::in(SpendingCategory::ICONS),
            ],
        ];
    }
}
