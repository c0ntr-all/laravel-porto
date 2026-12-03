<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Tasks;

use App\Containers\FinanceSection\OperationType\Data\DTO\CreateOperationTypeDto;
use App\Containers\FinanceSection\OperationType\Data\Repositories\OperationTypeRepository;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Ship\Parents\Tasks\Task as ParentTask;

class CreateOperationTypeTask extends ParentTask
{
    public function __construct(
        private readonly OperationTypeRepository $operationTypeRepository,
    ) {}

    public function run(CreateOperationTypeDto $dto): OperationType
    {
        $dto->name = trim($dto->name);
        $dto->key = $this->blankToNull($dto->key);

        return $this->operationTypeRepository->create($dto);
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
