<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\DTO;

use App\Containers\FinanceSection\Transaction\Models\Transaction;

final readonly class ImportSberOperationsResult
{
    /**
     * @param  list<Transaction>  $transactions
     */
    public function __construct(
        public array $transactions,
        public int $correspondentsCreated,
        public int $operationTypesCreated,
        public int $bonusesCreated,
        public int $skipped,
    ) {}
}
