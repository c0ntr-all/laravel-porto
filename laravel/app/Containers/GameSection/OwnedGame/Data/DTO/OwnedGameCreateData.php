<?php

declare(strict_types=1);

namespace App\Containers\GameSection\OwnedGame\Data\DTO;

use App\Ship\Parents\DTO\Data;

class OwnedGameCreateData extends Data
{
    public int $user_id;

    public int $game_id;

    public function __construct() {}
}
