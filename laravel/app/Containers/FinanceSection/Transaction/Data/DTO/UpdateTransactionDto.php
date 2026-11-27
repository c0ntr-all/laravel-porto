<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\DTO;

use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionOperationTypeEnum;
use App\Ship\Parents\DTO\Data;
use Spatie\LaravelData\Optional;

class UpdateTransactionDto extends Data
{
    public string|float|int|Optional $amount;

    public TransactionDirectionEnum|Optional $direction;

    public string|Optional $counterparty;

    public TransactionOperationTypeEnum|Optional $operation_type;

    public string|Optional $occurred_on;

    public string|Optional|null $occurred_time;

    public function __construct() {}
}
