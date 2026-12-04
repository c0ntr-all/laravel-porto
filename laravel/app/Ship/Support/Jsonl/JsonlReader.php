<?php

declare(strict_types=1);

namespace App\Ship\Support\Jsonl;

use JsonException;

/**
 * Reads a JSONL document: one JSON object per line.
 * Blank lines are skipped. The meaning of the object belongs to the caller.
 */
final class JsonlReader
{
    /**
     * @return list<JsonlRow>
     */
    public function readString(string $contents): array
    {
        if (str_starts_with($contents, "\xEF\xBB\xBF")) {
            $contents = substr($contents, 3);
        }

        $contents = str_replace(["\r\n", "\r"], "\n", $contents);
        $rows = [];
        $line = 0;

        foreach (explode("\n", $contents) as $raw) {
            $line++;

            if (trim($raw) === '') {
                continue;
            }

            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw new JsonlParseException('Строка '.$line.': не удалось разобрать JSON.');
            }

            if (! is_array($decoded) || array_is_list($decoded)) {
                throw new JsonlParseException('Строка '.$line.': ожидается JSON-объект.');
            }

            /** @var array<string, mixed> $decoded */
            $rows[] = new JsonlRow($line, $decoded);
        }

        return $rows;
    }
}
