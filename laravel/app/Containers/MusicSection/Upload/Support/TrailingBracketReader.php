<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Upload\Support;

/**
 * Reads a single () or [] group only when it closes the string.
 * "[m]other" has no trailing group; "Album (Live)" does.
 */
final class TrailingBracketReader
{
    /**
     * @return array{inner: string, rest: string}|null
     */
    public function match(string $value): ?array
    {
        $value = rtrim($value);
        if ($value === '' || preg_match('/(?:\[([^\[\]]*)\]|\(([^()]*)\))\s*$/u', $value, $match) !== 1) {
            return null;
        }

        $square = $match[1] ?? '';
        $round = $match[2] ?? '';
        $inner = trim($square !== '' ? $square : $round);
        $rest = rtrim(substr($value, 0, -strlen($match[0])));

        return [
            'inner' => $inner,
            'rest' => $rest,
        ];
    }
}
