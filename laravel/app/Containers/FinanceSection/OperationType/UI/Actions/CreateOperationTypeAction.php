<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\UI\Actions;

use App\Containers\FinanceSection\OperationType\Data\DTO\CreateOperationTypeDto;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\OperationType\Tasks\CreateOperationTypeTask;
use App\Containers\FinanceSection\OperationType\UI\API\Requests\CreateRequest;
use App\Containers\FinanceSection\OperationType\UI\API\Transformers\OperationTypeTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;

class CreateOperationTypeAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_OPERATION_TYPE;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::CREATED;

    public function __construct(
        private readonly CreateOperationTypeTask $createOperationTypeTask,
    ) {
        parent::__construct();
    }

    public function handle(CreateOperationTypeDto $dto): OperationType
    {
        $operationType = $this->createOperationTypeTask->run($dto);

        $this->recordUseCase($operationType);

        return $operationType;
    }

    public function asController(CreateRequest $request): JsonResponse
    {
        $dto = CreateOperationTypeDto::from($request->validated());
        $dto->user_id = (int) auth()->id();

        $operationType = $this->handle($dto);

        return fractal($operationType, new OperationTypeTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_OPERATION_TYPE->value)
            ->addMeta(['message' => 'Operation type successfully created!'])
            ->respond(201, [], JSON_PRETTY_PRINT);
    }
}
