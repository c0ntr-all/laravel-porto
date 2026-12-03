<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\UI\Actions;

use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Containers\FinanceSection\Counterparty\Tasks\DeleteCounterpartyTask;
use App\Containers\FinanceSection\Counterparty\UI\API\Requests\DeleteRequest;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DeleteCounterpartyAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_COUNTERPARTY;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::DELETED;

    public function __construct(
        private readonly DeleteCounterpartyTask $deleteCounterpartyTask,
    ) {
        parent::__construct();
    }

    public function handle(Counterparty $counterparty): bool
    {
        return DB::transaction(function () use ($counterparty): bool {
            $this->recordUseCase($counterparty);

            return $this->deleteCounterpartyTask->run($counterparty);
        });
    }

    public function asController(Counterparty $counterparty, DeleteRequest $request): JsonResponse
    {
        $this->handle($counterparty);

        return response()->json([
            'meta' => [
                'message' => 'Counterparty successfully deleted!',
            ],
        ]);
    }
}
