<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Tasks;

use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Ship\Parents\Tasks\Task as ParentTask;

class GetOperationTypeTask extends ParentTask
{
    public function run(OperationType $operationType): OperationType
    {
        return $operationType;
    }
}
