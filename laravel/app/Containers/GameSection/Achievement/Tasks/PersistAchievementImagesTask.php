<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Achievement\Tasks;

use App\Containers\GameSection\Achievement\Models\Achievement;
use App\Containers\GameSection\Achievement\Support\AchievementImagePath;
use App\Containers\GameSection\Steam\Support\SteamAchievementIconUrl;
use App\Ship\Helpers\ImageUpload;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PersistAchievementImagesTask extends ParentTask
{
    private const CHUNK_SIZE = 16;

    /**
     * @param  iterable<int, Achievement>  $achievements
     */
    public function runMany(iterable $achievements, int $appId): void
    {
        /** @var array<string, list<array{0: Achievement, 1: string}>> $fieldsByFile */
        $fieldsByFile = [];
        $gameId = null;

        foreach ($achievements as $achievement) {
            $gameId ??= (int) $achievement->game_id;

            foreach (['steam_icon', 'steam_icon_gray'] as $field) {
                $filename = $this->downloadableFilename($achievement->{$field});
                if ($filename === null) {
                    continue;
                }

                $fieldsByFile[$filename][] = [$achievement, $field];
            }
        }

        if ($fieldsByFile === [] || $gameId === null) {
            return;
        }

        $paths = $this->download($appId, $gameId, array_keys($fieldsByFile));
        $dirty = [];

        foreach ($fieldsByFile as $filename => $usages) {
            $path = $paths[$filename] ?? null;
            if ($path === null) {
                continue;
            }

            foreach ($usages as [$achievement, $field]) {
                $achievement->{$field} = $path;
                $dirty[spl_object_id($achievement)] = $achievement;
            }
        }

        foreach ($dirty as $achievement) {
            $achievement->save();
        }
    }

    private function downloadableFilename(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $filename = trim($value);
        if ($filename === '' || str_contains($filename, '/') || str_contains($filename, '\\')) {
            return null;
        }

        if (SteamAchievementIconUrl::fromFilename(1, $filename) === null) {
            return null;
        }

        return $filename;
    }

    /**
     * @param  list<string>  $filenames
     * @return array<string, string>
     */
    private function download(int $appId, int $gameId, array $filenames): array
    {
        $urls = [];
        foreach ($filenames as $filename) {
            $url = SteamAchievementIconUrl::fromFilename($appId, $filename);
            if ($url !== null) {
                $urls[$filename] = $url;
            }
        }

        $saved = [];
        foreach (array_chunk($urls, self::CHUNK_SIZE, true) as $chunk) {
            try {
                $responses = Http::pool(function (Pool $pool) use ($chunk): array {
                    $requests = [];
                    foreach ($chunk as $filename => $url) {
                        $requests[$filename] = $pool->as($filename)
                            ->withHeaders([
                                'User-Agent' => 'Mozilla/5.0 (compatible; HomePortal/1.0)',
                                'Accept' => 'image/*,*/*;q=0.8',
                            ])
                            ->withOptions(['verify' => false])
                            ->timeout(15)
                            ->connectTimeout(5)
                            ->get($url);
                    }

                    return $requests;
                });
            } catch (Throwable $exception) {
                Log::warning('game.achievement_image.import_failed', [
                    'game_id' => $gameId,
                    'app_id' => $appId,
                    'error' => $exception->getMessage(),
                ]);

                continue;
            }

            foreach ($chunk as $filename => $url) {
                $response = $responses[$filename] ?? null;
                if (!$response instanceof Response || !$response->successful() || $response->body() === '') {
                    Log::warning('game.achievement_image.import_failed', [
                        'game_id' => $gameId,
                        'app_id' => $appId,
                        'filename' => $filename,
                        'url' => $url,
                        'error' => $response instanceof Response
                            ? 'HTTP '.$response->status()
                            : 'Achievement icon request failed.',
                    ]);

                    continue;
                }

                try {
                    $saved[$filename] = ImageUpload::make(
                        $filename,
                        AchievementImagePath::directory($gameId),
                        AchievementImagePath::DISK,
                    )->upload($response->body());
                } catch (Throwable $exception) {
                    Log::warning('game.achievement_image.import_failed', [
                        'game_id' => $gameId,
                        'app_id' => $appId,
                        'filename' => $filename,
                        'url' => $url,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        }

        return $saved;
    }
}
