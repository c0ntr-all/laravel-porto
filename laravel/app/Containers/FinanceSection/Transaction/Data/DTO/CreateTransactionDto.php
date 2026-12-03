<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\DTO;

use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Ship\Parents\DTO\Data;

class CreateTransactionDto extends Data
{
    public int $user_id;

    public string|float|int $amount;

    public TransactionDirectionEnum $direction;

    public int $counterparty_id;

    public int $operation_type_id;

    public string $occurred_on;

    public ?string $occurred_time = null;

    public function __construct() {}
}
