<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\UI\Actions;

use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Containers\FinanceSection\Counterparty\Tasks\GetCounterpartyTask;
use App\Containers\FinanceSection\Counterparty\UI\API\Requests\GetRequest;
use App\Containers\FinanceSection\Counterparty\UI\API\Transformers\CounterpartyTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class GetCounterpartyAction extends BaseAction
{
    public function __construct(
        private readonly GetCounterpartyTask $getCounterpartyTask,
    ) {}

    public function handle(Counterparty $counterparty): Counterparty
    {
        return $this->getCounterpartyTask->run($counterparty);
    }

    public function asController(Counterparty $counterparty, GetRequest $request): JsonResponse
    {
        $counterparty = $this->handle($counterparty);

        return fractal($counterparty, new CounterpartyTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_COUNTERPARTY->value)
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
