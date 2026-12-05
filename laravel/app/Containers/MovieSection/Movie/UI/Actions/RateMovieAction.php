<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\UI\Actions;

use App\Containers\MovieSection\Movie\Data\DTO\RateMovieData;
use App\Containers\MovieSection\Movie\Models\Movie;
use App\Containers\MovieSection\Movie\Models\MovieRate;
use App\Containers\MovieSection\Movie\Tasks\RateMovieTask;
use App\Containers\MovieSection\Movie\UI\API\Requests\RateMovieRequest;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class RateMovieAction extends BaseAction
{
    public function __construct(
        private readonly RateMovieTask $rateMovieTask,
    ) {
    }

    public function handle(Movie $movie, RateMovieData $dto): MovieRate
    {
        return $this->rateMovieTask->run($movie, $dto);
    }

    public function asController(RateMovieRequest $request, Movie $movie): JsonResponse
    {
        $dto = RateMovieData::from([
            ...$request->validated(),
            'user_id' => (int) auth()->id(),
        ]);

        $this->handle($movie, $dto);

        return response()->json([
            'meta' => [
                'message' => 'Фильм оценен',
            ],
        ]);
    }
}
