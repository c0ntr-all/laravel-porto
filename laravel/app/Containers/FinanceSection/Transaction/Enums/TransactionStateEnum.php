<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Enums;

use App\Ship\Enums\Traits\Arrayable;

enum TransactionStateEnum: string
{
    use Arrayable;

    case EXECUTED = 'executed';
    case CANCEL = 'cancel';
    case WAITING = 'waiting';
}
