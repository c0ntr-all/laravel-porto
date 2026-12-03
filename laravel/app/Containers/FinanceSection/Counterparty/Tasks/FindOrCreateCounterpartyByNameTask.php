<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\Tasks;

use App\Containers\FinanceSection\Counterparty\Data\Repositories\CounterpartyRepository;
use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Ship\Parents\Tasks\Task as ParentTask;

class FindOrCreateCounterpartyByNameTask extends ParentTask
{
    public function __construct(
        private readonly CounterpartyRepository $counterpartyRepository,
    ) {}

    public function run(int $userId, string $name): Counterparty
    {
        return $this->counterpartyRepository->firstOrCreateByName($userId, $name);
    }
}
