<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\Data\Repositories;

use App\Containers\MusicSection\History\Data\DTO\CreateHistoryDto;
use App\Containers\MusicSection\History\Data\DTO\UpdateHistoryDto;
use App\Containers\MusicSection\History\Models\History;
use App\Containers\MusicSection\History\Support\HistoryTimezone;
use App\Ship\Parents\QueryBuilder\QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\QueryBuilder\AllowedFilter;

class HistoryRepository
{
    public const PER_PAGE = 50;

    public function __construct(
        private readonly HistoryTimezone $historyTimezone,
    ) {
    }

    public function paginateForUser(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 100));
        $page = max(1, $page);

        return QueryBuilder::for(History::class)
                           ->where('user_id', $userId)
                           ->allowedFilters([
                               AllowedFilter::exact('track_id'),
                           ])
                           ->allowedSorts(['created_at', 'updated_at'])
                           ->allowedIncludes([
                               'track',
                               'track.artists',
                               'track.album',
                               'track.rate',
                           ])
                           ->with(['track' => fn ($query) => $query->withTrashed()->with([
                               'artists',
                               'rate',
                               'album.albumType',
                           ])])
                           ->orderByDesc('created_at')
                           ->orderByDesc('id')
                           ->paginate($perPage, ['*'], 'page', $page);
    }

    public function countForUser(int $userId): int
    {
        return History::query()->where('user_id', $userId)->count();
    }

    public function firstPlayedAt(int $userId): ?string
    {
        $value = History::query()->where('user_id', $userId)->min('created_at');

        return $value !== null ? (string) $value : null;
    }

    /**
     * @return array<int, int>
     */
    public function countByYear(int $userId): array
    {
        $year = $this->historyTimezone->yearExpression('created_at');
        $rows = History::query()
            ->where('user_id', $userId)
            ->selectRaw($year.' as bucket, COUNT(*) as total')
            ->groupByRaw($year)
            ->orderBy('bucket')
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row->bucket] = (int) $row->total;
        }

        return $counts;
    }

    public function create(CreateHistoryDto $dto): History
    {
        return History::create([
            'user_id' => $dto->user_id,
            'track_id' => $dto->track_id,
            'progress' => $dto->progress,
        ]);
    }

    public function update(History $history, UpdateHistoryDto $dto): History
    {
        $history->update(collect($dto->toArray())->filter(fn (mixed $value) => $value !== null)->all());

        return $history;
    }

    public function delete(History $history): ?bool
    {
        return $history->delete();
    }
}
