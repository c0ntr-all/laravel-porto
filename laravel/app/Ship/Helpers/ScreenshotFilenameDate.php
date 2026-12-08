<?php

declare(strict_types=1);

namespace App\Ship\Helpers;

/**
 * Steam writes the capture time into the screenshot file name.
 * Compact: 20210820215810_1.jpg. Dashed: 2015-02-20_00001.jpg.
 */
final class ScreenshotFilenameDate
{
    public static function fromPath(string $path): ?string
    {
        $name = pathinfo(str_replace('\\', '/', $path), PATHINFO_FILENAME);
        if ($name === '') {
            return null;
        }

        if (preg_match('/\A(20\d{2})(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})(?:_|\z)/', $name, $match) === 1) {
            return self::dateTime(
                (int) $match[1],
                (int) $match[2],
                (int) $match[3],
                (int) $match[4],
                (int) $match[5],
                (int) $match[6],
            );
        }

        if (preg_match('/\A(20\d{2})-(\d{2})-(\d{2})(?:_|\z)/', $name, $match) === 1) {
            return self::dateTime((int) $match[1], (int) $match[2], (int) $match[3], null, null, null);
        }

        return null;
    }

    private static function dateTime(int $year, int $month, int $day, ?int $hour, ?int $minute, ?int $second): ?string
    {
        if (!checkdate($month, $day, $year)) {
            return null;
        }

        if ($hour === null || $minute === null || $second === null) {
            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }

        if ($hour > 23 || $minute > 59 || $second > 59) {
            return null;
        }

        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $year, $month, $day, $hour, $minute, $second);
    }
}
