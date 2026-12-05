<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\Data\Repositories;

use App\Containers\MusicSection\Album\Models\Album;
use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\History\Data\DTO\CreateHistoryDto;
use App\Containers\MusicSection\History\Data\DTO\UpdateHistoryDto;
use App\Containers\MusicSection\History\Models\History;
use App\Containers\MusicSection\History\Support\HistoryTimezone;
use App\Containers\MusicSection\Track\Models\Track;
use App\Ship\Parents\QueryBuilder\QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Spatie\QueryBuilder\AllowedFilter;

class HistoryRepository
{
    public const PER_PAGE = 50;

    public const CATALOG_PER_PAGE = 24;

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

    public function countDistinctArtists(int $userId): int
    {
        return $this->countDistinct($userId, 'music_track_artist.artist_id', function (Builder $query): void {
            $query->join('music_track_artist', 'music_track_artist.track_id', '=', 'music_history.track_id');
        });
    }

    public function countDistinctAlbums(int $userId): int
    {
        return $this->countDistinct($userId, 'music_tracks.album_id', function (Builder $query): void {
            $query->join('music_tracks', 'music_tracks.id', '=', 'music_history.track_id')
                ->whereNotNull('music_tracks.album_id');
        });
    }

    public function countDistinctTracks(int $userId): int
    {
        return $this->countDistinct($userId, 'music_history.track_id');
    }

    /**
     * @return array<int, int>
     */
    public function countDistinctArtistsByYear(int $userId): array
    {
        return $this->countDistinctByYear($userId, 'music_track_artist.artist_id', function (Builder $query): void {
            $query->join('music_track_artist', 'music_track_artist.track_id', '=', 'music_history.track_id');
        });
    }

    /**
     * @return array<int, int>
     */
    public function countDistinctAlbumsByYear(int $userId): array
    {
        return $this->countDistinctByYear($userId, 'music_tracks.album_id', function (Builder $query): void {
            $query->join('music_tracks', 'music_tracks.id', '=', 'music_history.track_id')
                ->whereNotNull('music_tracks.album_id');
        });
    }

    /**
     * @return array<int, int>
     */
    public function countDistinctTracksByYear(int $userId): array
    {
        return $this->countDistinctByYear($userId, 'music_history.track_id');
    }

    /**
     * @return array<string, int>
     */
    public function countPlaysByBucket(int $userId, string $bucketSql, Carbon $fromUtc, Carbon $untilUtc): array
    {
        return $this->countGrouped($userId, $bucketSql, 'COUNT(*)', null, $fromUtc, $untilUtc);
    }

    /**
     * @return array<string, int>
     */
    public function countDistinctArtistsByBucket(int $userId, string $bucketSql, Carbon $fromUtc, Carbon $untilUtc): array
    {
        return $this->countGrouped(
            $userId,
            $bucketSql,
            'COUNT(DISTINCT music_track_artist.artist_id)',
            function (Builder $query): void {
                $query->join('music_track_artist', 'music_track_artist.track_id', '=', 'music_history.track_id');
            },
            $fromUtc,
            $untilUtc,
        );
    }

    /**
     * @return array<string, int>
     */
    public function countDistinctAlbumsByBucket(int $userId, string $bucketSql, Carbon $fromUtc, Carbon $untilUtc): array
    {
        return $this->countGrouped(
            $userId,
            $bucketSql,
            'COUNT(DISTINCT music_tracks.album_id)',
            function (Builder $query): void {
                $query->join('music_tracks', 'music_tracks.id', '=', 'music_history.track_id')
                    ->whereNotNull('music_tracks.album_id');
            },
            $fromUtc,
            $untilUtc,
        );
    }

    /**
     * @return array<string, int>
     */
    public function countDistinctTracksByBucket(int $userId, string $bucketSql, Carbon $fromUtc, Carbon $untilUtc): array
    {
        return $this->countGrouped(
            $userId,
            $bucketSql,
            'COUNT(DISTINCT music_history.track_id)',
            null,
            $fromUtc,
            $untilUtc,
        );
    }

    public function paginateScrobbledArtists(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        return Artist::query()
            ->select('music_artists.*')
            ->selectSub($this->artistPlayCountQuery($userId), 'plays_count')
            ->whereIn('music_artists.id', $this->scrobbledArtistIds($userId))
            ->orderByDesc('plays_count')
            ->orderBy('music_artists.name')
            ->orderBy('music_artists.id')
            ->paginate($this->perPage($perPage), ['music_artists.*'], 'page', max(1, $page));
    }

