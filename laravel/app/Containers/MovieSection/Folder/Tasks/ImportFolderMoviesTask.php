<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Folder\Tasks;

use App\Containers\MovieSection\Folder\Data\DTO\ImportFolderMoviesResult;
use App\Containers\MovieSection\Folder\Data\Repositories\FolderRepository;
use App\Containers\MovieSection\Folder\Enums\SystemMovieFolderEnum;
use App\Containers\MovieSection\Folder\Models\Folder;
use App\Containers\MovieSection\Movie\Models\Movie;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportFolderMoviesTask extends ParentTask
{
    public function __construct(
        private readonly ParseFolderMoviesCsvTask $parseFolderMoviesCsvTask,
        private readonly FolderRepository $folderRepository,
    ) {
    }

    public function run(Folder $folder, string $contents): ImportFolderMoviesResult
    {
        if ($folder->slug === SystemMovieFolderEnum::WATCHED->value) {
            throw ValidationException::withMessages([
                'file' => 'В папку «Просмотрено» нельзя загрузить файл.',
            ]);
        }

        $rows = $this->parseFolderMoviesCsvTask->run($contents);
        $movies = Movie::query()
            ->whereIn('kp_id', array_map(static fn ($row): int => $row->kpId, $rows))
            ->get()
            ->keyBy(static fn (Movie $movie): int => (int) $movie->kp_id);

        $errors = [];

        foreach ($rows as $row) {
            if (!$movies->has($row->kpId)) {
                $errors[] = 'Строка '.$row->line.': фильм с id '.$row->kpId.' не найден.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        $attached = 0;
        $updated = 0;

        DB::transaction(function () use ($folder, $rows, $movies, &$attached, &$updated): void {
            foreach ($rows as $row) {
                /** @var Movie $movie */
                $movie = $movies->get($row->kpId);
                $wasAttached = $this->folderRepository->syncMovieAddedAt($folder, $movie, $row->addedAt);

                if ($wasAttached) {
                    $attached++;
                    continue;
                }

                $updated++;
            }
        });

        return new ImportFolderMoviesResult($attached, $updated);
    }
}
