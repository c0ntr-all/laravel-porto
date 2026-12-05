<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\UI\Actions;

use App\Containers\MusicSection\History\Data\Repositories\HistoryRepository;
use App\Containers\MusicSection\History\UI\API\Requests\IndexRequest;
use App\Containers\MusicSection\Track\UI\API\Transformers\TrackTransformer;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use League\Fractal\Pagination\IlluminatePaginatorAdapter;

class ListHistoryTracksAction extends BaseAction
{
    public function __construct(
        private readonly HistoryRepository $historyRepository,
    ) {
    }

    public function asController(IndexRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $tracks = $this->historyRepository->paginateScrobbledTracks(
            (int) auth()->id(),
            (int) ($validated['per_page'] ?? HistoryRepository::CATALOG_PER_PAGE),
            (int) ($validated['page'] ?? 1),
        );

        return fractal($tracks, new TrackTransformer())
            ->withResourceName('tracks')
            ->parseIncludes(['artists', 'album'])
            ->paginateWith(new IlluminatePaginatorAdapter($tracks))
            ->addMeta($this->pageMeta($tracks))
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
