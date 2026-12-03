<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\UI\Actions;

use App\Containers\FinanceSection\Counterparty\Data\DTO\UpdateCounterpartyDto;
use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Containers\FinanceSection\Counterparty\Tasks\UpdateCounterpartyTask;
use App\Containers\FinanceSection\Counterparty\UI\API\Requests\UpdateRequest;
use App\Containers\FinanceSection\Counterparty\UI\API\Transformers\CounterpartyTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;

class UpdateCounterpartyAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_COUNTERPARTY;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::UPDATED;

    public function __construct(
        private readonly UpdateCounterpartyTask $updateCounterpartyTask,
    ) {
        parent::__construct();
    }

    public function handle(Counterparty $counterparty, UpdateCounterpartyDto $dto): Counterparty
    {
        $counterparty = $this->updateCounterpartyTask->run($counterparty, $dto);

        $this->recordUseCase($counterparty);

        return $counterparty;
    }

    public function asController(Counterparty $counterparty, UpdateRequest $request): JsonResponse
    {
        $counterparty = $this->handle($counterparty, UpdateCounterpartyDto::from($request->validated()));

        return fractal($counterparty, new CounterpartyTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_COUNTERPARTY->value)
            ->addMeta(['message' => 'Counterparty successfully updated!'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
