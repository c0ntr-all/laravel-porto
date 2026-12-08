<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Steam\Tasks;

use App\Containers\GameSection\Steam\Contracts\SteamWebApiClientInterface;
use App\Containers\GameSection\Steam\Data\DTO\SteamGetUserStatsForGameResponseDto;
use App\Ship\Parents\Tasks\Task as ParentTask;

class FetchSteamUserStatsTask extends ParentTask
{
    public function __construct(
        private readonly SteamWebApiClientInterface $steamWebApiClient,
    ) {}

    public function run(int $appId, string $steamId): SteamGetUserStatsForGameResponseDto
    {
        return $this->steamWebApiClient->getUserStatsForGame($appId, $steamId);
    }
}
