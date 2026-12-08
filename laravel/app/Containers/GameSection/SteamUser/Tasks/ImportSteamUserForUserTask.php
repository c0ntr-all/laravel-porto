<?php

declare(strict_types=1);

namespace App\Containers\GameSection\SteamUser\Tasks;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\Steam\Tasks\FetchSteamOwnedGamesTask;
use App\Containers\GameSection\Steam\Tasks\FetchSteamPlayerSummaryTask;
use App\Containers\GameSection\SteamUser\Data\Repositories\SteamUserRepository;
use App\Containers\GameSection\SteamUser\Exceptions\SteamIdAlreadyLinkedException;
use App\Containers\GameSection\SteamUser\Models\SteamUser;
use App\Ship\Parents\Tasks\Task as ParentTask;

class ImportSteamUserForUserTask extends ParentTask
{
    public function __construct(
        private readonly FetchSteamPlayerSummaryTask $fetchSteamPlayerSummaryTask,
        private readonly FetchSteamOwnedGamesTask $fetchSteamOwnedGamesTask,
        private readonly UpsertSteamUserFromApiTask $upsertSteamUserFromApiTask,
        private readonly SteamUserRepository $steamUserRepository,
    ) {}

    public function run(User $user, string $steamId): SteamUser
    {
        $steamId = trim($steamId);
        $existing = $this->steamUserRepository->findBySteamId($steamId);
        if ($existing !== null && (int) $existing->user_id !== (int) $user->id) {
            throw new SteamIdAlreadyLinkedException($steamId, (int) $existing->user_id);
        }

        $summary = $this->fetchSteamPlayerSummaryTask->run($steamId);
        $owned = $this->fetchSteamOwnedGamesTask->run($steamId);
        $steamUser = $this->upsertSteamUserFromApiTask->run($user, $summary);
        $wasCreated = $steamUser->wasRecentlyCreated;
        $steamUser->forceFill(['game_count' => $owned->game_count])->save();
        $steamUser->wasRecentlyCreated = $wasCreated;

        return $steamUser;
    }
}
