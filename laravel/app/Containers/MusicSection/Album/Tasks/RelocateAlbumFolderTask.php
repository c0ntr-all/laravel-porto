<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Album\Tasks;

use App\Containers\MusicSection\Album\Models\Album;
use App\Containers\MusicSection\Track\Models\Track;
use App\Containers\MusicSection\Upload\Helpers\PathHelper;
use App\Containers\MusicSection\Upload\Tasks\ResolveLibraryFolderTask;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class RelocateAlbumFolderTask extends ParentTask
{
    public function __construct(
        private readonly ResolveLibraryFolderTask $resolveLibraryFolderTask
    ) {
    }

    public function run(Album $album, string $folder, bool $mustExist = true): Album
    {
        $newFolder = $mustExist
            ? $this->resolveLibraryFolderTask->run($folder, 'path')
            : $this->normalizeInsideLibrary($folder);
        $album->loadMissing('tracks');
        $oldFolder = $this->currentFolder($album);

        if ($oldFolder !== null && strcasecmp($oldFolder, $newFolder) === 0) {
            if ($album->path !== $newFolder) {
                $album->path = $newFolder;
                $album->save();
            }

            return $album;
        }

        foreach ($album->tracks as $track) {
            $nextPath = $this->nextTrackPath($track, $oldFolder, $newFolder);
            if ($nextPath === null || $nextPath === $track->path) {
                continue;
            }

            $track->path = $nextPath;
            $track->save();
        }

        $album->path = $newFolder;
        $album->save();

        return $album;
    }

    private function currentFolder(Album $album): ?string
    {
        $stored = $this->normalizeOrNull($album->path);
        if ($stored !== null) {
            return $stored;
        }

        return PathHelper::commonDirectory($album->tracks->pluck('path')->all());
    }

    private function nextTrackPath(Track $track, ?string $oldFolder, string $newFolder): ?string
    {
        if (!is_string($track->path) || trim($track->path) === '') {
            return null;
        }

        if ($oldFolder !== null) {
            $rebased = PathHelper::rebase($track->path, $oldFolder, $newFolder);
            if ($rebased !== null) {
                return $rebased;
            }
        }

        try {
            return PathHelper::join($newFolder, PathHelper::basename($track->path));
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function normalizeInsideLibrary(string $folder): string
    {
        try {
            $normalized = PathHelper::normalizeWindows($folder);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'path' => $exception->getMessage(),
            ]);
        }

        if (!PathHelper::isInsideLibrary($normalized)) {
            throw ValidationException::withMessages([
                'path' => 'Path must be inside the music library.',
            ]);
        }

        return $normalized;
    }

    private function normalizeOrNull(?string $path): ?string
    {
        if (!is_string($path) || trim($path) === '') {
            return null;
        }

        try {
            return PathHelper::normalizeWindows($path);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
