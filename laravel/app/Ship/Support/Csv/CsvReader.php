<?php

declare(strict_types=1);

namespace App\Ship\Support\Csv;

/**
 * Loads a CSV file into header-keyed rows.
 * Delimiter and encoding are detected unless the caller pins them.
 * Column meaning belongs to a section mapper, not to this reader.
 */
final class CsvReader
{
    public function readPath(string $path, ?CsvReadOptions $options = null): CsvDocument
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new CsvParseException('CSV file is not readable.');
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new CsvParseException('CSV file could not be read.');
        }

        return $this->readString($contents, $options);
    }

    public function readString(string $contents, ?CsvReadOptions $options = null): CsvDocument
    {
        $options ??= new CsvReadOptions;
        $contents = $this->decode($contents, $options->fromEncoding);
        $contents = str_replace(["\r\n", "\r"], "\n", $contents);
        $contents = preg_replace('/^\x{FEFF}/u', '', $contents) ?? $contents;

        $delimiter = $options->delimiter ?? $this->detectDelimiter($contents);
        $handle = fopen('php://temp', 'rb+');

        if ($handle === false) {
            throw new CsvParseException('CSV buffer could not be opened.');
        }

        fwrite($handle, $contents);
        rewind($handle);

        $headers = null;
        $rows = [];
        $line = 0;

        while (($data = fgetcsv($handle, null, $delimiter, $options->enclosure, $options->escape)) !== false) {
            $line++;

            if ($this->isEmpty($data)) {
                continue;
            }

            $data = array_map(static fn (mixed $value): string => trim((string) $value), $data);

            if ($headers === null) {
                if ($options->hasHeader) {
                    $headers = $this->headers($data);
                    continue;
                }

                $headers = array_map(static fn (int $index): string => (string) $index, array_keys($data));
            }

            $rows[] = new CsvRow($line, $this->combine($headers, $data));
        }

        fclose($handle);

        return new CsvDocument($headers ?? [], $rows, $delimiter);
    }

    private function decode(string $contents, ?string $fromEncoding): string
    {
        if (str_starts_with($contents, "\xEF\xBB\xBF")) {
            return substr($contents, 3);
        }

        if ($fromEncoding !== null) {
            return $this->convert($contents, $fromEncoding);
        }

        if ($contents === '' || mb_check_encoding($contents, 'UTF-8')) {
            return $contents;
        }

        return $this->convert($contents, 'Windows-1251');
    }

    private function convert(string $contents, string $fromEncoding): string
    {
        $converted = mb_convert_encoding($contents, 'UTF-8', $fromEncoding);

        if (! is_string($converted) || ($contents !== '' && $converted === '')) {
            throw new CsvParseException('CSV encoding could not be converted to UTF-8.');
        }

        return $converted;
    }

    private function detectDelimiter(string $contents): string
    {
        $line = '';

        foreach (explode("\n", $contents) as $candidate) {
            if (trim($candidate) !== '') {
                $line = $candidate;
                break;
            }
        }

        $best = ',';
        $bestScore = 0;

        foreach ([';', ',', "\t"] as $delimiter) {
            $score = $this->countDelimiter($line, $delimiter);

            if ($score > $bestScore) {
                $best = $delimiter;
                $bestScore = $score;
            }
        }

        return $best;
    }

    private function countDelimiter(string $line, string $delimiter): int
    {
        $count = 0;
        $quoted = false;
        $length = strlen($line);

        for ($i = 0; $i < $length; $i++) {
            $char = $line[$i];

            if ($char === '"') {
                $quoted = ! $quoted;
                continue;
            }

            if (! $quoted && $char === $delimiter) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  list<string|null>  $data
     */
    private function isEmpty(array $data): bool
    {
        foreach ($data as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $data
     * @return list<string>
     */
    private function headers(array $data): array
    {
        $headers = [];

        foreach ($data as $header) {
            if ($header === '') {
                throw new CsvParseException('CSV header contains an empty column.');
            }

            if (in_array($header, $headers, true)) {
                throw new CsvParseException('CSV header "'.$header.'" is duplicated.');
            }

            $headers[] = $header;
        }

        return $headers;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<string>  $data
     * @return array<string, string>
     */
    private function combine(array $headers, array $data): array
    {
        $row = [];

        foreach ($headers as $index => $header) {
            $row[$header] = $data[$index] ?? '';
        }

        return $row;
    }
}
