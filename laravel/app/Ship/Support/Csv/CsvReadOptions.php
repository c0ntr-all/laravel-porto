<?php

declare(strict_types=1);

namespace App\Ship\Support\Csv;

/**
 * Null delimiter and encoding are detected from the file.
 * Sections can pin either value when the format is already known.
 */
final readonly class CsvReadOptions
{
    public function __construct(
        public ?string $delimiter = null,
        public string $enclosure = '"',
        public string $escape = '\\',
        public bool $hasHeader = true,
        public ?string $fromEncoding = null,
    ) {}
}
