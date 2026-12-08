<?php

declare(strict_types=1);

namespace App\Containers\GameSection\PlayerAchievement\Tasks;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\Achievement\Data\Repositories\AchievementRepository;
use App\Containers\GameSection\Achievement\Exceptions\GameMissingSteamIdException;
use App\Containers\GameSection\Achievement\Tasks\UpsertGameAchievementsFromSteamTask;
use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\OwnedGame\Tasks\RecordAchievementProgressTask;
use App\Containers\GameSection\Achievement\Models\Achievement;
use App\Containers\GameSection\PlayerAchievement\Data\Repositories\PlayerAchievementRepository;
use App\Containers\GameSection\PlayerAchievement\Exceptions\SteamUserNotLinkedException;
use App\Containers\GameSection\PlayerAchievement\Models\PlayerAchievement;
use App\Containers\GameSection\Steam\Exceptions\SteamWebApiException;
use App\Containers\GameSection\Steam\Exceptions\SteamWebApiPlayerAchievementsException;
use App\Containers\GameSection\Steam\Support\SteamAchievementStatValue;
use App\Containers\GameSection\Steam\Tasks\FetchSteamPlayerAchievementsTask;
use App\Containers\GameSection\Steam\Tasks\FetchSteamUserStatsTask;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class UpsertPlayerAchievementsFromSteamTask extends ParentTask
{
    public function __construct(
        private readonly AchievementRepository $achievementRepository,
        private readonly PlayerAchievementRepository $playerAchievementRepository,
        private readonly UpsertGameAchievementsFromSteamTask $upsertGameAchievementsFromSteamTask,
        private readonly FetchSteamPlayerAchievementsTask $fetchSteamPlayerAchievementsTask,
        private readonly FetchSteamUserStatsTask $fetchSteamUserStatsTask,
        private readonly RecordAchievementProgressTask $recordAchievementProgressTask,
    ) {}

    /**
     * @return array{
     *     player_achievements: Collection<int, PlayerAchievement>,
     *     created: int,
     *     updated: int,
     *     skipped: int,
     *     total: int,
     *     catalog_imported: bool,
     *     game_name: string|null,
     *     achievements_unlocked: int,
     *     achievements_total: int
     * }
     */
    public function run(User $user, Game $game, ?string $language = null): array
    {
        if ($game->steam_id === null) {
            throw new GameMissingSteamIdException((int) $game->id);
        }

        $steamUser = $user->steamUser;
        if ($steamUser === null) {
            throw new SteamUserNotLinkedException((int) $user->id);
        }

        $catalogImported = false;
        if ($this->achievementRepository->countForGame($game) === 0) {
            $this->upsertGameAchievementsFromSteamTask->run($game);
            $catalogImported = true;
        }

        $catalog = $this->achievementRepository->mapBySteamInternalName($game);

        try {
            $response = $this->fetchSteamPlayerAchievementsTask->run(
                (int) $game->steam_id,
                $steamUser->steam_id,
                $language,
            );
        } catch (SteamWebApiPlayerAchievementsException $exception) {
            if (! $exception->hasNoStats()) {
                throw $exception;
            }

            $this->recordAchievementProgressTask->run((int) $user->id, (int) $game->id, 0, 0);

            return [
                'player_achievements' => (new PlayerAchievement)->newCollection(),
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'total' => 0,
                'catalog_imported' => $catalogImported,
                'game_name' => $game->name,
                'achievements_unlocked' => 0,
                'achievements_total' => 0,
            ];
        }

        $steamTotal = count($response->achievements);
        $steamUnlocked = 0;
        foreach ($response->achievements as $dto) {
            if ($dto->achieved) {
                $steamUnlocked++;
            }
        }
        $this->recordAchievementProgressTask->run((int) $user->id, (int) $game->id, $steamUnlocked, $steamTotal);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        /** @var Collection<int, PlayerAchievement> $playerAchievements */
        $playerAchievements = (new PlayerAchievement)->newCollection();

        foreach ($response->achievements as $dto) {
            $achievement = $catalog->get($dto->apiname);
            if ($achievement === null) {
                $skipped++;

                continue;
            }

            $result = $this->playerAchievementRepository->upsertFromSteam(
                (int) $user->id,
                $achievement,
                $dto,
            );
            $playerAchievements->push($result['player_achievement']->loadMissing('achievement'));

            if ($result['was_created']) {
                $created++;
            } else {
                $updated++;
            }
        }

        $this->applyUserStats($playerAchievements, (int) $game->steam_id, $steamUser->steam_id);

        return [
            'player_achievements' => $playerAchievements,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'total' => $playerAchievements->count(),
            'catalog_imported' => $catalogImported,
            'game_name' => $response->game_name,
            'achievements_unlocked' => $steamUnlocked,
            'achievements_total' => $steamTotal,
        ];
    }

    /**
     * @param  Collection<int, PlayerAchievement>  $playerAchievements
     */
    private function applyUserStats(Collection $playerAchievements, int $appId, string $steamId): void
    {
        $quantitative = $playerAchievements->filter(
            fn (PlayerAchievement $playerAchievement): bool => $this->isQuantitative($playerAchievement->achievement),
        );
        if ($quantitative->isEmpty()) {
            return;
        }

        try {
            $response = $this->fetchSteamUserStatsTask->run($appId, $steamId);
        } catch (SteamWebApiException $exception) {
            Log::warning('game.player_achievements.stats_failed', [
                'app_id' => $appId,
                'error' => $exception->getMessage(),
            ]);

            return;
        }

        $stats = [];
        foreach ($response->stats as $stat) {
            $stats[$stat->name] = $stat->value;
        }

        foreach ($quantitative as $playerAchievement) {
            $achievement = $playerAchievement->achievement;
            if ($achievement === null) {
                continue;
            }

            $this->playerAchievementRepository->updateStatValue(
                $playerAchievement,
                SteamAchievementStatValue::forAchievement($achievement->steam_internal_name, $stats),
            );
        }
    }

    private function isQuantitative(?Achievement $achievement): bool
    {
        if ($achievement === null) {
            return false;
        }

        $max = $achievement->steam_max_progress_int;
        $min = $achievement->steam_min_progress_int ?? 0;

        return $max !== null && $max > $min;
    }
}
