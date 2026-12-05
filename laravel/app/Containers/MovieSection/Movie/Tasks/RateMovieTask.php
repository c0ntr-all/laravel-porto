<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\Tasks;

use App\Containers\MovieSection\Movie\Data\DTO\RateMovieData;
use App\Containers\MovieSection\Movie\Data\Repositories\MovieRateRepository;
use App\Containers\MovieSection\Movie\Models\Movie;
use App\Containers\MovieSection\Movie\Models\MovieRate;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\DB;

class RateMovieTask extends ParentTask
{
    public function __construct(
        private readonly MovieRateRepository $movieRateRepository,
    ) {
    }

    public function run(Movie $movie, RateMovieData $dto): MovieRate
    {
        return DB::transaction(function () use ($movie, $dto) {
            return $this->movieRateRepository->upsert($movie, $dto);
        });
    }
}
