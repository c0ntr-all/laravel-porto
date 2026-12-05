<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\Data\DTO;

final class HistoryStats
{
    /**
     * @param list<array{label: string, value: int}> $points
     */
    public function __construct(
        public readonly int $total,
        public readonly float $perDay,
        public readonly int $days,
        public readonly string $unit,
        public readonly array $points,
    ) {
    }
}
