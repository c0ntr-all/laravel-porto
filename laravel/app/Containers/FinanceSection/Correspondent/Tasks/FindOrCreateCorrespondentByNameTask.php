<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Tasks;

use App\Containers\FinanceSection\Correspondent\Data\Repositories\CorrespondentRepository;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Ship\Parents\Tasks\Task as ParentTask;

class FindOrCreateCorrespondentByNameTask extends ParentTask
{
    public function __construct(
        private readonly CorrespondentRepository $correspondentRepository,
    ) {}

    public function run(int $userId, string $name): Correspondent
    {
        return $this->correspondentRepository->firstOrCreateByName($userId, $name);
    }
}
