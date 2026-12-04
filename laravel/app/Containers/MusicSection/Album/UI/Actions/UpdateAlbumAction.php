<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Album\UI\Actions;

use App\Containers\MusicSection\Album\Data\DTO\UpdateAlbumDto;
use App\Containers\MusicSection\Album\Models\Album;
use App\Containers\MusicSection\Album\Models\AlbumDisc;
use App\Containers\MusicSection\Album\Tasks\AssertAlbumCanBeGroupedUnderTask;
use App\Containers\MusicSection\Album\Tasks\RelocateAlbumFolderTask;
use App\Containers\MusicSection\Album\Tasks\SyncArtistsForAlbumTask;
use App\Containers\MusicSection\Album\Tasks\UpdateAlbumTask;
use App\Containers\MusicSection\Album\Tasks\UploadAlbumCoverTask;
use App\Containers\MusicSection\Album\UI\API\Requests\UpdateRequest;
use App\Containers\MusicSection\Album\UI\API\Transformers\AlbumTransformer;
use App\Containers\MusicSection\Tag\Data\DTO\SyncTagsDto;
use App\Containers\MusicSection\Tag\Tasks\SyncTagsTask;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class UpdateAlbumAction extends BaseAction
{
    public function __construct(
        private readonly UpdateAlbumTask $updateAlbumTask,
        private readonly SyncArtistsForAlbumTask $syncArtistsForAlbumTask,
        private readonly AssertAlbumCanBeGroupedUnderTask $assertAlbumCanBeGroupedUnderTask,
        private readonly SyncTagsTask $syncTagsTask,
        private readonly UploadAlbumCoverTask $uploadAlbumCoverTask,
        private readonly RelocateAlbumFolderTask $relocateAlbumFolderTask
    )
    {
    }

    public function handle(Album $album, array $requestData): Album
    {
        return DB::transaction(function () use ($album, $requestData) {
            $artistIds = $requestData['artist_ids']
                ?? $album->artists()->pluck('music_artists.id')->map(static fn (mixed $id): int => (int) $id)->all();
            $parentId = array_key_exists('parent_id', $requestData)
                ? ($requestData['parent_id'] !== null ? (int) $requestData['parent_id'] : null)
                : ($album->parent_id !== null ? (int) $album->parent_id : null);

            $shouldAssertGroup = array_key_exists('parent_id', $requestData)
                || array_key_exists('artist_ids', $requestData);

            if ($shouldAssertGroup) {
                $this->assertAlbumCanBeGroupedUnderTask->run($parentId, $artistIds, $album);
            }

            $folder = $requestData['path'] ?? null;
            if (is_string($folder) && trim($folder) !== '') {
                $album = $this->relocateAlbumFolderTask->run($album, $folder);
                $requestData['path'] = $album->path;
            }

            $dto = UpdateAlbumDto::from($requestData);

            if (!empty($requestData['image_file'])) {
                $artistId = $requestData['artist_ids'][0]
                    ?? $album->artists()->value('music_artists.id')
                    ?? $album->id;

                $dto->image = $this->uploadAlbumCoverTask->run(
                    $requestData['image_file'],
                    (int) $artistId
                );
            }

            $album = $this->updateAlbumTask->run($album, $dto);

            if ($dto->image !== null && array_key_exists('image_file', $requestData)) {
                $album->tracks()->update(['image' => $dto->image]);
            }

            if (array_key_exists('artist_ids', $requestData)) {
                $this->syncArtistsForAlbumTask->run($album, $requestData['artist_ids']);
            }

            if (array_key_exists('tags', $requestData)) {
                $this->syncTagsTask->run($album, SyncTagsDto::from(['tags' => $requestData['tags'] ?? []]));
            }

            if (array_key_exists('discs', $requestData)) {
                $this->syncDiscNames($album, $requestData['discs'] ?? []);
            }

            return $album->load([
                'artists',
                'tags',
                'versions.albumType',
                'parent.albumType',
                'albumType',
                'discs' => fn ($query) => $query->withCount('tracks'),
            ]);
        });
    }

    public function asController(Album $album, UpdateRequest $request): JsonResponse
    {
        $album = $this->handle($album, $request->validated());

        return fractal($album, new AlbumTransformer())
            ->parseIncludes(['artists', 'tags', 'versions', 'parent', 'discs'])
            ->withResourceName('albums')
            ->addMeta(['message' => 'Album updated successfully!'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }

    /**
     * @param list<array{id?: int|string, name?: string}> $discs
     */
    private function syncDiscNames(Album $album, array $discs): void
    {
        foreach ($discs as $discData) {
            $discId = isset($discData['id']) ? (int) $discData['id'] : 0;
            $name = isset($discData['name']) ? trim((string) $discData['name']) : '';

            if ($discId <= 0 || $name === '') {
                continue;
            }

            AlbumDisc::query()
                ->where('album_id', $album->id)
                ->whereKey($discId)
                ->update(['name' => $name]);
        }
    }
}
