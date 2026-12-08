<?php

declare(strict_types=1);

namespace App\Containers\GameSection\OwnedGame\Tasks;

use App\Containers\GameSection\OwnedGame\Models\OwnedGame;
use App\Ship\Parents\Tasks\Task as ParentTask;

class RecordAchievementProgressTask extends ParentTask
{
    public function run(int $userId, int $gameId, int $unlocked, int $total): void
    {
        OwnedGame::query()
            ->where('user_id', $userId)
            ->where('game_id', $gameId)
            ->update([
                'achievements_unlocked' => max(0, $unlocked),
                'achievements_total' => max(0, $total),
                'achievements_synced_at' => now(),
            ]);
    }
}
