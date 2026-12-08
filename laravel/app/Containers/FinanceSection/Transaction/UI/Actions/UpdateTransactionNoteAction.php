<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\Actions;

use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Containers\FinanceSection\Transaction\Tasks\UpdateTransactionNoteTask;
use App\Containers\FinanceSection\Transaction\UI\API\Requests\UpdateNoteRequest;
use App\Containers\FinanceSection\Transaction\UI\API\Transformers\TransactionTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class UpdateTransactionNoteAction extends BaseAction
{
    public function __construct(
        private readonly UpdateTransactionNoteTask $updateTransactionNoteTask,
    ) {}

    public function handle(Transaction $transaction, ?string $note): Transaction
    {
        return $this->updateTransactionNoteTask->run($transaction, $note);
    }

    public function asController(Transaction $transaction, UpdateNoteRequest $request): JsonResponse
    {
        $note = $request->validated('note');
        $transaction = $this->handle($transaction, is_string($note) ? $note : null);

        return fractal($transaction, new TransactionTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_TRANSACTION->value)
            ->addMeta(['message' => 'Описание сохранено'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
