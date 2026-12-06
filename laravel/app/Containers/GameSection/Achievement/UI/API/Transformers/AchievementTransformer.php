<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Achievement\UI\API\Transformers;

use App\Containers\GameSection\Achievement\Models\Achievement;
use App\Containers\GameSection\Steam\Support\SteamAchievementIconUrl;
use League\Fractal\TransformerAbstract;

class AchievementTransformer extends TransformerAbstract
{
    /**
     * @var array<int, int>
     */
    private array $appIds = [];

    public function transform(Achievement $achievement): array
    {
        return [
            'id' => $achievement->id,
            'game_id' => $achievement->game_id,
            'steam_internal_name' => $achievement->steam_internal_name,
            'steam_localized_name' => $achievement->steam_localized_name,
            'steam_localized_desc' => $achievement->steam_localized_desc,
            'steam_icon' => $this->mapIcon($achievement, $achievement->steam_icon),
            'steam_icon_gray' => $this->mapIcon($achievement, $achievement->steam_icon_gray),
            'steam_hidden' => $achievement->steam_hidden,
            'steam_player_percent_unlocked' => $achievement->steam_player_percent_unlocked,
            'steam_internal_key' => $achievement->steam_internal_key,
            'steam_min_progress_int' => $achievement->steam_min_progress_int,
            'steam_max_progress_int' => $achievement->steam_max_progress_int,
            'steam_groupid' => $achievement->steam_groupid,
            'steam_archived' => $achievement->steam_archived,
            'steam_progress_type' => $achievement->steam_progress_type,
            'created_at' => $achievement->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $achievement->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function mapIcon(Achievement $achievement, ?string $value): ?string
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        if (str_contains($value, 'http://') || str_contains($value, 'https://')) {
            return $value;
        }

        if (str_contains($value, '/')) {
            return url('/storage/'.ltrim($value, '/'));
        }

        return SteamAchievementIconUrl::fromFilename($this->appId($achievement), $value);
    }

    private function appId(Achievement $achievement): int
    {
        $gameId = (int) $achievement->game_id;
        if (!array_key_exists($gameId, $this->appIds)) {
            $achievement->loadMissing('game');
            $this->appIds[$gameId] = (int) ($achievement->game?->steam_id ?? 0);
        }

        return $this->appIds[$gameId];
    }
}
