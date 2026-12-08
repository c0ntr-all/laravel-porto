<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\Tasks;

use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\Game\Support\GameScreenshotPath;
use App\Ship\Helpers\ScreenshotFilenameDate;
use App\Ship\Parents\Tasks\Task as ParentTask;

class ListGameScreenshotsTask extends ParentTask
{
    /**
     * @return list<array{name: string, url: string, thumb_url: string, taken_at: string|null}>
     */
    public function run(Game $game): array
    {
        $appId = (int) $game->steam_id;
        $directory = GameScreenshotPath::screenshotsDirectory($appId);
        if ($directory === null) {
            return [];
        }

        $entries = scandir($directory, SCANDIR_SORT_NONE) ?: [];
        $files = [];

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) {
                continue;
            }

            if (!GameScreenshotPath::isImageFilename($entry)) {
                continue;
            }

            $absolute = $directory.DIRECTORY_SEPARATOR.$entry;
            if (!is_file($absolute)) {
                continue;
            }

            $encoded = rawurlencode($entry);
            $base = '/api/v1/games/'.$game->id.'/screenshots/'.$encoded;
            $files[] = [
                'name' => $entry,
                'mtime' => (int) (@filemtime($absolute) ?: 0),
                'url' => url($base),
                'thumb_url' => url($base.'?thumb=1'),
                'taken_at' => ScreenshotFilenameDate::fromPath($entry),
            ];
        }

        usort($files, static function (array $left, array $right): int {
            $byTime = $right['mtime'] <=> $left['mtime'];

            return $byTime !== 0 ? $byTime : strnatcasecmp($right['name'], $left['name']);
        });

        return array_map(static function (array $file): array {
            unset($file['mtime']);

            return $file;
        }, $files);
    }
}
