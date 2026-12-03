<?php

declare(strict_types=1);

namespace App\Ship\Support\Csv;

final readonly class CsvRow
{
    /**
     * @param  array<string, string>  $values
     */
    public function __construct(
        public int $line,
        public array $values,
    ) {}
}
