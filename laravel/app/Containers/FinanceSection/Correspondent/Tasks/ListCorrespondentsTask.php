<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Tasks;

use App\Containers\FinanceSection\Correspondent\Data\DTO\ListCorrespondentsDto;
use App\Containers\FinanceSection\Correspondent\Data\Repositories\CorrespondentRepository;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Collection;

class ListCorrespondentsTask extends ParentTask
{
    public function __construct(
        private readonly CorrespondentRepository $correspondentRepository,
    ) {}

    public function run(ListCorrespondentsDto $dto): Collection
    {
        return $this->correspondentRepository->list($dto->user_id);
    }
}
