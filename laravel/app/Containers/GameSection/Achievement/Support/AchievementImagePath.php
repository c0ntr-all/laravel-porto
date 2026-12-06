<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Achievement\Support;

/**
 * storage/app/public/games/{game_id}/achievements/{file}
 */
final class AchievementImagePath
{
    public const DISK = 'public';

    public static function directory(int|string $gameId): string
    {
        return 'games/'.$gameId.'/achievements';
    }
}
