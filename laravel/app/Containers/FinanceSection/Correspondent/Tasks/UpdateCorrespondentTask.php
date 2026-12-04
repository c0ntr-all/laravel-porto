<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Tasks;

use App\Containers\FinanceSection\Correspondent\Data\DTO\UpdateCorrespondentDto;
use App\Containers\FinanceSection\Correspondent\Data\Repositories\CorrespondentRepository;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Spatie\LaravelData\Optional;

class UpdateCorrespondentTask extends ParentTask
{
    public function __construct(
        private readonly CorrespondentRepository $correspondentRepository,
    ) {}

    public function run(Correspondent $correspondent, UpdateCorrespondentDto $dto): Correspondent
    {
        if (! ($dto->name instanceof Optional)) {
            $dto->name = trim($dto->name);
        }

        if (! ($dto->key instanceof Optional)) {
            $dto->key = trim($dto->key);
        }

        return $this->correspondentRepository->update($correspondent, $dto);
    }
}
