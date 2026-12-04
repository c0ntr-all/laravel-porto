<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\DTO;

use App\Ship\Parents\DTO\Data;

class ImportSberOperationsDto extends Data
{
    public int $user_id;

    public string $contents;

    public function __construct() {}
}
