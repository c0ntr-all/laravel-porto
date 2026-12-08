<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\Tasks;

use App\Containers\GallerySection\Album\Models\Album;
use App\Containers\GameSection\Game\Models\Game;
use App\Ship\Parents\Tasks\Task as ParentTask;

class FindGameScreenshotAlbumTask extends ParentTask
{
    public function run(Game $game, int $userId): ?Album
    {
        $name = trim((string) $game->name);
        if ($userId < 1 || $name === '') {
            return null;
        }

        return Album::query()
            ->where('user_id', $userId)
            ->where('name', $name)
            ->whereNull('system_code')
            ->first();
    }
}
