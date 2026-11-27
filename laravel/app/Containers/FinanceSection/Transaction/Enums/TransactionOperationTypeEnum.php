<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Enums;

use App\Ship\Enums\Traits\Arrayable;

enum TransactionOperationTypeEnum: string
{
    use Arrayable;

    case TRANSFER = 'transfer';
    case SALARY = 'salary';
    case REFUND = 'refund';
    case PURCHASE = 'purchase';
    case PAYMENT = 'payment';
    case OTHER = 'other';
}
