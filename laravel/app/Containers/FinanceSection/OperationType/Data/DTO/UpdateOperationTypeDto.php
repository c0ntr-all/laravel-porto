<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Data\DTO;

use App\Ship\Parents\DTO\Data;
use Spatie\LaravelData\Optional;

class UpdateOperationTypeDto extends Data
{
    public string|Optional $name;

    public string|Optional $key;

    public function __construct() {}
}
