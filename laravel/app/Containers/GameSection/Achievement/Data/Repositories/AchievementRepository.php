<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Achievement\Data\Repositories;

use App\Containers\GameSection\Achievement\Data\DTO\AchievementCreateData;
use App\Containers\GameSection\Achievement\Data\DTO\AchievementUpdateData;
use App\Containers\GameSection\Achievement\Models\Achievement;
use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\Steam\Data\DTO\SteamGameAchievementDto;
use App\Ship\Parents\QueryBuilder\QueryBuilder;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Optional;
use Spatie\QueryBuilder\AllowedFilter;

class AchievementRepository
{
    public function getForGame(Game $game): Collection
    {
        return QueryBuilder::for(Achievement::query()->where('game_id', $game->id))
            ->allowedFilters([
                AllowedFilter::partial('steam_localized_name'),
                AllowedFilter::exact('steam_internal_name'),
            ])
            ->allowedSorts(['steam_localized_name', 'created_at'])
            ->defaultSort('steam_localized_name')
            ->get();
    }

    public function countForGame(Game $game): int
    {
        return Achievement::query()->where('game_id', $game->id)->count();
    }

    /**
     * @return \Illuminate\Support\Collection<string, Achievement>
     */
    public function mapBySteamInternalName(Game $game): \Illuminate\Support\Collection
    {
        return Achievement::query()
            ->where('game_id', $game->id)
            ->get()
            ->keyBy('steam_internal_name');
    }

    public function create(Game $game, AchievementCreateData $dto): Achievement
    {
        return Achievement::query()->create([
            'game_id' => $game->id,
            'steam_localized_name' => $dto->steam_localized_name,
            'steam_localized_desc' => $dto->steam_localized_desc,
            'steam_internal_name' => $dto->steam_internal_name,
        ]);
    }

    /**
     * @return array{achievement: Achievement, was_created: bool}
     */
    public function upsertFromSteam(Game $game, SteamGameAchievementDto $dto): array
    {
        $achievement = Achievement::query()->updateOrCreate(
            [
                'game_id' => $game->id,
                'steam_internal_name' => $dto->internal_name,
            ],
            [
                'steam_localized_name' => $dto->localized_name,
                'steam_localized_desc' => $dto->localized_desc,
                'steam_icon' => $dto->icon,
                'steam_icon_gray' => $dto->icon_gray,
                'steam_hidden' => $dto->hidden,
                'steam_player_percent_unlocked' => $dto->player_percent_unlocked,
                'steam_internal_key' => $dto->internal_key,
                'steam_min_progress_int' => $dto->min_progress_int,
                'steam_max_progress_int' => $dto->max_progress_int,
                'steam_groupid' => $dto->groupid,
                'steam_archived' => $dto->archived,
                'steam_progress_type' => $dto->progress_type,
            ],
        );

        return [
            'achievement' => $achievement,
            'was_created' => $achievement->wasRecentlyCreated,
        ];
    }

    public function update(Achievement $achievement, AchievementUpdateData $dto): Achievement
    {
        $attributes = [];

        foreach ($dto->toArray() as $key => $value) {
            if ($value instanceof Optional) {
                continue;
            }

            $attributes[$key] = $value;
        }

        if ($attributes !== []) {
            $achievement->update($attributes);
        }

        return $achievement->refresh();
    }

    public function delete(Achievement $achievement): bool
    {
        return (bool) $achievement->delete();
    }
}
