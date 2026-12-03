<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\UI\Actions;

use App\Containers\FinanceSection\OperationType\Data\DTO\UpdateOperationTypeDto;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\OperationType\Tasks\UpdateOperationTypeTask;
use App\Containers\FinanceSection\OperationType\UI\API\Requests\UpdateRequest;
use App\Containers\FinanceSection\OperationType\UI\API\Transformers\OperationTypeTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;

class UpdateOperationTypeAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_OPERATION_TYPE;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::UPDATED;

    public function __construct(
        private readonly UpdateOperationTypeTask $updateOperationTypeTask,
    ) {
        parent::__construct();
    }

    public function handle(OperationType $operationType, UpdateOperationTypeDto $dto): OperationType
    {
        $operationType = $this->updateOperationTypeTask->run($operationType, $dto);

        $this->recordUseCase($operationType);

        return $operationType;
    }

    public function asController(OperationType $operationType, UpdateRequest $request): JsonResponse
    {
        $operationType = $this->handle($operationType, UpdateOperationTypeDto::from($request->validated()));

        return fractal($operationType, new OperationTypeTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_OPERATION_TYPE->value)
            ->addMeta(['message' => 'Operation type successfully updated!'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
