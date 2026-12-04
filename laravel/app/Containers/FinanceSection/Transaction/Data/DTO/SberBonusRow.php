<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\DTO;

final readonly class SberBonusRow
{
    public function __construct(
        public string $name,
        public string $income,
        public string $outcome,
    ) {}
}
