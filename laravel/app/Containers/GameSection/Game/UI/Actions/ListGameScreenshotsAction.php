<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\UI\Actions;

use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\Game\Tasks\FindGameScreenshotAlbumTask;
use App\Containers\GameSection\Game\Tasks\ListGameScreenshotsTask;
use App\Containers\GameSection\Game\UI\API\Requests\ListGameScreenshotsRequest;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class ListGameScreenshotsAction extends BaseAction
{
    public function __construct(
        private readonly ListGameScreenshotsTask $listGameScreenshotsTask,
        private readonly FindGameScreenshotAlbumTask $findGameScreenshotAlbumTask,
    ) {}

    public function asController(Game $game, ListGameScreenshotsRequest $request): JsonResponse
    {
        $album = $this->findGameScreenshotAlbumTask->run($game, (int) auth()->id());

        return response()->json([
            'data' => $this->listGameScreenshotsTask->run($game),
            'meta' => [
                'album_id' => $album === null ? null : (string) $album->id,
            ],
        ]);
    }
}
