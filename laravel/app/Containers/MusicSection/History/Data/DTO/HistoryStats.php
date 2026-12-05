<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\Data\DTO;

final class HistoryStats
{
    /**
     * @param list<array{label: string, value: int}> $points
     * @param list<array{label: string, value: int}> $artistPoints
     * @param list<array{label: string, value: int}> $albumPoints
     * @param list<array{label: string, value: int}> $trackPoints
     */
    public function __construct(
        public readonly int $total,
        public readonly float $perDay,
        public readonly int $days,
        public readonly string $unit,
        public readonly array $points,
        public readonly int $artistsTotal,
        public readonly array $artistPoints,
        public readonly int $albumsTotal,
        public readonly array $albumPoints,
        public readonly int $tracksTotal,
        public readonly array $trackPoints,
    ) {
    }
}
