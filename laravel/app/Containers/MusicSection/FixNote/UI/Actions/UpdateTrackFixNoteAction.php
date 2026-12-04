<?php declare(strict_types=1);

namespace App\Containers\MusicSection\FixNote\UI\Actions;

use App\Containers\MusicSection\FixNote\Tasks\UpdateFixNoteTask;
use App\Containers\MusicSection\FixNote\UI\API\Requests\UpdateFixNoteRequest;
use App\Containers\MusicSection\Track\Models\Track;
use App\Containers\MusicSection\Track\UI\API\Transformers\TrackTransformer;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class UpdateTrackFixNoteAction extends BaseAction
{
    public function __construct(private readonly UpdateFixNoteTask $task)
    {
    }

    public function asController(Track $track, UpdateFixNoteRequest $request): JsonResponse
    {
        /** @var Track $updated */
        $updated = $this->task->run($track, $request->validated('note'));

        return fractal($updated, new TrackTransformer())
            ->withResourceName('tracks')
            ->addMeta(['message' => 'Fix note saved'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
