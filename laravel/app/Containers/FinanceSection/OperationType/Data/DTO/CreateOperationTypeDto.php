<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Data\DTO;

use App\Ship\Parents\DTO\Data;

class CreateOperationTypeDto extends Data
{
    public int $user_id;

    public string $name;

    public ?string $key = null;

    public function __construct() {}
}
