<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\UI\Actions;

use App\Containers\MovieSection\Movie\Models\Movie;
use App\Containers\MovieSection\Movie\Tasks\DeleteMovieRateTask;
use App\Containers\MovieSection\Movie\UI\API\Requests\DeleteMovieRateRequest;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class DeleteMovieRateAction extends BaseAction
{
    public function __construct(
        private readonly DeleteMovieRateTask $deleteMovieRateTask,
    ) {
    }

    public function handle(Movie $movie, int $userId): void
    {
        $this->deleteMovieRateTask->run($movie, $userId);
    }

    public function asController(DeleteMovieRateRequest $request, Movie $movie): JsonResponse
    {
        $this->handle($movie, (int) $request->user()->id);

        return response()->json([
            'meta' => [
                'message' => 'Оценка удалена',
            ],
        ]);
    }
}
