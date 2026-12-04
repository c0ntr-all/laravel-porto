<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Upload\Support;

/**
 * Case-folds an artist or album name and capitalizes each word.
 */
final class MusicNameFormatter
{
    public function titleCase(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        if ($name === '') {
            return '';
        }

        $words = preg_split('/\s+/u', mb_strtolower($name, 'UTF-8')) ?: [];
        $words = array_map(fn (string $word): string => $this->capitalizeWord($word), $words);

        return implode(' ', $words);
    }

    private function capitalizeWord(string $word): string
    {
        if (preg_match('/\p{L}/u', $word, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return $word;
        }

        $offset = (int) $match[0][1];
        $head = substr($word, 0, $offset);
        $tail = substr($word, $offset);
        $first = mb_substr($tail, 0, 1, 'UTF-8');
        $rest = mb_substr($tail, 1, null, 'UTF-8');

        return $head.mb_strtoupper($first, 'UTF-8').$rest;
    }
}
