<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\UI\Actions;

use App\Containers\FinanceSection\OperationType\Data\DTO\ListOperationTypesDto;
use App\Containers\FinanceSection\OperationType\Tasks\ListOperationTypesTask;
use App\Containers\FinanceSection\OperationType\UI\API\Requests\ListRequest;
use App\Containers\FinanceSection\OperationType\UI\API\Transformers\OperationTypeTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

class ListOperationTypesAction extends BaseAction
{
    public function __construct(
        private readonly ListOperationTypesTask $listOperationTypesTask,
    ) {}

    public function handle(ListOperationTypesDto $dto): Collection
    {
        return $this->listOperationTypesTask->run($dto);
    }

    public function asController(ListRequest $request): JsonResponse
    {
        $operationTypes = $this->handle(ListOperationTypesDto::from([
            'user_id' => (int) auth()->id(),
        ]));

        return fractal($operationTypes, new OperationTypeTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_OPERATION_TYPE->value)
            ->addMeta(['count' => $operationTypes->count()])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
