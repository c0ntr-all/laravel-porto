<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Import\Support;

final class SteamReleaseDate
{
    public static function toDateString(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $raw = trim($raw);
        if ($raw === '' || self::isUnreleased($raw)) {
            return null;
        }

        foreach (['M j, Y', 'M d, Y', 'j M, Y', 'd M, Y', 'F j, Y', 'j F, Y', 'Y-m-d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $raw);
            $errors = \DateTimeImmutable::getLastErrors();
            $clean = $errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0);
            if ($date instanceof \DateTimeImmutable && $clean) {
                return $date->format('Y-m-d');
            }
        }

        return self::russian($raw);
    }

    private static function isUnreleased(string $raw): bool
    {
        return preg_match(
            '/coming soon|to be announced|\btba\b|скоро|ожидается|будет объявлен|не анонсир|уточняется/ui',
            $raw,
        ) === 1;
    }

    private static function russian(string $raw): ?string
    {
        $value = mb_strtolower($raw);
        $value = preg_replace('/\s*г\.?\s*$/u', '', $value) ?? $value;
        $value = trim($value);

        if (preg_match('/^(\d{1,2})\s+([a-zа-яё.]+)\s+(\d{4})$/u', $value, $match) !== 1) {
            return null;
        }

        $day = (int) $match[1];
        $year = (int) $match[3];
        $month = self::russianMonth(str_replace('.', '', $match[2]));
        if ($month === null || ! checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    private static function russianMonth(string $token): ?int
    {
        $months = [
            'янв' => 1,
            'фев' => 2,
            'мар' => 3,
            'апр' => 4,
            'мая' => 5,
            'май' => 5,
            'июн' => 6,
            'июл' => 7,
            'авг' => 8,
            'сен' => 9,
            'окт' => 10,
            'ноя' => 11,
            'дек' => 12,
        ];

        foreach ($months as $prefix => $month) {
            if (str_starts_with($token, $prefix)) {
                return $month;
            }
        }

        return null;
    }
}
