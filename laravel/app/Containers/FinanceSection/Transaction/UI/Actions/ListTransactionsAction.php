<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\Actions;

use App\Containers\FinanceSection\Transaction\Data\DTO\ListTransactionsDto;
use App\Containers\FinanceSection\Transaction\Tasks\ListTransactionsTask;
use App\Containers\FinanceSection\Transaction\UI\API\Requests\ListRequest;
use App\Containers\FinanceSection\Transaction\UI\API\Transformers\TransactionTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\CursorPaginator;
use League\Fractal\Pagination\Cursor;

class ListTransactionsAction extends BaseAction
{
    public function __construct(
        private readonly ListTransactionsTask $listTransactionsTask,
    ) {}

    public function handle(ListTransactionsDto $dto): CursorPaginator
    {
        return $this->listTransactionsTask->run($dto);
    }

    public function asController(ListRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $dto = ListTransactionsDto::from([
            'user_id' => (int) auth()->id(),
            'per_page' => (int) ($validated['per_page'] ?? 20),
        ]);

        $transactions = $this->handle($dto);

        return fractal($transactions, new TransactionTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_TRANSACTION->value)
            ->withCursor($this->cursorFromPaginator($transactions))
            ->addMeta($this->cursorMeta($transactions))
            ->respond(200, [], JSON_PRETTY_PRINT);
    }

    private function cursorFromPaginator(CursorPaginator $paginator): Cursor
    {
        return new Cursor(
            $paginator->cursor()?->encode(),
            $paginator->previousCursor()?->encode(),
            $paginator->nextCursor()?->encode(),
            $paginator->count(),
        );
    }

    /**
     * @return array{
     *     per_page: int,
     *     has_more: bool,
     *     next_cursor: string|null,
     *     prev_cursor: string|null,
     *     next_page_url: string|null,
     *     prev_page_url: string|null
     * }
     */
    private function cursorMeta(CursorPaginator $paginator): array
    {
        return [
            'per_page' => $paginator->perPage(),
            'has_more' => $paginator->hasMorePages(),
            'next_cursor' => $paginator->nextCursor()?->encode(),
            'prev_cursor' => $paginator->previousCursor()?->encode(),
            'next_page_url' => $paginator->nextPageUrl(),
            'prev_page_url' => $paginator->previousPageUrl(),
        ];
    }
}
