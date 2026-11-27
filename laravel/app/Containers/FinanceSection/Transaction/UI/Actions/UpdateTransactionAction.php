<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\Actions;

use App\Containers\FinanceSection\Transaction\Data\DTO\UpdateTransactionDto;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Containers\FinanceSection\Transaction\Tasks\UpdateTransactionTask;
use App\Containers\FinanceSection\Transaction\UI\API\Requests\UpdateRequest;
use App\Containers\FinanceSection\Transaction\UI\API\Transformers\TransactionTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;

class UpdateTransactionAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_TRANSACTION;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::UPDATED;

    public function __construct(
        private readonly UpdateTransactionTask $updateTransactionTask,
    ) {
        parent::__construct();
    }

    public function handle(Transaction $transaction, UpdateTransactionDto $dto): Transaction
    {
        $transaction = $this->updateTransactionTask->run($transaction, $dto);

        $this->recordUseCase($transaction);

        return $transaction;
    }

    public function asController(Transaction $transaction, UpdateRequest $request): JsonResponse
    {
        $dto = UpdateTransactionDto::from($request->validated());
        $transaction = $this->handle($transaction, $dto);

        return fractal($transaction, new TransactionTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_TRANSACTION->value)
            ->addMeta(['message' => 'Transaction successfully updated!'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
