<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Tasks;

use App\Containers\FinanceSection\OperationType\Data\DTO\UpdateOperationTypeDto;
use App\Containers\FinanceSection\OperationType\Data\Repositories\OperationTypeRepository;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Spatie\LaravelData\Optional;

class UpdateOperationTypeTask extends ParentTask
{
    public function __construct(
        private readonly OperationTypeRepository $operationTypeRepository,
    ) {}

    public function run(OperationType $operationType, UpdateOperationTypeDto $dto): OperationType
    {
        if (! ($dto->name instanceof Optional)) {
            $dto->name = trim($dto->name);
        }

        if (! ($dto->key instanceof Optional)) {
            $dto->key = trim($dto->key);
        }

        return $this->operationTypeRepository->update($operationType, $dto);
    }
}
