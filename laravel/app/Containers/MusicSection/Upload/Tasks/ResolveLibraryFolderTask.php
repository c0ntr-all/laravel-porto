<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Upload\Tasks;

use App\Containers\MusicSection\Upload\Helpers\PathHelper;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ResolveLibraryFolderTask extends ParentTask
{
    public function run(string $folder, string $field = 'path'): string
    {
        try {
            $normalized = PathHelper::normalizeWindows($folder);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                $field => $exception->getMessage(),
            ]);
        }

        if (!PathHelper::isInsideLibrary($normalized)) {
            throw ValidationException::withMessages([
                $field => 'Path must be inside the music library.',
            ]);
        }

        try {
            PathHelper::resolveLibraryDirectory($normalized);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                $field => 'Folder was not found in the music library.',
            ]);
        }

        return $normalized;
    }
}
