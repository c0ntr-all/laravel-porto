<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Achievement\Data\DTO;

use App\Ship\Parents\DTO\Data;

class AchievementCreateData extends Data
{
    public string $steam_localized_name;

    public ?string $steam_localized_desc = null;

    public string $steam_internal_name;

    public function __construct() {}
}
