<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\UI\Actions;

use App\Containers\MusicSection\Album\UI\API\Transformers\AlbumTransformer;
use App\Containers\MusicSection\History\Data\Repositories\HistoryRepository;
use App\Containers\MusicSection\History\UI\API\Requests\IndexRequest;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use League\Fractal\Pagination\IlluminatePaginatorAdapter;

class ListHistoryAlbumsAction extends BaseAction
{
    public function __construct(
        private readonly HistoryRepository $historyRepository,
    ) {
    }

    public function asController(IndexRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $albums = $this->historyRepository->paginateScrobbledAlbums(
            (int) auth()->id(),
            (int) ($validated['per_page'] ?? HistoryRepository::CATALOG_PER_PAGE),
            (int) ($validated['page'] ?? 1),
        );

        return fractal($albums, new AlbumTransformer())
            ->withResourceName('albums')
            ->parseIncludes(['artists'])
            ->paginateWith(new IlluminatePaginatorAdapter($albums))
            ->addMeta($this->pageMeta($albums))
            ->respond(200, [], JSON_PRETTY_PRINT);
    }

    /**
     * @return array{current_page: int, last_page: int, per_page: int, total: int}
     */
    private function pageMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
