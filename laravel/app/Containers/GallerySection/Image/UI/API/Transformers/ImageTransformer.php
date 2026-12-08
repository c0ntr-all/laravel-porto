<?php declare(strict_types=1);

namespace App\Containers\GallerySection\Image\UI\API\Transformers;

use App\Containers\AppSection\Comment\UI\API\Transformers\CommentTransformer;
use App\Containers\AppSection\Tag\UI\API\Transformers\TagTransformer;
use App\Containers\GallerySection\Album\UI\API\Transformers\AlbumTransformer;
use App\Containers\GallerySection\Image\Models\Image;
use App\Ship\Helpers\ScreenshotFilenameDate;
use League\Fractal\Resource\Collection;
use League\Fractal\Resource\Item;
use League\Fractal\TransformerAbstract;

class ImageTransformer extends TransformerAbstract
{
    public function __construct(
        private readonly ?int $userId = null,
    ) {
    }

    protected array $availableIncludes = [
        'album',
        'comments',
        'tags',
    ];

    public function transform(Image $image): array
    {
        return [
            'id' => (string) $image->id,
            'uuid' => (string) $image->uuid,
            'album_id' => (string) $image->album_id,
            'source' => $image->source,
            'width' => $image->width,
            'height' => $image->height,
            'original_path' => $image->base_path,
            'list_thumb_path' => $image->list_thumb_path,
            'preview_thumb_path' => $image->preview_thumb_path,
            'description' => $image->description,
            'thumb_status' => $image->thumb_status ?: 'ready',
            'file_missing' => (bool) $image->file_missing,
            'file_size' => $image->file_size,
            'file_mtime' => $image->file_mtime,
            'taken_at' => $image->taken_at?->format('Y-m-d H:i:s')
                ?? ScreenshotFilenameDate::fromPath((string) $image->external_url),
            'saved_from_id' => $image->saved_from_id ? (string) $image->saved_from_id : null,
            'created_at' => $image->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $image->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    public function includeAlbum(Image $image): ?Item
    {
        $album = $image->relationLoaded('album') ? $image->album : $image->album()->first();

        if ($album === null) {
            return null;
        }

        return $this->item($album, new AlbumTransformer(), 'albums');
    }

    public function includeComments(Image $image): Collection
    {
        $comments = $image->relationLoaded('comments') ? $image->comments : $image->comments()->get();

        return $this->collection($comments, new CommentTransformer(), 'comments')
                    ->setMeta(['count' => $comments->count()]);
    }

    public function includeTags(Image $image): Collection
    {
        $userId = $this->userId ?? (int) auth()->id();
        $tags = $image->tagsForUser($userId)->get();

        return $this->collection($tags, new TagTransformer(), 'tags')
                    ->setMeta(['count' => $tags->count()]);
    }
}
