<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\UI\Actions;

use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\Correspondent\Tasks\DeleteCorrespondentTask;
use App\Containers\FinanceSection\Correspondent\UI\API\Requests\DeleteRequest;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DeleteCorrespondentAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_CORRESPONDENT;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::DELETED;

    public function __construct(
        private readonly DeleteCorrespondentTask $deleteCorrespondentTask,
    ) {
        parent::__construct();
    }

    public function handle(Correspondent $correspondent): bool
    {
        return DB::transaction(function () use ($correspondent): bool {
            $this->recordUseCase($correspondent);

            return $this->deleteCorrespondentTask->run($correspondent);
        });
    }

    public function asController(Correspondent $correspondent, DeleteRequest $request): JsonResponse
    {
        $this->handle($correspondent);

        return response()->json([
            'meta' => [
                'message' => 'Correspondent successfully deleted!',
            ],
        ]);
    }
}
