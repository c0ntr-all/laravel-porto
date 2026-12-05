<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Artist\UI\API\Transformers;

use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\Tag\UI\API\Transformers\TagWithoutNestedTagsTransformer;
use League\Fractal\Resource\Collection;
use League\Fractal\TransformerAbstract;

class ArtistTransformer extends TransformerAbstract
{
    protected array $availableIncludes = [
        'tags'
    ];

    public function transform(Artist $artist): array
    {
        $payload = [
            'id' => $artist->id,
            'name' => $artist->name,
            'description' => $artist->description,
            'fix_note' => $artist->fix_note,
            'path' => $artist->path,
            'image' => $artist->full_image,
            'created_at' => $artist->created_at->format('Y-m-d H:i:s'),
        ];

        if ($artist->offsetExists('plays_count')) {
            $payload['plays_count'] = (int) $artist->getAttribute('plays_count');
        }

        return $payload;
    }

    public function includeTags(Artist $artist): Collection
    {
        return $this->collection($artist->tags, new TagWithoutNestedTagsTransformer(), 'tags');
    }
}
