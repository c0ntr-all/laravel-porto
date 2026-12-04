<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Data\DTO;

use App\Ship\Parents\DTO\Data;

class CreateCorrespondentDto extends Data
{
    public int $user_id;

    public string $name;

    public ?string $key = null;

    public function __construct() {}
}
