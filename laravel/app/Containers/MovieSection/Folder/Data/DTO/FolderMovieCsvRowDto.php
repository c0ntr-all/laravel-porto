<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Folder\Data\DTO;

use Illuminate\Support\Carbon;

final class FolderMovieCsvRowDto
{
    public function __construct(
        public readonly int $line,
        public readonly int $kpId,
        public readonly Carbon $addedAt,
    ) {
    }
}
