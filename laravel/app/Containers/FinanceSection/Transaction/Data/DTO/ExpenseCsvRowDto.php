<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\DTO;

use App\Ship\Parents\DTO\Data;

class ExpenseCsvRowDto extends Data
{
    public int $line;

    public string $occurred_on;

    public string $counterparty_name;

    public string $operation_name;

    public string $amount;

    public function __construct() {}
}
