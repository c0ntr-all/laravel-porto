<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Artist\Tasks;

use App\Containers\MusicSection\Album\Models\Album;
use App\Containers\MusicSection\Album\Tasks\RelocateAlbumFolderTask;
use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\Track\Models\Track;
use App\Containers\MusicSection\Upload\Helpers\PathHelper;
use App\Containers\MusicSection\Upload\Tasks\ResolveLibraryFolderTask;
use App\Ship\Parents\Tasks\Task as ParentTask;
use InvalidArgumentException;

class RelocateArtistFolderTask extends ParentTask
{
    public function __construct(
        private readonly ResolveLibraryFolderTask $resolveLibraryFolderTask,
        private readonly RelocateAlbumFolderTask $relocateAlbumFolderTask
    ) {
    }

    public function run(Artist $artist, string $folder): Artist
    {
        $newFolder = $this->resolveLibraryFolderTask->run($folder, 'path');
        $artist->load(['albums.tracks', 'tracks']);
        $oldFolder = $this->currentFolder($artist);

        if ($oldFolder !== null && strcasecmp($oldFolder, $newFolder) === 0) {
            if ($artist->path !== $newFolder) {
                $artist->path = $newFolder;
                $artist->save();
            }

            return $artist;
        }

        foreach ($artist->albums as $album) {
            $target = $this->albumTarget($album, $oldFolder, $newFolder);
            if ($target === null) {
                continue;
            }

            $this->relocateAlbumFolderTask->run($album, $target, false);
        }

        $artist->load('tracks');

        foreach ($artist->tracks as $track) {
            $this->rebaseTrack($track, $oldFolder, $newFolder);
        }

        $artist->path = $newFolder;
        $artist->save();

        return $artist;
    }

    private function currentFolder(Artist $artist): ?string
    {
        $stored = $this->normalizeOrNull($artist->path);
        if ($stored !== null) {
            return $stored;
        }

        $paths = $artist->albums
            ->pluck('path')
            ->merge($artist->tracks->pluck('path'))
            ->all();

        return PathHelper::commonDirectory($paths);
    }

    private function albumTarget(Album $album, ?string $oldFolder, string $newFolder): ?string
    {
        if ($oldFolder === null) {
            return null;
        }

        $albumFolder = $this->normalizeOrNull($album->path)
            ?? PathHelper::commonDirectory($album->tracks->pluck('path')->all());

        if ($albumFolder === null) {
            return null;
        }

        return PathHelper::rebase($albumFolder, $oldFolder, $newFolder);
    }

    private function rebaseTrack(Track $track, ?string $oldFolder, string $newFolder): void
    {
        if ($oldFolder === null || !is_string($track->path) || trim($track->path) === '') {
            return;
        }

        $track->refresh();

        if (PathHelper::rebase($track->path, $newFolder, $newFolder) !== null) {
            return;
        }

        $rebased = PathHelper::rebase($track->path, $oldFolder, $newFolder);
        if ($rebased === null || $rebased === $track->path) {
            return;
        }

        $track->path = $rebased;
        $track->save();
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
