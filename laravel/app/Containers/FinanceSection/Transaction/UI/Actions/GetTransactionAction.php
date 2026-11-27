<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\Actions;

use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Containers\FinanceSection\Transaction\Tasks\GetTransactionTask;
use App\Containers\FinanceSection\Transaction\UI\API\Requests\GetRequest;
use App\Containers\FinanceSection\Transaction\UI\API\Transformers\TransactionTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class GetTransactionAction extends BaseAction
{
    public function __construct(
        private readonly GetTransactionTask $getTransactionTask,
    ) {}

    public function handle(Transaction $transaction): Transaction
    {
        return $this->getTransactionTask->run($transaction);
    }

    public function asController(Transaction $transaction, GetRequest $request): JsonResponse
    {
        $transaction = $this->handle($transaction);

        return fractal($transaction, new TransactionTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_TRANSACTION->value)
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
