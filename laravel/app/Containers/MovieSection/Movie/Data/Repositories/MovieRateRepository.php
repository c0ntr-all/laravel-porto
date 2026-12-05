<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\Data\Repositories;

use App\Containers\MovieSection\Movie\Data\DTO\RateMovieData;
use App\Containers\MovieSection\Movie\Models\Movie;
use App\Containers\MovieSection\Movie\Models\MovieRate;

class MovieRateRepository
{
    public function upsert(Movie $movie, RateMovieData $dto): MovieRate
    {
        return $movie->userRate()->updateOrCreate(
            ['user_id' => $dto->user_id],
            ['rate' => $dto->rate],
        );
    }

    public function deleteForUser(Movie $movie, int $userId): void
    {
        $movie->userRate()
            ->where('user_id', $userId)
            ->delete();
    }
}
