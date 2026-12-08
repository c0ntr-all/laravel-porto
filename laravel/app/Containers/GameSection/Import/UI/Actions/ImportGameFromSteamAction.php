<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Import\UI\Actions;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\Achievement\Tasks\UpsertGameAchievementsFromSteamTask;
use App\Containers\GameSection\Game\Data\Repositories\GameRepository;
use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\Game\Tasks\PersistGameImageTask;
use App\Containers\GameSection\Import\Data\DTO\GameImportCreateData;
use App\Containers\GameSection\Import\Data\DTO\ParsedSteamGameDto;
use App\Containers\GameSection\Import\Data\DTO\SteamStorePageDto;
use App\Containers\GameSection\Import\Enums\GameImportStatusEnum;
use App\Containers\GameSection\Import\Exceptions\SteamStoreException;
use App\Containers\GameSection\Import\Exceptions\SteamStoreGameNotFoundException;
use App\Containers\GameSection\Import\Jobs\ImportGameFromSteamJob;
use App\Containers\GameSection\Import\Models\GameImport;
use App\Containers\GameSection\Import\Support\GameImportLogMeta;
use App\Containers\GameSection\Import\Support\GameStateSnapshot;
use App\Containers\GameSection\Import\Support\SteamStoreUrl;
use App\Containers\GameSection\Import\Tasks\CreateGameImportLogTask;
use App\Containers\GameSection\Import\Tasks\FetchSteamStorePageTask;
use App\Containers\GameSection\Import\Tasks\FinalizeGameImportLogTask;
use App\Containers\GameSection\Import\Tasks\ParseSteamStorePageTask;
use App\Containers\GameSection\Import\Tasks\UpsertImportedGameTask;
use App\Containers\GameSection\Import\UI\API\Requests\ImportRequest;
use App\Containers\GameSection\PlayerAchievement\Tasks\UpsertPlayerAchievementsFromSteamTask;
use App\Containers\GameSection\Import\UI\API\Transformers\GameImportTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImportGameFromSteamAction extends BaseAction
{
    public function __construct(
        private readonly CreateGameImportLogTask $createGameImportLogTask,
        private readonly FetchSteamStorePageTask $fetchSteamStorePageTask,
        private readonly ParseSteamStorePageTask $parseSteamStorePageTask,
        private readonly UpsertImportedGameTask $upsertImportedGameTask,
        private readonly PersistGameImageTask $persistGameImageTask,
        private readonly UpsertGameAchievementsFromSteamTask $upsertGameAchievementsFromSteamTask,
        private readonly UpsertPlayerAchievementsFromSteamTask $upsertPlayerAchievementsFromSteamTask,
        private readonly FinalizeGameImportLogTask $finalizeGameImportLogTask,
        private readonly GameRepository $gameRepository,
    ) {}

    public function handle(int $steamId, int $userId): GameImport
    {
        $import = $this->createGameImportLogTask->run(GameImportCreateData::from([
            'user_id' => $userId,
            'steam_id' => $steamId,
            'source_url' => SteamStoreUrl::app($steamId),
        ]));

        return $this->process($import);
    }

    public function process(GameImport $import): GameImport
    {
        $steamId = (int) $import->steam_id;
        $startedAtNs = hrtime(true);
        $page = null;
        $parsed = null;

        try {
            $page = $this->fetchSteamStorePageTask->run($steamId);
            $parsed = $this->parseSteamStorePageTask->run($page);

            $result = DB::transaction(function () use ($parsed) {
                $existing = $this->gameRepository->findBySteamId($parsed->steam_id, forUpdate: true);
                $before = $existing !== null ? GameStateSnapshot::fromGame($existing) : null;
                $game = $this->upsertImportedGameTask->run($parsed);

                return [
                    'game' => $game,
                    'was_created' => $game->wasRecentlyCreated,
                    'before' => $before,
                ];
            });

            $game = $this->persistImportedGameImage($result['game']);
            $after = GameStateSnapshot::fromGame($game);
            $meta = GameImportLogMeta::from(
                $page,
                $parsed,
                null,
                201,
                $result['before'],
                $after,
                GameStateSnapshot::diff($result['before'], $after),
                $result['was_created'],
            );
            $meta['achievements'] = $this->importAchievementCatalog($game);
            $meta['player_achievements'] = $this->importPlayerAchievements($import, $game);

            return $this->finalizeGameImportLogTask->run(
                import: $import,
                status: GameImportStatusEnum::Completed,
                startedAtNs: $startedAtNs,
                gameId: (int) $game->id,
                wasCreated: $result['was_created'],
                httpStatus: $page->http_status,
                parsedPayload: $parsed->toArray(),
                meta: $meta,
            )->load('game');
        } catch (SteamStoreException $exception) {
            $failed = $this->fail($import, $startedAtNs, $page, $parsed, $exception, $exception->httpStatus);

            throw $exception->withImport($failed);
        } catch (Throwable $exception) {
            $failed = $this->fail($import, $startedAtNs, $page, $parsed, $exception, 500);

            throw new SteamStoreException(
                'Failed to import game from Steam.',
                500,
                $failed,
                $exception,
            );
        }
    }

    public function asController(ImportRequest $request): JsonResponse
    {
        $steamId = (int) $request->validated('steam_id');
        $import = $this->createGameImportLogTask->run(GameImportCreateData::from([
            'user_id' => (int) auth()->id(),
            'steam_id' => $steamId,
            'source_url' => SteamStoreUrl::app($steamId),
        ]));

        try {
            ImportGameFromSteamJob::dispatch($import->id);
        } catch (SteamStoreException $exception) {
            $import = $exception->import ?? $import;

            return $this->respond($import, $exception->httpStatus, $exception->getMessage());
        }

        $import = $import->fresh(['game']) ?? $import;

        if ($import->status === GameImportStatusEnum::Pending) {
            return $this->respond($import, 202, 'Game import started.');
        }

        if ($import->status === GameImportStatusEnum::Failed) {
            return $this->respond(
                $import,
                $import->http_status ?: 500,
                $import->error_message ?: 'Failed to import game from Steam.',
            );
        }

        $message = $import->was_created ? 'Game imported successfully!' : 'Game updated from Steam.';

        return $this->respond($import, 201, $message);
    }

    private function respond(GameImport $import, int $status, string $message): JsonResponse
    {
        return fractal($import, new GameImportTransformer)
            ->parseIncludes(['game'])
            ->withResourceName(ContainerAliasEnum::GAME_IMPORT->value)
            ->addMeta(['message' => $message])
            ->respond($status, [], JSON_PRETTY_PRINT);
    }

    /**
     * @return array{imported: bool, created?: int, updated?: int, total?: int, error?: string}
     */
    private function importAchievementCatalog(Game $game): array
    {
        try {
            $result = $this->upsertGameAchievementsFromSteamTask->run($game);

            return [
                'imported' => true,
                'created' => $result['created'],
                'updated' => $result['updated'],
                'total' => $result['total'],
            ];
        } catch (Throwable $exception) {
            Log::warning('game.achievements.import_failed', [
                'game_id' => $game->id,
                'steam_id' => $game->steam_id,
                'error' => $exception->getMessage(),
            ]);

            return [
                'imported' => false,
                'error' => $exception->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function importPlayerAchievements(GameImport $import, Game $game): array
    {
        $user = User::query()->find($import->user_id);
        if (! $user instanceof User || $user->steamUser === null) {
            return [
                'imported' => false,
                'reason' => 'no_steam_user',
            ];
        }

        try {
            $result = $this->upsertPlayerAchievementsFromSteamTask->run($user, $game);

            return [
                'imported' => true,
                'created' => $result['created'],
                'updated' => $result['updated'],
                'total' => $result['total'],
                'achievements_unlocked' => $result['achievements_unlocked'],
                'achievements_total' => $result['achievements_total'],
            ];
        } catch (Throwable $exception) {
            Log::warning('game.player_achievements.import_failed', [
                'game_id' => $game->id,
                'steam_id' => $game->steam_id,
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return [
                'imported' => false,
                'error' => $exception->getMessage(),
            ];
        }
    }

    private function persistImportedGameImage(Game $game): Game
    {
        try {
            return $this->persistGameImageTask->run($game);
        } catch (Throwable $exception) {
            Log::warning('game.image.import_failed', [
                'game_id' => $game->id,
                'steam_id' => $game->steam_id,
                'img' => $game->img,
                'error' => $exception->getMessage(),
            ]);

            return $game->refresh();
        }
    }

    private function fail(
        GameImport $import,
        int $startedAtNs,
        ?SteamStorePageDto $page,
        ?ParsedSteamGameDto $parsed,
        Throwable $exception,
        int $apiStatus,
    ): GameImport {
        return $this->finalizeGameImportLogTask->run(
            import: $import,
            status: GameImportStatusEnum::Failed,
            startedAtNs: $startedAtNs,
            httpStatus: $page?->http_status ?? ($exception instanceof SteamStoreGameNotFoundException ? 404 : null),
            parsedPayload: $parsed?->toArray(),
            errorMessage: $exception->getMessage(),
            meta: GameImportLogMeta::from($page, $parsed, $exception, $apiStatus),
        );
    }
}
