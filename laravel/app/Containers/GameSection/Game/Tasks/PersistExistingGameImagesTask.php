<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\Tasks;

use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\Game\Support\GameImagePath;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\Log;
use Throwable;

class PersistExistingGameImagesTask extends ParentTask
{
    public function __construct(
        private readonly PersistGameImageTask $persistGameImageTask,
    ) {}

    /**
     * Downloads every remote games.img into local storage and writes the relative path back.
     *
     * @return array{processed: int, saved: int, failed: int, skipped: int}
     */
    public function run(): array
    {
        $stats = [
            'processed' => 0,
            'saved' => 0,
            'failed' => 0,
            'skipped' => 0,
        ];

        Game::query()
            ->whereNotNull('img')
            ->where('img', '!=', '')
            ->orderBy('id')
            ->eachById(function (Game $game) use (&$stats): void {
                if (!GameImagePath::isRemote($game->img)) {
                    $stats['skipped']++;

                    return;
                }

                $stats['processed']++;
                $source = $game->img;

                try {
                    $updated = $this->persistGameImageTask->run($game);
                    if (GameImagePath::isRemote($updated->img)) {
                        $stats['failed']++;

                        return;
                    }

                    $stats['saved']++;
                } catch (Throwable $exception) {
                    $stats['failed']++;

                    Log::error('game.image.backfill_failed', [
                        'game_id' => $game->id,
                        'img' => $source,
                        'error' => $exception->getMessage(),
                    ]);
                }
            });

        Log::info('game.image.backfill_completed', $stats);

        return $stats;
    }
}
