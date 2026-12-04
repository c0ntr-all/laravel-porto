<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\UI\Actions;

use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\Correspondent\Tasks\GetCorrespondentTask;
use App\Containers\FinanceSection\Correspondent\UI\API\Requests\GetRequest;
use App\Containers\FinanceSection\Correspondent\UI\API\Transformers\CorrespondentTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class GetCorrespondentAction extends BaseAction
{
    public function __construct(
        private readonly GetCorrespondentTask $getCorrespondentTask,
    ) {}

    public function handle(Correspondent $correspondent): Correspondent
    {
        return $this->getCorrespondentTask->run($correspondent);
    }

    public function asController(Correspondent $correspondent, GetRequest $request): JsonResponse
    {
        $correspondent = $this->handle($correspondent);

        return fractal($correspondent, new CorrespondentTransformer)
            ->withResourceName(ContainerAliasEnum::FINANCE_CORRESPONDENT->value)
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
