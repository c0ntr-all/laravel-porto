<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Tasks;

use App\Containers\FinanceSection\Correspondent\Data\DTO\CreateCorrespondentDto;
use App\Containers\FinanceSection\Correspondent\Data\Repositories\CorrespondentRepository;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Ship\Parents\Tasks\Task as ParentTask;

class CreateCorrespondentTask extends ParentTask
{
    public function __construct(
        private readonly CorrespondentRepository $correspondentRepository,
    ) {}

    public function run(CreateCorrespondentDto $dto): Correspondent
    {
        $dto->name = trim($dto->name);
        $dto->key = $this->blankToNull($dto->key);

        return $this->correspondentRepository->create($dto);
    }

    private function blankToNull(?string $key): ?string
    {
        if ($key === null) {
            return null;
        }

        $key = trim($key);

        return $key === '' ? null : $key;
    }
}
