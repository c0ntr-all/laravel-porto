<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\UI\Actions;

use App\Containers\FinanceSection\Transaction\Data\DTO\ImportSberOperationsDto;
use App\Containers\FinanceSection\Transaction\Data\DTO\ImportSberOperationsResult;
use App\Containers\FinanceSection\Transaction\Tasks\ImportSberOperationsTask;
use App\Containers\FinanceSection\Transaction\UI\API\Requests\ImportSberOperationsRequest;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ImportSberOperationsAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_TRANSACTION;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::CREATED;

    public function __construct(
        private readonly ImportSberOperationsTask $importSberOperationsTask,
    ) {
        parent::__construct();
    }

    public function handle(ImportSberOperationsDto $dto): ImportSberOperationsResult
    {
        $result = $this->importSberOperationsTask->run($dto);

        foreach ($result->transactions as $transaction) {
            $this->recordUseCase($transaction);
        }

        return $result;
    }

    public function asController(ImportSberOperationsRequest $request): JsonResponse
    {
        $contents = $request->file('file')?->get();

        if (! is_string($contents)) {
            throw ValidationException::withMessages([
                'file' => 'Не удалось прочитать файл.',
            ]);
        }

        $result = $this->handle(ImportSberOperationsDto::from([
            'user_id' => (int) auth()->id(),
            'contents' => $contents,
        ]));

        return response()->json([
            'data' => [
                'created' => count($result->transactions),
                'correspondents_created' => $result->correspondentsCreated,
                'operation_types_created' => $result->operationTypesCreated,
                'bonuses_created' => $result->bonusesCreated,
                'skipped' => $result->skipped,
            ],
            'meta' => [
                'message' => 'Operations imported successfully!',
            ],
        ], 201);
    }
}
