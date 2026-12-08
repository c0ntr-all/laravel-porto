<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Data\DTO;

use App\Ship\Parents\DTO\Data;
use Spatie\LaravelData\Optional;

class UpdateSpendingCategoryDto extends Data
{
    public string|Optional $name;

    public string|Optional $icon;

    public function __construct() {}
}
