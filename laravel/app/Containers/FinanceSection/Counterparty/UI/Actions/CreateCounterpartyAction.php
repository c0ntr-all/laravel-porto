<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\UI\Actions;

use App\Containers\FinanceSection\Counterparty\Data\DTO\CreateCounterpartyDto;
use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Containers\FinanceSection\Counterparty\Tasks\CreateCounterpartyTask;
use App\Containers\FinanceSection\Counterparty\UI\API\Requests\CreateRequest;
use App\Containers\FinanceSection\Counterparty\UI\API\Transformers\CounterpartyTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;

class CreateCounterpartyAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_COUNTERPARTY;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::CREATED;

    public function __construct(
        private readonly CreateCounterpartyTask $createCounterpartyTask,
    ) {
        parent::__construct();
    }

    public function handle(CreateCounterpartyDto $dto): Counterparty
    {
        $counterparty = $this->createCounterpartyTask->run($dto);

        $this->recordUseCase($counterparty);

        return $counterparty;
    }

    public function asController(CreateRequest $request): JsonResponse
    {
        $dto = CreateCounterpartyDto::from($request->validated());
        $dto->user_id = (int) auth()->id();

        $counterparty = $this->handle($dto);

        return fractal($counterparty, new CounterpartyTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_COUNTERPARTY->value)
            ->addMeta(['message' => 'Counterparty successfully created!'])
            ->respond(201, [], JSON_PRETTY_PRINT);
    }
}
