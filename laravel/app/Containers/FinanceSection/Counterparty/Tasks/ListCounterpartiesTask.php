<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\Tasks;

use App\Containers\FinanceSection\Counterparty\Data\DTO\ListCounterpartiesDto;
use App\Containers\FinanceSection\Counterparty\Data\Repositories\CounterpartyRepository;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Collection;

class ListCounterpartiesTask extends ParentTask
{
    public function __construct(
        private readonly CounterpartyRepository $counterpartyRepository,
    ) {}

    public function run(ListCounterpartiesDto $dto): Collection
    {
        return $this->counterpartyRepository->list($dto->user_id);
    }
}
