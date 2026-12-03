<?php

declare(strict_types=1);

namespace App\Ship\Support\Csv\Contracts;

/**
 * Section-specific mapping of one parsed CSV row.
 * The Ship reader does not know column meaning; a container implements this.
 *
 * @template T
 */
interface CsvRowMapper
{
    /**
     * @param  array<string, string>  $row
     * @return T
     */
    public function map(array $row, int $line): mixed;
}
