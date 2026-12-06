<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Achievement\Tasks;

use App\Containers\GameSection\Achievement\Models\Achievement;
use App\Containers\GameSection\Achievement\Support\AchievementImagePath;
use App\Containers\GameSection\Steam\Support\SteamAchievementIconUrl;
use App\Ship\Data\DTO\PersistRemoteImageData;
use App\Ship\Parents\Tasks\Task as ParentTask;
use App\Ship\Tasks\PersistRemoteImageTask;
use Illuminate\Support\Facades\Log;
use Throwable;

class PersistAchievementImagesTask extends ParentTask
{
    /**
     * @var array<int, array<string, string>>
     */
    private array $savedByFilename = [];

    public function __construct(
        private readonly PersistRemoteImageTask $persistRemoteImageTask,
    ) {}

    public function run(Achievement $achievement, int $appId): Achievement
    {
        $icon = $this->persist($appId, (int) $achievement->game_id, $achievement->steam_icon);
        $gray = $this->persist($appId, (int) $achievement->game_id, $achievement->steam_icon_gray);

        if ($icon === $achievement->steam_icon && $gray === $achievement->steam_icon_gray) {
            return $achievement;
        }

        $achievement->steam_icon = $icon;
        $achievement->steam_icon_gray = $gray;
        $achievement->save();

        return $achievement->refresh();
    }

    private function persist(int $appId, int $gameId, ?string $filename): ?string
    {
        if (!is_string($filename)) {
            return null;
        }

        $filename = trim($filename);
        if ($filename === '') {
            return null;
        }

        if (str_contains($filename, '/')) {
            return $filename;
        }

        if (isset($this->savedByFilename[$gameId][$filename])) {
            return $this->savedByFilename[$gameId][$filename];
        }

        $url = SteamAchievementIconUrl::fromFilename($appId, $filename);
        if ($url === null) {
            return $filename;
        }

        try {
            $path = $this->persistRemoteImageTask->run(PersistRemoteImageData::from([
                'url' => $url,
                'directory' => AchievementImagePath::directory($gameId),
                'disk' => AchievementImagePath::DISK,
                'filename' => $filename,
            ]));
            $this->savedByFilename[$gameId][$filename] = $path;

            return $path;
        } catch (Throwable $exception) {
            Log::warning('game.achievement_image.import_failed', [
                'game_id' => $gameId,
                'app_id' => $appId,
                'filename' => $filename,
                'url' => $url,
                'error' => $exception->getMessage(),
            ]);

            return $filename;
        }
    }
}
