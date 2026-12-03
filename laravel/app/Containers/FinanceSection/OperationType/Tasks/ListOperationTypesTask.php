<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Tasks;

use App\Containers\FinanceSection\OperationType\Data\DTO\ListOperationTypesDto;
use App\Containers\FinanceSection\OperationType\Data\Repositories\OperationTypeRepository;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Collection;

class ListOperationTypesTask extends ParentTask
{
    public function __construct(
        private readonly OperationTypeRepository $operationTypeRepository,
    ) {}

    public function run(ListOperationTypesDto $dto): Collection
    {
        return $this->operationTypeRepository->list($dto->user_id);
    }
}
