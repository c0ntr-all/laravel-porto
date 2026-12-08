<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Steam\Support;

final class SteamAchievementStatValue
{
    /**
     * Steam progress stats are usually named after the achievement, or with a STAT_ prefix.
     *
     * @param  array<string, int>  $stats
     */
    public static function forAchievement(string $internalName, array $stats): ?int
    {
        foreach ([$internalName, 'STAT_'.$internalName] as $name) {
            if (array_key_exists($name, $stats)) {
                return $stats[$name];
            }
        }

        return null;
    }
}
