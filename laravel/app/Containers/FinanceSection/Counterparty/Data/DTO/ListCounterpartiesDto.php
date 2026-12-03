<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\Data\DTO;

use App\Ship\Parents\DTO\Data;

class ListCounterpartiesDto extends Data
{
    public int $user_id;

    public function __construct() {}
}
