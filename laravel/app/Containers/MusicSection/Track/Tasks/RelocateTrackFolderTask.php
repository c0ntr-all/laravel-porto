<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Track\Tasks;

use App\Containers\MusicSection\Track\Models\Track;
use App\Containers\MusicSection\Upload\Helpers\PathHelper;
use App\Containers\MusicSection\Upload\Tasks\ResolveLibraryFolderTask;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class RelocateTrackFolderTask extends ParentTask
{
    public function __construct(
        private readonly ResolveLibraryFolderTask $resolveLibraryFolderTask
    ) {
    }

    public function run(Track $track, string $folder): Track
    {
        $newFolder = $this->resolveLibraryFolderTask->run($folder, 'folder');

        if (!is_string($track->path) || trim($track->path) === '') {
            throw ValidationException::withMessages([
                'folder' => 'Track has no file name to move.',
            ]);
        }

        try {
            $currentFolder = PathHelper::dirname($track->path);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                'folder' => 'Track path is not a Windows path.',
            ]);
        }

        if (strcasecmp($currentFolder, $newFolder) === 0) {
            return $track;
        }

        $nextPath = PathHelper::join($newFolder, PathHelper::basename($track->path));

        try {
            $linuxFile = PathHelper::toLinux($nextPath);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'folder' => $exception->getMessage(),
            ]);
        }

        if (!is_file($linuxFile)) {
            throw ValidationException::withMessages([
                'folder' => 'Audio file was not found in this folder.',
            ]);
        }

        $track->path = $nextPath;
        $track->save();

        return $track;
    }
}
