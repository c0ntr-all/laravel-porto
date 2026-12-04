<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\UI\Actions;

use App\Containers\FinanceSection\Correspondent\Data\DTO\ListCorrespondentsDto;
use App\Containers\FinanceSection\Correspondent\Tasks\ListCorrespondentsTask;
use App\Containers\FinanceSection\Correspondent\UI\API\Requests\ListRequest;
use App\Containers\FinanceSection\Correspondent\UI\API\Transformers\CorrespondentTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

class ListCorrespondentsAction extends BaseAction
{
    public function __construct(
        private readonly ListCorrespondentsTask $listCorrespondentsTask,
    ) {}

    public function handle(ListCorrespondentsDto $dto): Collection
    {
        return $this->listCorrespondentsTask->run($dto);
    }

    public function asController(ListRequest $request): JsonResponse
    {
        $correspondents = $this->handle(ListCorrespondentsDto::from([
            'user_id' => (int) auth()->id(),
        ]));

        return fractal($correspondents, new CorrespondentTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_CORRESPONDENT->value)
            ->addMeta(['count' => $correspondents->count()])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
