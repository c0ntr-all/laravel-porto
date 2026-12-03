<?php

declare(strict_types=1);

namespace App\Ship\Support;

use Illuminate\Support\Str;

final class TechnicalKey
{
    public const MAX_LENGTH = 64;

    public static function fromName(string $name): string
    {
        $key = Str::slug(Str::ascii(trim($name)));
        $key = trim($key, '-');

        if ($key === '') {
            $key = 'item-'.substr(sha1($name), 0, 12);
        }

        return substr($key, 0, self::MAX_LENGTH);
    }

    /**
     * @param  callable(string): bool  $exists
     */
    public static function unique(string $name, callable $exists): string
    {
        $base = self::fromName($name);
        $key = $base;
        $suffix = 2;

        while ($exists($key)) {
            $tail = '-'.$suffix;
            $key = substr($base, 0, self::MAX_LENGTH - strlen($tail)).$tail;
            $suffix++;
        }

        return $key;
    }
}
