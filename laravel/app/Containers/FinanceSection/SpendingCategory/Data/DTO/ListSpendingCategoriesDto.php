<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Data\DTO;

use App\Ship\Parents\DTO\Data;

class ListSpendingCategoriesDto extends Data
{
    public int $user_id;

    public function __construct() {}
}
