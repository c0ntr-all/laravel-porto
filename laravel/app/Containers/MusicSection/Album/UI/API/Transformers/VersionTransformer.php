<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Album\UI\API\Transformers;

use App\Containers\MusicSection\Album\Models\Album;
use League\Fractal\TransformerAbstract;

class VersionTransformer extends TransformerAbstract
{
    public function transform(Album $album): array
    {
        return [
            'id' => $album->id,
            'parent_id' => $album->parent_id,
            'album_type_id' => $album->album_type_id,
            'album_type' => AlbumTypeTransformer::payload($album->albumType),
            'name' => $album->name,
            'edition' => $album->edition,
            'date' => $album->date?->format('Y-m-d'),
            'fix_note' => $album->fix_note,
            'image' => $album->full_image,
            'created_at' => $album->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
