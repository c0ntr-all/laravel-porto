<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\UI\Actions;

use App\Containers\FinanceSection\Correspondent\Data\DTO\CreateCorrespondentDto;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\Correspondent\Tasks\CreateCorrespondentTask;
use App\Containers\FinanceSection\Correspondent\UI\API\Requests\CreateRequest;
use App\Containers\FinanceSection\Correspondent\UI\API\Transformers\CorrespondentTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;

class CreateCorrespondentAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::FINANCE_CORRESPONDENT;

    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::CREATED;

    public function __construct(
        private readonly CreateCorrespondentTask $createCorrespondentTask,
    ) {
        parent::__construct();
    }

    public function handle(CreateCorrespondentDto $dto): Correspondent
    {
        $correspondent = $this->createCorrespondentTask->run($dto);

        $this->recordUseCase($correspondent);

        return $correspondent;
    }

    public function asController(CreateRequest $request): JsonResponse
    {
        $dto = CreateCorrespondentDto::from($request->validated());
        $dto->user_id = (int) auth()->id();

        $correspondent = $this->handle($dto);

        return fractal($correspondent, new CorrespondentTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_CORRESPONDENT->value)
            ->addMeta(['message' => 'Correspondent successfully created!'])
            ->respond(201, [], JSON_PRETTY_PRINT);
    }
}
