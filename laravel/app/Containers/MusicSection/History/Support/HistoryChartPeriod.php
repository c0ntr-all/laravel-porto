<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\Support;

use Illuminate\Support\Carbon;

/**
 * A listening chart window. Dates are UTC+3 calendar days.
 */
final class HistoryChartPeriod
{
    private function __construct(
        private readonly ?Carbon $from,
        private readonly ?Carbon $to,
    ) {
    }

    public static function allTime(): self
    {
        return new self(null, null);
    }

    public static function between(string $from, string $to): self
    {
        return new self(
            Carbon::createFromFormat('Y-m-d', $from)->startOfDay(),
            Carbon::createFromFormat('Y-m-d', $to)->startOfDay(),
        );
    }

    public function isAllTime(): bool
    {
        return $this->from === null || $this->to === null;
    }

    public function unit(): string
    {
        if ($this->isAllTime()) {
            return 'year';
        }

        $days = (int) $this->from->diffInDays($this->to) + 1;

        if ($days <= 31) {
            return 'day';
        }

        if ($days < 90) {
            return 'week';
        }

        if ($days <= 800) {
            return 'month';
        }

        return 'year';
    }

    public function fromUtc(): ?Carbon
    {
        if ($this->from === null) {
            return null;
        }

        return $this->from->copy()->subHours(HistoryTimezone::OFFSET_HOURS);
    }

    public function toUtcExclusive(): ?Carbon
    {
        if ($this->to === null) {
            return null;
        }

        return $this->to->copy()->addDay()->subHours(HistoryTimezone::OFFSET_HOURS);
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    public function buckets(): array
    {
        if ($this->isAllTime()) {
            return [];
        }

        $unit = $this->unit();
        $cursor = $this->from->copy();
        $end = $this->to->copy();

        if ($unit === 'week') {
            $cursor = $cursor->startOfWeek(Carbon::MONDAY);
        } elseif ($unit === 'month') {
            $cursor = $cursor->startOfMonth();
        } elseif ($unit === 'year') {
            $cursor = $cursor->startOfYear();
        }

        $buckets = [];

        while ($cursor->lte($end)) {
            $buckets[] = [
                'key' => $this->key($cursor, $unit),
                'label' => $this->label($cursor, $unit),
            ];
            $cursor = $this->advance($cursor, $unit);
        }

        return $buckets;
    }

    private function advance(Carbon $cursor, string $unit): Carbon
    {
        $next = $cursor->copy();

        return match ($unit) {
            'day' => $next->addDay(),
            'week' => $next->addWeek(),
            'month' => $next->addMonth(),
            default => $next->addYear(),
        };
    }

    private function key(Carbon $cursor, string $unit): string
    {
        return match ($unit) {
            'month' => $cursor->format('Y-m'),
            'year' => $cursor->format('Y'),
            default => $cursor->format('Y-m-d'),
        };
    }

    private function label(Carbon $cursor, string $unit): string
    {
        $shown = $cursor->lt($this->from) ? $this->from->copy() : $cursor->copy();

        return match ($unit) {
            'month' => $cursor->format('M Y'),
            'year' => $cursor->format('Y'),
            default => $shown->format('j M'),
        };
    }
}
