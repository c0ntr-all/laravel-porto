<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\Support;

/**
 * Storage layout for game covers on the public disk.
 *
 * storage/app/public/games/{game_id}/header.{ext}
 */
final class GameImagePath
{
    public const DISK = 'public';

    public const FILENAME = 'header';

    public static function directory(int|string $gameId): string
    {
        return 'games/'.$gameId;
    }

    public static function isRemote(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $trimmed = trim($value);

        return str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://');
    }

    /**
     * Keeps an external URL as-is and turns a public /storage/games/... URL
     * back into the relative path stored on the game.
     */
    public static function storedPath(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return $trimmed;
        }

        $path = self::isRemote($trimmed) ? parse_url($trimmed, PHP_URL_PATH) : $trimmed;
        if (!is_string($path) || $path === '') {
            return $trimmed;
        }

        $marker = '/storage/games/';
        $position = strpos($path, $marker);
        if ($position === false) {
            return $trimmed;
        }

        return ltrim(substr($path, $position + strlen('/storage/')), '/');
    }
}
