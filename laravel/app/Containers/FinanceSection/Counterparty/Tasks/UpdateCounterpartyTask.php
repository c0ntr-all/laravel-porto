<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\Tasks;

use App\Containers\FinanceSection\Counterparty\Data\DTO\UpdateCounterpartyDto;
use App\Containers\FinanceSection\Counterparty\Data\Repositories\CounterpartyRepository;
use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Spatie\LaravelData\Optional;

class UpdateCounterpartyTask extends ParentTask
{
    public function __construct(
        private readonly CounterpartyRepository $counterpartyRepository,
    ) {}

    public function run(Counterparty $counterparty, UpdateCounterpartyDto $dto): Counterparty
    {
        if (! ($dto->name instanceof Optional)) {
            $dto->name = trim($dto->name);
        }

        if (! ($dto->key instanceof Optional)) {
            $dto->key = trim($dto->key);
        }

        return $this->counterpartyRepository->update($counterparty, $dto);
    }
}
