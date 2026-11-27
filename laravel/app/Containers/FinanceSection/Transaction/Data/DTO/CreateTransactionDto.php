<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\DTO;

use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionOperationTypeEnum;
use App\Ship\Parents\DTO\Data;

class CreateTransactionDto extends Data
{
    public int $user_id;

    public string|float|int $amount;

    public TransactionDirectionEnum $direction;

    public string $counterparty;

    public TransactionOperationTypeEnum $operation_type;

    public string $occurred_on;

    public ?string $occurred_time = null;

    public function __construct() {}
}
