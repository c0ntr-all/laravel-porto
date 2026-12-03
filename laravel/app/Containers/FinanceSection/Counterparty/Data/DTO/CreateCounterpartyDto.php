<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\Data\DTO;

use App\Ship\Parents\DTO\Data;

class CreateCounterpartyDto extends Data
{
    public int $user_id;

    public string $name;

    public ?string $key = null;

    public function __construct() {}
}
