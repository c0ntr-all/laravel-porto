<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\Tasks;

use App\Containers\MusicSection\History\Data\DTO\HistoryStats;
use App\Containers\MusicSection\History\Data\Repositories\HistoryRepository;
use App\Containers\MusicSection\History\Support\HistoryChartPeriod;
use App\Containers\MusicSection\History\Support\HistoryTimezone;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Carbon;

class SummarizeHistoryTask extends ParentTask
{
    public function __construct(
        private readonly HistoryRepository $historyRepository,
        private readonly HistoryTimezone $historyTimezone,
    ) {
    }

    public function run(int $userId, ?string $from = null, ?string $to = null): HistoryStats
    {
        $total = $this->historyRepository->countForUser($userId);
        $firstPlayedAt = $this->historyRepository->firstPlayedAt($userId);

        if ($total === 0 || $firstPlayedAt === null) {
            return new HistoryStats(0, 0.0, 0, 'year', [], 0, [], 0, [], 0, []);
        }

        $firstDay = $this->historyTimezone->shift(Carbon::parse($firstPlayedAt, 'UTC'))->startOfDay();
        $today = $this->historyTimezone->now()->startOfDay();
        $days = max(1, (int) $firstDay->diffInDays($today, true) + 1);
        $artistsTotal = $this->historyRepository->countDistinctArtists($userId);
        $albumsTotal = $this->historyRepository->countDistinctAlbums($userId);
        $tracksTotal = $this->historyRepository->countDistinctTracks($userId);
        $perDay = round($total / $days, 2);

        if ($from !== null && $to !== null) {
            $period = HistoryChartPeriod::between($from, $to);
            $bucketSql = $this->historyTimezone->bucketExpression($period->unit());
            $fromUtc = $period->fromUtc();
            $untilUtc = $period->toUtcExclusive();

            return new HistoryStats(
                $total,
                $perDay,
                $days,
                $period->unit(),
                $this->rangedPoints($period, $this->historyRepository->countPlaysByBucket($userId, $bucketSql, $fromUtc, $untilUtc)),
                $artistsTotal,
                $this->rangedPoints($period, $this->historyRepository->countDistinctArtistsByBucket($userId, $bucketSql, $fromUtc, $untilUtc)),
                $albumsTotal,
                $this->rangedPoints($period, $this->historyRepository->countDistinctAlbumsByBucket($userId, $bucketSql, $fromUtc, $untilUtc)),
                $tracksTotal,
                $this->rangedPoints($period, $this->historyRepository->countDistinctTracksByBucket($userId, $bucketSql, $fromUtc, $untilUtc)),
            );
        }

        $startYear = (int) $firstDay->year;
        $endYear = (int) $today->year;

        return new HistoryStats(
            $total,
            $perDay,
            $days,
            'year',
            $this->points($this->historyRepository->countByYear($userId), $startYear, $endYear),
            $artistsTotal,
            $this->points($this->historyRepository->countDistinctArtistsByYear($userId), $startYear, $endYear),
            $albumsTotal,
            $this->points($this->historyRepository->countDistinctAlbumsByYear($userId), $startYear, $endYear),
            $tracksTotal,
            $this->points($this->historyRepository->countDistinctTracksByYear($userId), $startYear, $endYear),
        );
    }

    /**
     * @param array<int, int> $counts
     * @return list<array{label: string, value: int}>
     */
    private function points(array $counts, int $startYear, int $endYear): array
    {
        $points = [];

        for ($year = $startYear; $year <= $endYear; $year++) {
            $points[] = [
                'label' => (string) $year,
                'value' => $counts[$year] ?? 0,
            ];
        }

        return $points;
    }

    /**
     * @param array<string, int> $counts
     * @return list<array{label: string, value: int}>
     */
    private function rangedPoints(HistoryChartPeriod $period, array $counts): array
    {
        $points = [];

        foreach ($period->buckets() as $bucket) {
            $points[] = [
                'label' => $bucket['label'],
                'value' => $counts[$bucket['key']] ?? 0,
            ];
        }

        return $points;
    }
}
