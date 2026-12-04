<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\UI\Actions;

use App\Containers\FinanceSection\Correspondent\Data\DTO\UpdateCorrespondentDto;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\Correspondent\Tasks\UpdateCorrespondentTask;
use App\Containers\FinanceSection\Correspondent\UI\API\Requests\UpdateRequest;
use App\Containers\FinanceSection\Correspondent\UI\API\Transformers\CorrespondentTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;

class UpdateCorrespondentAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_CORRESPONDENT;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::UPDATED;

    public function __construct(
        private readonly UpdateCorrespondentTask $updateCorrespondentTask,
    ) {
        parent::__construct();
    }

    public function handle(Correspondent $correspondent, UpdateCorrespondentDto $dto): Correspondent
    {
        $correspondent = $this->updateCorrespondentTask->run($correspondent, $dto);

        $this->recordUseCase($correspondent);

        return $correspondent;
    }

    public function asController(Correspondent $correspondent, UpdateRequest $request): JsonResponse
    {
        $correspondent = $this->handle($correspondent, UpdateCorrespondentDto::from($request->validated()));

        return fractal($correspondent, new CorrespondentTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_CORRESPONDENT->value)
            ->addMeta(['message' => 'Correspondent successfully updated!'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
