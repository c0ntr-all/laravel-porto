<?php

declare(strict_types=1);

namespace App\Containers\GameSection\SteamUser\Data\Repositories;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\SteamUser\Data\DTO\SteamUserUpsertData;
use App\Containers\GameSection\SteamUser\Models\SteamUser;

class SteamUserRepository
{
    public function findByUser(User $user): ?SteamUser
    {
        return SteamUser::query()->where('user_id', $user->id)->first();
    }

    public function findBySteamId(string $steamId): ?SteamUser
    {
        return SteamUser::query()->where('steam_id', $steamId)->first();
    }

    public function link(User $user, string $steamId): SteamUser
    {
        $current = $this->findByUser($user);
        $attributes = ['steam_id' => $steamId];

        if ($current === null || $current->steam_id !== $steamId) {
            $attributes = [
                ...$attributes,
                'persona_name' => '',
                'community_visibility_state' => 0,
                'profile_state' => null,
                'comment_permission' => null,
                'profile_url' => null,
                'avatar' => null,
                'avatar_medium' => null,
                'avatar_full' => null,
                'avatar_hash' => null,
                'last_logoff' => null,
                'persona_state' => 0,
                'real_name' => null,
                'primary_clan_id' => null,
                'time_created' => null,
                'game_count' => null,
                'persona_state_flags' => null,
                'loc_country_code' => null,
                'loc_state_code' => null,
                'loc_city_id' => null,
            ];
        }

        return SteamUser::query()->updateOrCreate(
            ['user_id' => $user->id],
            $attributes,
        );
    }

    public function upsert(User $user, SteamUserUpsertData $dto): SteamUser
    {
        return SteamUser::query()->updateOrCreate(
            ['user_id' => $user->id],
            $dto->toArray(),
        );
    }
}
