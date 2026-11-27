<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Enums;

use App\Ship\Enums\Traits\Arrayable;

enum TransactionDirectionEnum: string
{
    use Arrayable;

    case EXPENSE = 'expense';
    case INCOME = 'income';
}
