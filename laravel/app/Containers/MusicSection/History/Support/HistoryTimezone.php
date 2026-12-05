<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\Support;

use Illuminate\Support\Carbon;

/**
 * Listening history is stored in UTC and reported in UTC+3.
 */
final class HistoryTimezone
{
    public const OFFSET_HOURS = 3;

    public function shift(Carbon $utc): Carbon
    {
        return $utc->copy()->utc()->addHours(self::OFFSET_HOURS);
    }

    public function now(): Carbon
    {
        return $this->shift(Carbon::now('UTC'));
    }

    public function yearExpression(string $column = 'created_at'): string
    {
        return 'YEAR(DATE_ADD('.$column.', INTERVAL '.self::OFFSET_HOURS.' HOUR))';
    }
}
