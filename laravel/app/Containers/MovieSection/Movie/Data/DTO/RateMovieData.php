<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\Data\DTO;

use App\Ship\Parents\DTO\Data;

class RateMovieData extends Data
{
    public int $user_id;

    public int $rate;

    public function __construct()
    {
    }
}
