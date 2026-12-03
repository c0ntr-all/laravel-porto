<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\UI\Actions;

use App\Containers\FinanceSection\Counterparty\Data\DTO\ListCounterpartiesDto;
use App\Containers\FinanceSection\Counterparty\Tasks\ListCounterpartiesTask;
use App\Containers\FinanceSection\Counterparty\UI\API\Requests\ListRequest;
use App\Containers\FinanceSection\Counterparty\UI\API\Transformers\CounterpartyTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

class ListCounterpartiesAction extends BaseAction
{
    public function __construct(
        private readonly ListCounterpartiesTask $listCounterpartiesTask,
    ) {}

    public function handle(ListCounterpartiesDto $dto): Collection
    {
        return $this->listCounterpartiesTask->run($dto);
    }

    public function asController(ListRequest $request): JsonResponse
    {
        $counterparties = $this->handle(ListCounterpartiesDto::from([
            'user_id' => (int) auth()->id(),
        ]));

        return fractal($counterparties, new CounterpartyTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_COUNTERPARTY->value)
            ->addMeta(['count' => $counterparties->count()])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
