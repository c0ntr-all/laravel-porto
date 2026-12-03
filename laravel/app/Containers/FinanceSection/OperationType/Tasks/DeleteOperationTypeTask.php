<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Tasks;

use App\Containers\FinanceSection\OperationType\Data\Repositories\OperationTypeRepository;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Validation\ValidationException;

class DeleteOperationTypeTask extends ParentTask
{
    public function __construct(
        private readonly OperationTypeRepository $operationTypeRepository,
    ) {}

    public function run(OperationType $operationType): bool
    {
        if ($operationType->transactions()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'operation_type' => 'Нельзя удалить тип операции, пока на него ссылаются операции.',
            ]);
        }

        return $this->operationTypeRepository->delete($operationType);
    }
}
