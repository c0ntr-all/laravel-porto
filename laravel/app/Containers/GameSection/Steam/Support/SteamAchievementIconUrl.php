<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Steam\Support;

/**
 * GetGameAchievements returns only a file name, for example
 * ff9f928e37583a0eb0d02095756f2b5508aa0499.jpg.
 * The file is served from {achievement_icon_url}/{appid}/{file}.
 */
final class SteamAchievementIconUrl
{
    public static function fromFilename(int $appId, ?string $filename): ?string
    {
        if ($appId < 1 || !is_string($filename)) {
            return null;
        }

        $filename = trim($filename);
        if ($filename === '' || str_contains($filename, '/') || str_contains($filename, '\\')) {
            return null;
        }

        if (!preg_match('/\A[A-Za-z0-9._-]+\z/', $filename)) {
            return null;
        }

        $base = rtrim((string) config(
            'steam_web_api.achievement_icon_url',
            'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps',
        ), '/');

        return $base.'/'.$appId.'/'.$filename;
    }
}