    public function paginateScrobbledAlbums(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        return Album::query()
            ->select('music_albums.*')
            ->selectSub($this->albumPlayCountQuery($userId), 'plays_count')
            ->with(['albumType', 'artists'])
            ->withCount(['versions', 'discs'])
            ->whereIn('music_albums.id', $this->scrobbledAlbumIds($userId))
            ->orderByDesc('plays_count')
            ->orderBy('music_albums.name')
            ->orderBy('music_albums.id')
            ->paginate($this->perPage($perPage), ['music_albums.*'], 'page', max(1, $page));
    }

    public function paginateScrobbledTracks(int $userId, int $perPage, int $page): LengthAwarePaginator
    {
        return Track::withTrashed()
            ->select('music_tracks.*')
            ->selectSub($this->trackPlayCountQuery($userId), 'plays_count')
            ->with(['artists', 'album.albumType', 'rate'])
            ->whereIn('music_tracks.id', $this->scrobbledTrackIds($userId))
            ->orderByDesc('plays_count')
            ->orderBy('music_tracks.name')
            ->orderBy('music_tracks.id')
            ->paginate($this->perPage($perPage), ['music_tracks.*'], 'page', max(1, $page));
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

    private function perPage(int $perPage): int
    {
        return max(1, min($perPage, 100));
    }

    /**
     * @return array<string, int>
     */
    private function countGrouped(
        int $userId,
        string $bucketSql,
        string $aggregateSql,
        ?callable $constrain,
        Carbon $fromUtc,
        Carbon $untilUtc,
    ): array {
        $query = History::query()
            ->where('music_history.user_id', $userId)
            ->where('music_history.created_at', '>=', $fromUtc->format('Y-m-d H:i:s'))
            ->where('music_history.created_at', '<', $untilUtc->format('Y-m-d H:i:s'));

        if ($constrain !== null) {
            $constrain($query);
        }

        $rows = $query
            ->selectRaw($bucketSql.' as bucket, '.$aggregateSql.' as total')
            ->groupByRaw($bucketSql)
            ->orderBy('bucket')
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row->bucket] = (int) $row->total;
        }

        return $counts;
    }

    private function countDistinct(int $userId, string $column, ?callable $constrain = null): int
    {
        $query = History::query()->where('music_history.user_id', $userId);
        if ($constrain !== null) {
            $constrain($query);
        }

        return (int) $query->distinct()->count($column);
    }

    /**
     * @return array<int, int>
     */
    private function countDistinctByYear(int $userId, string $column, ?callable $constrain = null): array
    {
        $year = $this->historyTimezone->yearExpression('music_history.created_at');
        $query = History::query()->where('music_history.user_id', $userId);
        if ($constrain !== null) {
            $constrain($query);
        }

        $rows = $query
            ->selectRaw($year.' as bucket, COUNT(DISTINCT '.$column.') as total')
            ->groupByRaw($year)
            ->orderBy('bucket')
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row->bucket] = (int) $row->total;
        }

        return $counts;
    }

    private function artistPlayCountQuery(int $userId): Builder
    {
        return History::query()
            ->selectRaw('COUNT(*)')
            ->join('music_track_artist as play_artists', 'play_artists.track_id', '=', 'music_history.track_id')
            ->whereColumn('play_artists.artist_id', 'music_artists.id')
            ->where('music_history.user_id', $userId);
    }

    private function albumPlayCountQuery(int $userId): Builder
    {
        return History::query()
            ->selectRaw('COUNT(*)')
            ->join('music_tracks as play_tracks', 'play_tracks.id', '=', 'music_history.track_id')
            ->whereColumn('play_tracks.album_id', 'music_albums.id')
            ->where('music_history.user_id', $userId);
    }

    private function trackPlayCountQuery(int $userId): Builder
    {
        return History::query()
            ->selectRaw('COUNT(*)')
            ->whereColumn('music_history.track_id', 'music_tracks.id')
            ->where('music_history.user_id', $userId);
    }

    private function scrobbledArtistIds(int $userId): Builder
    {
        return History::query()
            ->select('music_track_artist.artist_id')
            ->join('music_track_artist', 'music_track_artist.track_id', '=', 'music_history.track_id')
            ->where('music_history.user_id', $userId)
            ->distinct();
    }

    private function scrobbledAlbumIds(int $userId): Builder
    {
        return History::query()
            ->select('music_tracks.album_id')
            ->join('music_tracks', 'music_tracks.id', '=', 'music_history.track_id')
            ->where('music_history.user_id', $userId)
            ->whereNotNull('music_tracks.album_id')
            ->distinct();
    }

    private function scrobbledTrackIds(int $userId): Builder
    {
        return History::query()
            ->select('music_history.track_id')
            ->where('music_history.user_id', $userId)
            ->distinct();
    }
}
