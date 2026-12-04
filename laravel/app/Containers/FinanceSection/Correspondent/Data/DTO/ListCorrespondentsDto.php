<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Data\DTO;

use App\Ship\Parents\DTO\Data;

class ListCorrespondentsDto extends Data
{
    public int $user_id;

    public function __construct() {}
}
