<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Data\DTO;

use App\Ship\Parents\DTO\Data;

class ListOperationTypesDto extends Data
{
    public int $user_id;

    public function __construct() {}
}
