<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\Tasks;

use App\Containers\MusicSection\History\Data\DTO\HistoryStats;
use App\Containers\MusicSection\History\Data\Repositories\HistoryRepository;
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

    public function run(int $userId): HistoryStats
    {
        $total = $this->historyRepository->countForUser($userId);
        $firstPlayedAt = $this->historyRepository->firstPlayedAt($userId);

        if ($total === 0 || $firstPlayedAt === null) {
            return new HistoryStats(0, 0.0, 0, 'year', [], 0, [], 0, [], 0, []);
        }

        $firstDay = $this->historyTimezone->shift(Carbon::parse($firstPlayedAt, 'UTC'))->startOfDay();
        $today = $this->historyTimezone->now()->startOfDay();
        $days = max(1, (int) $firstDay->diffInDays($today, true) + 1);
        $startYear = (int) $firstDay->year;
        $endYear = (int) $today->year;

        return new HistoryStats(
            $total,
            round($total / $days, 2),
            $days,
            'year',
            $this->points($this->historyRepository->countByYear($userId), $startYear, $endYear),
            $this->historyRepository->countDistinctArtists($userId),
            $this->points($this->historyRepository->countDistinctArtistsByYear($userId), $startYear, $endYear),
            $this->historyRepository->countDistinctAlbums($userId),
            $this->points($this->historyRepository->countDistinctAlbumsByYear($userId), $startYear, $endYear),
            $this->historyRepository->countDistinctTracks($userId),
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
}
