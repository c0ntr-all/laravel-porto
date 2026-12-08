<?php declare(strict_types=1);

namespace App\Containers\GallerySection\Album\Tasks;

use App\Containers\GallerySection\Album\Data\DTO\ListAlbumMediaDto;
use App\Containers\GallerySection\Album\Data\Repositories\AlbumRepository;
use App\Containers\GallerySection\Album\Models\Album;
use App\Containers\GallerySection\Image\Models\Image;
use App\Containers\GallerySection\Video\Models\Video;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Collection;

class ListAlbumMediaTask extends ParentTask
{
    public function __construct(
        private readonly AlbumRepository $albumRepository,
    ) {
    }

    /**
     * @return array{items: list<Model>, paginator: CursorPaginator}
     */
    public function run(Album $album, ListAlbumMediaDto $dto): array
    {
        $paginator = $this->albumRepository->cursorMedia($album, $dto);
        $rows = collect($paginator->items());
        $images = $this->models(Image::class, $rows, 'image');
        $videos = $this->models(Video::class, $rows, 'video');
        $items = [];

        foreach ($rows as $row) {
            $id = (string) $row->media_id;
            $model = $row->media_type === 'video' ? $videos->get($id) : $images->get($id);

            if ($model instanceof Model) {
                $items[] = $model;
            }
        }

        return [
            'items' => $items,
            'paginator' => $paginator,
        ];
    }

    /**
     * @param class-string<Model> $model
     * @param Collection<int, object> $rows
     * @return Collection<string, Model>
     */
    private function models(string $model, Collection $rows, string $type): Collection
    {
        $ids = $rows
            ->where('media_type', $type)
            ->pluck('media_id')
            ->filter()
            ->values()
            ->all();

        if ($ids === []) {
            return collect();
        }

        return $model::query()
            ->whereIn('id', $ids)
            ->get()
            ->keyBy(fn (Model $item): string => (string) $item->getKey());
    }
}
