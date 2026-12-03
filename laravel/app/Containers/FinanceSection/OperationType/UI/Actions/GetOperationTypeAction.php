<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\UI\Actions;

use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\OperationType\Tasks\GetOperationTypeTask;
use App\Containers\FinanceSection\OperationType\UI\API\Requests\GetRequest;
use App\Containers\FinanceSection\OperationType\UI\API\Transformers\OperationTypeTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class GetOperationTypeAction extends BaseAction
{
    public function __construct(
        private readonly GetOperationTypeTask $getOperationTypeTask,
    ) {}

    public function handle(OperationType $operationType): OperationType
    {
        return $this->getOperationTypeTask->run($operationType);
    }

    public function asController(OperationType $operationType, GetRequest $request): JsonResponse
    {
        $operationType = $this->handle($operationType);

        return fractal($operationType, new OperationTypeTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_OPERATION_TYPE->value)
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
