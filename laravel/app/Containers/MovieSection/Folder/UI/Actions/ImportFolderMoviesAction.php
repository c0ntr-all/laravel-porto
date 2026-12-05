<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Folder\UI\Actions;

use App\Containers\MovieSection\Folder\Models\Folder;
use App\Containers\MovieSection\Folder\Tasks\ImportFolderMoviesTask;
use App\Containers\MovieSection\Folder\UI\API\Requests\ImportFolderMoviesRequest;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ImportFolderMoviesAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::MOVIE_FOLDER;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::ATTACHED;

    public function __construct(
        private readonly ImportFolderMoviesTask $importFolderMoviesTask,
    ) {
        parent::__construct();
    }

    public function asController(Folder $folder, ImportFolderMoviesRequest $request): JsonResponse
    {
        abort_unless((int) $folder->user_id === (int) $request->user()->id, 404);

        $contents = $request->file('file')?->get();

        if (!is_string($contents)) {
            throw ValidationException::withMessages([
                'file' => 'Не удалось прочитать файл.',
            ]);
        }

        $result = $this->importFolderMoviesTask->run($folder, $contents);
        $this->recordUseCase($folder);

        return response()->json([
            'data' => [
                'attached' => $result->attached,
                'updated' => $result->updated,
            ],
            'meta' => [
                'message' => 'Movies imported into folder successfully!',
            ],
        ], 201);
    }
}
