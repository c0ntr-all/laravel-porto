<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\UI\API\Requests;

use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Requests\AuthenticatedRequest;
use Illuminate\Validation\Rule;

class AssignRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'spending_category_id' => [
                'present',
                'nullable',
                'integer',
                'min:1',
                Rule::exists('finance_spending_categories', 'id')->where('user_id', (int) $this->user()->id),
            ],
            'spendable_type' => [
                'required',
                'string',
                Rule::in([
                    ContainerAliasEnum::FINANCE_TRANSACTION->value,
                    ContainerAliasEnum::FINANCE_CORRESPONDENT->value,
                ]),
            ],
            'spendable_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
