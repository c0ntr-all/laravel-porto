<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\UI\Actions;

use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\OperationType\Tasks\DeleteOperationTypeTask;
use App\Containers\FinanceSection\OperationType\UI\API\Requests\DeleteRequest;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DeleteOperationTypeAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_OPERATION_TYPE;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::DELETED;

    public function __construct(
        private readonly DeleteOperationTypeTask $deleteOperationTypeTask,
    ) {
        parent::__construct();
    }

    public function handle(OperationType $operationType): bool
    {
        return DB::transaction(function () use ($operationType): bool {
            $this->recordUseCase($operationType);

            return $this->deleteOperationTypeTask->run($operationType);
        });
    }

    public function asController(OperationType $operationType, DeleteRequest $request): JsonResponse
    {
        $this->handle($operationType);

        return response()->json([
            'meta' => [
                'message' => 'Operation type successfully deleted!',
            ],
        ]);
    }
}
