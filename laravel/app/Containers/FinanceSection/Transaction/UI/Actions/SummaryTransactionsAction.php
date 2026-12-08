<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\Actions;

use App\Containers\FinanceSection\Transaction\Data\Repositories\TransactionRepository;
use App\Containers\FinanceSection\Transaction\UI\API\Requests\ListRequest;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class SummaryTransactionsAction extends BaseAction
{
    public function __construct(
        private readonly TransactionRepository $transactionRepository,
    ) {}

    /**
     * @return array{
     *     income: array{amount: string, count: int},
     *     expense: array{amount: string, count: int},
     *     transfer: array{amount: string, count: int}
     * }
     */
    public function handle(int $userId): array
    {
        return $this->transactionRepository->summary($userId);
    }

    public function asController(ListRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->handle((int) auth()->id()),
        ]);
    }
}
