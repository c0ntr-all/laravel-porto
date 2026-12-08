<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\Actions;

use App\Containers\FinanceSection\Transaction\Data\DTO\ImportExpensesDto;
use App\Containers\FinanceSection\Transaction\Data\DTO\ImportExpensesResult;
use App\Containers\FinanceSection\Transaction\Tasks\ImportExpensesTask;
use App\Containers\FinanceSection\Transaction\UI\API\Requests\ImportExpensesRequest;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ImportExpensesAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_TRANSACTION;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::CREATED;

    public function __construct(
        private readonly ImportExpensesTask $importExpensesTask,
    ) {
        parent::__construct();
    }

    public function handle(ImportExpensesDto $dto): ImportExpensesResult
    {
        $result = $this->importExpensesTask->run($dto);

        foreach ($result->transactions as $transaction) {
            $this->recordUseCase($transaction);
        }

        return $result;
    }

    public function asController(ImportExpensesRequest $request): JsonResponse
    {
        $contents = $request->file('file')?->get();

        if (! is_string($contents)) {
            throw ValidationException::withMessages([
                'file' => 'Не удалось прочитать файл.',
            ]);
        }

        $result = $this->handle(ImportExpensesDto::from([
            'user_id' => (int) auth()->id(),
            'contents' => $contents,
        ]));

        return response()->json([
            'data' => [
                'created' => count($result->transactions),
                'correspondents_created' => $result->correspondentsCreated,
                'operation_types_created' => $result->operationTypesCreated,
                'skipped' => $result->skipped,
            ],
            'meta' => [
                'message' => 'Expenses imported successfully!',
            ],
        ], 201);
    }
}
