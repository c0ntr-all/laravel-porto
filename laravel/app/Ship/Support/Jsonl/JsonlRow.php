<?php

declare(strict_types=1);

namespace App\Ship\Support\Jsonl;

final readonly class JsonlRow
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public int $line,
        public array $values,
    ) {}
}
