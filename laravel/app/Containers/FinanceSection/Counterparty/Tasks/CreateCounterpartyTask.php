<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\Tasks;

use App\Containers\FinanceSection\Counterparty\Data\DTO\CreateCounterpartyDto;
use App\Containers\FinanceSection\Counterparty\Data\Repositories\CounterpartyRepository;
use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Ship\Parents\Tasks\Task as ParentTask;

class CreateCounterpartyTask extends ParentTask
{
    public function __construct(
        private readonly CounterpartyRepository $counterpartyRepository,
    ) {}

    public function run(CreateCounterpartyDto $dto): Counterparty
    {
        $dto->name = trim($dto->name);
        $dto->key = $this->blankToNull($dto->key);

        return $this->counterpartyRepository->create($dto);
    }

    private function blankToNull(?string $key): ?string
    {
        if ($key === null) {
            return null;
        }

        $key = trim($key);

        return $key === '' ? null : $key;
    }
}
