<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\UI\Actions;

use App\Containers\MusicSection\History\Data\Repositories\HistoryRepository;
use App\Containers\MusicSection\History\Tasks\ListHistoryTask;
use App\Containers\MusicSection\History\UI\API\Requests\IndexRequest;
use App\Containers\MusicSection\History\UI\API\Transformers\HistoryTransformer;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use League\Fractal\Pagination\IlluminatePaginatorAdapter;

class ListHistoryAction extends BaseAction
{
    public function __construct(
        private readonly ListHistoryTask $listHistoryTask
    ) {
    }

    public function handle(int $userId, int $page, int $perPage): LengthAwarePaginator
    {
        return $this->listHistoryTask->run($userId, $page, $perPage);
    }

    public function asController(IndexRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $history = $this->handle(
            (int) auth()->id(),
            (int) ($validated['page'] ?? 1),
            (int) ($validated['per_page'] ?? HistoryRepository::PER_PAGE),
        );

        return fractal($history, new HistoryTransformer())
            ->withResourceName('history')
            ->parseIncludes(['track', 'track.artists', 'track.album'])
            ->paginateWith(new IlluminatePaginatorAdapter($history))
            ->addMeta($this->pageMeta($history))
            ->respond(200, [], JSON_PRETTY_PRINT);
    }

    /**
     * @return array{
     *     current_page: int,
     *     last_page: int,
     *     per_page: int,
     *     total: int
     * }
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
