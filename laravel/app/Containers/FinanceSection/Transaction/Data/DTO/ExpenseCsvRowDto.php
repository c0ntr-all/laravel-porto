<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\DTO;

use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Ship\Parents\DTO\Data;

class ExpenseCsvRowDto extends Data
{
    public int $line;

    public string $date;

    public string $correspondent_name;

    public string $operation_name;

    public ?string $amount;

    public ?TransactionDirectionEnum $direction;

    public function __construct() {}
}
