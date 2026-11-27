<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\Actions;

use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Containers\FinanceSection\Transaction\Tasks\DeleteTransactionTask;
use App\Containers\FinanceSection\Transaction\UI\API\Requests\DeleteRequest;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DeleteTransactionAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_TRANSACTION;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::DELETED;

    public function __construct(
        private readonly DeleteTransactionTask $deleteTransactionTask,
    ) {
        parent::__construct();
    }

    public function handle(Transaction $transaction): bool
    {
        return DB::transaction(function () use ($transaction): bool {
            $this->recordUseCase($transaction);

            return $this->deleteTransactionTask->run($transaction);
        });
    }

    public function asController(Transaction $transaction, DeleteRequest $request): JsonResponse
    {
        $this->handle($transaction);

        return response()->json([
            'meta' => [
                'message' => 'Transaction successfully deleted!',
            ],
        ]);
    }
}
