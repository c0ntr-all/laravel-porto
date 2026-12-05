<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\Tasks;

use App\Containers\MovieSection\Movie\Data\Repositories\MovieRateRepository;
use App\Containers\MovieSection\Movie\Models\Movie;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\DB;

class DeleteMovieRateTask extends ParentTask
{
    public function __construct(
        private readonly MovieRateRepository $movieRateRepository,
    ) {
    }

    public function run(Movie $movie, int $userId): void
    {
        DB::transaction(function () use ($movie, $userId): void {
            $this->movieRateRepository->deleteForUser($movie, $userId);
        });
    }
}
