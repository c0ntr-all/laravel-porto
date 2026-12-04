<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Artist\UI\Actions;

use App\Containers\MusicSection\Artist\Data\DTO\UpdateArtistDto;
use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\Artist\Tasks\RelocateArtistFolderTask;
use App\Containers\MusicSection\Artist\Tasks\UpdateArtistTask;
use App\Containers\MusicSection\Artist\Tasks\UploadArtistCoverTask;
use App\Containers\MusicSection\Artist\UI\API\Requests\UpdateRequest;
use App\Containers\MusicSection\Artist\UI\API\Transformers\ArtistTransformer;
use App\Containers\MusicSection\Tag\Data\DTO\SyncTagsDto;
use App\Containers\MusicSection\Tag\Tasks\SyncTagsTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Ship\Parents\Actions\BaseAction;

class UpdateArtistAction extends BaseAction
{

    public function __construct(
        private readonly UpdateArtistTask $updateArtistTask,
        private readonly SyncTagsTask $syncTagsTask,
        private readonly UploadArtistCoverTask $uploadArtistCoverTask,
        private readonly RelocateArtistFolderTask $relocateArtistFolderTask
    )
    {
    }

    /**
     * @param Artist $artist
     * @param array $requestData
     * @return Artist
     */
    public function handle(Artist $artist, array $requestData): Artist
    {
        return DB::transaction(function() use ($artist, $requestData) {
            $folder = $requestData['path'] ?? null;
            if (is_string($folder) && trim($folder) !== '') {
                $artist = $this->relocateArtistFolderTask->run($artist, $folder);
                $requestData['path'] = $artist->path;
            }

            $updateArtistDto = UpdateArtistDto::from([
                'user_id' => auth()->id(),
                ...$requestData,
            ]);

            if (!empty($requestData['image_file'])) {
                $updateArtistDto->image = $this->uploadArtistCoverTask->run(
                    $requestData['image_file'],
                    (string) $artist->id
                );
            }

            $updatedArtist = $this->updateArtistTask->run($artist, $updateArtistDto);

            if (array_key_exists('tags', $requestData)) {
                $syncTagsDto = SyncTagsDto::from(['tags' => $requestData['tags'] ?? []]);
                $this->syncTagsTask->run($updatedArtist, $syncTagsDto);
                $updatedArtist->unsetRelation('tags');
            }

            return $updatedArtist;
        });
    }

    /**
     * @param Artist $artist
     * @param UpdateRequest $request
     * @return JsonResponse
     */
    public function asController(Artist $artist, UpdateRequest $request): JsonResponse
    {
        $updatedArtist = $this->handle($artist, $request->validated());

        return fractal($updatedArtist, new ArtistTransformer())
            ->parseIncludes(['tags'])
            ->withResourceName('artists')
            ->addMeta(['message' => 'Artist updated successfully!'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
