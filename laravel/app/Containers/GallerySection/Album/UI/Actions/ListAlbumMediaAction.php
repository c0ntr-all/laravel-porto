<?php declare(strict_types=1);

namespace App\Containers\GallerySection\Album\UI\Actions;

use App\Containers\GallerySection\Album\Data\DTO\ListAlbumMediaDto;
use App\Containers\GallerySection\Album\Models\Album;
use App\Containers\GallerySection\Album\Tasks\ListAlbumMediaTask;
use App\Containers\GallerySection\Album\UI\API\Requests\ListAlbumMediaRequest;
use App\Containers\GallerySection\Image\Models\Image;
use App\Containers\GallerySection\Image\UI\API\Transformers\ImageTransformer;
use App\Containers\GallerySection\Video\Models\Video;
use App\Containers\GallerySection\Video\UI\API\Transformers\VideoTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\CursorPaginator;
use League\Fractal\TransformerAbstract;

class ListAlbumMediaAction extends BaseAction
{
    public function __construct(
        private readonly ListAlbumMediaTask $listAlbumMediaTask,
    ) {
    }

    public function asController(Album $album, ListAlbumMediaRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $sort = (string) ($validated['sort'] ?? '-created_at');
        $dto = ListAlbumMediaDto::from([
            'per_page' => (int) ($validated['per_page'] ?? 30),
            'cursor' => $validated['cursor'] ?? null,
            'direction' => $sort === 'created_at' ? 'asc' : 'desc',
            'type' => $validated['type'] ?? null,
        ]);

        $page = $this->listAlbumMediaTask->run($album, $dto);
        $userId = (int) auth()->id();
        $data = [];
        $included = [];

        foreach ($page['items'] as $item) {
            $payload = fractal($item, $this->transformer($item, $userId))
                ->withResourceName($this->resourceName($item))
                ->parseIncludes('tags')
                ->toArray();

            if (isset($payload['data']) && is_array($payload['data'])) {
                $data[] = $payload['data'];
            }

            foreach ($payload['included'] ?? [] as $resource) {
                if (!is_array($resource)) {
                    continue;
                }

                $included[$resource['type'].':'.$resource['id']] = $resource;
            }
        }

        return response()->json([
            'data' => $data,
            'included' => array_values($included),
            'meta' => $this->cursorMeta($page['paginator']),
        ]);
    }

    private function transformer(Model $item, int $userId): TransformerAbstract
    {
        return $item instanceof Video
            ? new VideoTransformer($userId)
            : new ImageTransformer($userId);
    }

    private function resourceName(Model $item): string
    {
        return $item instanceof Image
            ? ContainerAliasEnum::GALLERY_IMAGE->value
            : ContainerAliasEnum::GALLERY_VIDEO->value;
    }

    /**
     * @return array{
     *     per_page: int,
     *     has_more: bool,
     *     next_cursor: string|null,
     *     prev_cursor: string|null,
     *     next_page_url: string|null,
     *     prev_page_url: string|null
     * }
     */
    private function cursorMeta(CursorPaginator $paginator): array
    {
        return [
            'per_page' => $paginator->perPage(),
            'has_more' => $paginator->hasMorePages(),
            'next_cursor' => $paginator->nextCursor()?->encode(),
            'prev_cursor' => $paginator->previousCursor()?->encode(),
            'next_page_url' => $paginator->nextPageUrl(),
            'prev_page_url' => $paginator->previousPageUrl(),
        ];
    }
}
