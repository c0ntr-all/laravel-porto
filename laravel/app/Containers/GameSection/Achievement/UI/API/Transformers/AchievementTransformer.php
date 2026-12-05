<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Achievement\UI\API\Transformers;

use App\Containers\GameSection\Achievement\Models\Achievement;
use League\Fractal\TransformerAbstract;

class AchievementTransformer extends TransformerAbstract
{
    public function transform(Achievement $achievement): array
    {
        return [
            'id' => $achievement->id,
            'game_id' => $achievement->game_id,
            'steam_internal_name' => $achievement->steam_internal_name,
            'steam_localized_name' => $achievement->steam_localized_name,
            'steam_localized_desc' => $achievement->steam_localized_desc,
            'steam_icon' => $achievement->steam_icon,
            'steam_icon_gray' => $achievement->steam_icon_gray,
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
}
