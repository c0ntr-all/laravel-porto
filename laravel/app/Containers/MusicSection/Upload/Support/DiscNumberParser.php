<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Upload\Support;

/**
 * Disc index from an MP3 disc tag.
 *
 * Accepts a plain number (1, 2, 3) or the current/total form (1/2, 2/3).
 * The stored value is the current disc, not the total.
 */
final class DiscNumberParser
{
    public function parse(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);
        if ($value === '' || preg_match('/^0*(\d+)\s*(?:\/\s*\d+)?$/u', $value, $matches) !== 1) {
            return null;
        }

        $number = (int) $matches[1];

        return $number > 0 ? $number : null;
    }
}
