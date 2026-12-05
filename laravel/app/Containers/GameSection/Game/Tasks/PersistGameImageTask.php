<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\Tasks;

use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\Game\Support\GameImagePath;
use App\Ship\Data\DTO\PersistRemoteImageData;
use App\Ship\Parents\Tasks\Task as ParentTask;
use App\Ship\Tasks\PersistRemoteImageTask;

class PersistGameImageTask extends ParentTask
{
    public function __construct(
        private readonly PersistRemoteImageTask $persistRemoteImageTask,
    ) {}

    /**
     * Downloads a remote img URL onto the public disk and stores the relative path in img.
     */
    public function run(Game $game): Game
    {
        $source = $game->img;
        if (!GameImagePath::isRemote($source)) {
            return $game;
        }

        $path = $this->persistRemoteImageTask->run(PersistRemoteImageData::from([
            'url' => trim((string) $source),
            'directory' => GameImagePath::directory((int) $game->id),
            'disk' => GameImagePath::DISK,
            'filename' => GameImagePath::FILENAME,
        ]));

        $game->img = $path;
        $game->save();

        return $game->refresh();
    }
}
