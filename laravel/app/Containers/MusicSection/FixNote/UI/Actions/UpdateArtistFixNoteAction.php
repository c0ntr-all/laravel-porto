<?php declare(strict_types=1);

namespace App\Containers\MusicSection\FixNote\UI\Actions;

use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\Artist\UI\API\Transformers\ArtistTransformer;
use App\Containers\MusicSection\FixNote\Tasks\UpdateFixNoteTask;
use App\Containers\MusicSection\FixNote\UI\API\Requests\UpdateFixNoteRequest;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class UpdateArtistFixNoteAction extends BaseAction
{
    public function __construct(private readonly UpdateFixNoteTask $task)
    {
    }

    public function asController(Artist $artist, UpdateFixNoteRequest $request): JsonResponse
    {
        /** @var Artist $updated */
        $updated = $this->task->run($artist, $request->validated('note'));
        $updated->loadMissing('tags');

        return fractal($updated, new ArtistTransformer())
            ->parseIncludes(['tags'])
            ->withResourceName('artists')
            ->addMeta(['message' => 'Fix note saved'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
