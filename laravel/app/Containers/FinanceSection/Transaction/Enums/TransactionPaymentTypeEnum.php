<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Enums;

use App\Ship\Enums\Traits\Arrayable;

enum TransactionPaymentTypeEnum: string
{
    use Arrayable;

    case PAYMENT = 'payment';
    case UFS_PAYMENT = 'ufsPayment';
}
