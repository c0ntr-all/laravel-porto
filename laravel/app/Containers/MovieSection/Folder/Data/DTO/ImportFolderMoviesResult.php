<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Folder\Data\DTO;

final class ImportFolderMoviesResult
{
    public function __construct(
        public readonly int $attached,
        public readonly int $updated,
    ) {
    }
}
