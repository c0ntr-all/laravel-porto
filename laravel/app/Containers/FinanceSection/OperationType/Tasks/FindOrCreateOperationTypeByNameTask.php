<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Tasks;

use App\Containers\FinanceSection\OperationType\Data\Repositories\OperationTypeRepository;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Ship\Parents\Tasks\Task as ParentTask;

class FindOrCreateOperationTypeByNameTask extends ParentTask
{
    public function __construct(
        private readonly OperationTypeRepository $operationTypeRepository,
    ) {}

    public function run(int $userId, string $name): OperationType
    {
        return $this->operationTypeRepository->firstOrCreateByName($userId, $name);
    }
}
