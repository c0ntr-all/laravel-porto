<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Album\UI\API\Transformers;

use App\Containers\MusicSection\Album\Models\Album;
use App\Containers\MusicSection\Artist\UI\API\Transformers\ArtistInAlbumTransformer;
use App\Containers\MusicSection\Tag\UI\API\Transformers\TagTransformer;
use App\Containers\MusicSection\Track\UI\API\Transformers\TrackTransformer;
use League\Fractal\Resource\Collection;
use League\Fractal\Resource\Item;
use League\Fractal\Resource\NullResource;
use League\Fractal\TransformerAbstract;

class AlbumTransformer extends TransformerAbstract
{
    protected array $availableIncludes = [
        'artists', 'tracks', 'tags', 'versions', 'parent', 'discs',
    ];

    public function transform(Album $album): array
    {
        $payload = [
            'id' => $album->id,
            'parent_id' => $album->parent_id,
            'album_type_id' => $album->album_type_id,
            'album_type' => AlbumTypeTransformer::payload($album->albumType),
            'name' => $album->name,
            'edition' => $album->edition,
            'date' => $album->date?->format('Y-m-d'),
            'description' => $album->description,
            'fix_note' => $album->fix_note,
            'path' => $album->path,
            'image' => $album->full_image,
            'is_version' => $album->parent_id !== null,
            'versions_count' => $album->versions_count ?? $album->versions->count(),
            'discs_count' => $album->discs_count ?? $album->discs->count(),
            'created_at' => $album->created_at->format('Y-m-d H:i:s'),
        ];

        if ($album->offsetExists('plays_count')) {
            $payload['plays_count'] = (int) $album->getAttribute('plays_count');
        }

        return $payload;
    }

    public function includeArtists(Album $album): Collection
    {
        return $this->collection($album->artists, new ArtistInAlbumTransformer(), 'artists');
    }

    public function includeTracks(Album $album): Collection
    {
        return $this->collection($album->tracks, new TrackTransformer(), 'tracks');
    }

    public function includeTags(Album $album): Collection
    {
        return $this->collection($album->tags, new TagTransformer(), 'tags');
    }

    public function includeVersions(Album $album): Collection
    {
        return $this->collection($album->versions, new VersionTransformer(), 'versions')
                    ->setMeta(['count' => $album->versions->count()]);
    }

    public function includeParent(Album $album): Item|NullResource
    {
        if (!$album->parent) {
            return $this->null();
        }

        return $this->item($album->parent, new VersionTransformer(), 'albums');
    }

    public function includeDiscs(Album $album): Collection
    {
        return $this->collection($album->discs, new AlbumDiscTransformer(), 'discs')
                    ->setMeta(['count' => $album->discs->count()]);
    }
}
