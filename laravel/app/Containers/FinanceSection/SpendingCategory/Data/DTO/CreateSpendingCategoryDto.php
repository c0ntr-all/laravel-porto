<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Data\DTO;

use App\Ship\Parents\DTO\Data;

class CreateSpendingCategoryDto extends Data
{
    public int $user_id;

    public string $name;

    public string $icon;

    public function __construct() {}
}
