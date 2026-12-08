<?php declare(strict_types=1);

namespace App\Containers\GallerySection\Album\Data\Repositories;

use App\Containers\GallerySection\Album\Data\DTO\AlbumCreateData;
use App\Containers\GallerySection\Album\Data\DTO\AlbumUpdateData;
use App\Containers\GallerySection\Album\Data\DTO\ListAlbumMediaDto;
use App\Containers\GallerySection\Album\Models\Album;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelData\Optional;

class AlbumRepository
{
    /**
     * @param list<string> $with
     */
    public function list(array $with = []): Collection
    {
        $query = Album::query()->orderByDesc('id');

        if ($with !== []) {
            $query->with($with);
        }

        return $query->withCount(['images', 'videos'])->get();
    }

    /**
     * @param list<string> $with
     */
    public function getById(Album $album, array $with = []): Album
    {
        if ($with !== []) {
            $album->load($with);
        }

        return $album->loadCount(['images', 'videos']);
    }

    public function create(AlbumCreateData $dto): Album
    {
        return Album::create($dto->toArray());
    }

    public function update(Album $album, AlbumUpdateData $dto): Album
    {
        $attributes = [];

        foreach (['name', 'description', 'image'] as $field) {
            if (!($dto->{$field} instanceof Optional)) {
                $attributes[$field] = $dto->{$field};
            }
        }

        if ($attributes !== []) {
            $album->update($attributes);
        }

        return $album->refresh();
    }

    public function delete(Album $album): bool
    {
        return (bool) $album->delete();
    }

    public function cursorMedia(Album $album, ListAlbumMediaDto $dto): CursorPaginator
    {
        $images = DB::table('gallery_images as images')
            ->join('gallery_album_image as membership', 'membership.image_id', '=', 'images.id')
            ->where('membership.album_id', $album->id)
            ->select([
                'images.id as media_id',
                DB::raw("'image' as media_type"),
                'images.created_at as created_at',
            ]);

        $videos = DB::table('gallery_videos as videos')
            ->where('videos.album_id', $album->id)
            ->select([
                'videos.id as media_id',
                DB::raw("'video' as media_type"),
                'videos.created_at as created_at',
            ]);

        $source = match ($dto->type) {
            'photo' => $images,
            'video' => $videos,
            default => $images->unionAll($videos),
        };

        return DB::query()
            ->fromSub($source, 'album_media')
            ->orderBy('created_at', $dto->direction)
            ->orderBy('media_type', $dto->direction)
            ->orderBy('media_id', $dto->direction)
            ->cursorPaginate($dto->per_page, ['*'], 'cursor', $dto->cursor);
    }

    public function getSystemAlbumByCode(string $systemCode): Album
    {
        return Album::withoutGlobalScopes()->where('system_code', $systemCode)->firstOrFail();
    }
}
