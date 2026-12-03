<?php

declare(strict_types=1);

namespace App\Ship\Support\Csv;

final readonly class CsvDocument
{
    /**
     * @param  list<string>  $headers
     * @param  list<CsvRow>  $rows
     */
    public function __construct(
        public array $headers,
        public array $rows,
        public string $delimiter,
    ) {}
}
