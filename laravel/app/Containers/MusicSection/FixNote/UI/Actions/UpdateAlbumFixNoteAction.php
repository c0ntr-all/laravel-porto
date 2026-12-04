<?php declare(strict_types=1);

namespace App\Containers\MusicSection\FixNote\UI\Actions;

use App\Containers\MusicSection\Album\Models\Album;
use App\Containers\MusicSection\Album\UI\API\Transformers\AlbumTransformer;
use App\Containers\MusicSection\FixNote\Tasks\UpdateFixNoteTask;
use App\Containers\MusicSection\FixNote\UI\API\Requests\UpdateFixNoteRequest;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class UpdateAlbumFixNoteAction extends BaseAction
{
    public function __construct(private readonly UpdateFixNoteTask $task)
    {
    }

    public function asController(Album $album, UpdateFixNoteRequest $request): JsonResponse
    {
        /** @var Album $updated */
        $updated = $this->task->run($album, $request->validated('note'));

        return fractal($updated, new AlbumTransformer())
            ->withResourceName('albums')
            ->addMeta(['message' => 'Fix note saved'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
