<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Achievement\Data\DTO;

use App\Ship\Parents\DTO\Data;
use Spatie\LaravelData\Optional;

class AchievementUpdateData extends Data
{
    public string|Optional $steam_localized_name;

    public string|Optional|null $steam_localized_desc;

    public string|Optional $steam_internal_name;

    public function __construct() {}
}
