<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\Actions;

use App\Containers\FinanceSection\Transaction\Data\DTO\CreateTransactionDto;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Containers\FinanceSection\Transaction\Tasks\CreateTransactionTask;
use App\Containers\FinanceSection\Transaction\UI\API\Requests\CreateRequest;
use App\Containers\FinanceSection\Transaction\UI\API\Transformers\TransactionTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;

class CreateTransactionAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_TRANSACTION;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::CREATED;

    public function __construct(
        private readonly CreateTransactionTask $createTransactionTask,
    ) {
        parent::__construct();
    }

    public function handle(CreateTransactionDto $dto): Transaction
    {
        $transaction = $this->createTransactionTask->run($dto);

        $this->recordUseCase($transaction);

        return $transaction;
    }

    public function asController(CreateRequest $request): JsonResponse
    {
        $dto = CreateTransactionDto::from($request->validated());
        $dto->user_id = (int) auth()->id();

        $transaction = $this->handle($dto);

        return fractal($transaction, new TransactionTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_TRANSACTION->value)
            ->addMeta(['message' => 'Transaction successfully created!'])
            ->respond(201, [], JSON_PRETTY_PRINT);
    }
}
