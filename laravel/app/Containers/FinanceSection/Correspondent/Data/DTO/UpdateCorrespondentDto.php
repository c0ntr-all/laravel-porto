<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Data\DTO;

use App\Ship\Parents\DTO\Data;
use Spatie\LaravelData\Optional;

class UpdateCorrespondentDto extends Data
{
    public string|Optional $name;

    public string|Optional $key;

    public function __construct() {}
}
