<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\UI\Actions;

use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\Game\Support\GameScreenshotPath;
use App\Containers\GameSection\Game\UI\API\Requests\GetGameScreenshotFileRequest;
use App\Ship\Parents\Actions\BaseAction;
use App\Ship\Tasks\StreamLocalFileTask;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GetGameScreenshotFileAction extends BaseAction
{
    public function __construct(
        private readonly StreamLocalFileTask $streamLocalFileTask,
    ) {}

    public function asController(
        Game $game,
        string $filename,
        GetGameScreenshotFileRequest $request,
    ): BinaryFileResponse {
        $absolutePath = GameScreenshotPath::absoluteFile(
            (int) $game->steam_id,
            $filename,
            $request->boolean('thumb'),
        );

        return $this->streamLocalFileTask->run($absolutePath, $filename);
    }
}
