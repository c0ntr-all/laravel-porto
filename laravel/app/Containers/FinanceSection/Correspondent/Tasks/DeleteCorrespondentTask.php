<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Tasks;

use App\Containers\FinanceSection\Correspondent\Data\Repositories\CorrespondentRepository;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Validation\ValidationException;

class DeleteCorrespondentTask extends ParentTask
{
    public function __construct(
        private readonly CorrespondentRepository $correspondentRepository,
    ) {}

    public function run(Correspondent $correspondent): bool
    {
        if ($correspondent->transactions()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'correspondent' => 'Нельзя удалить корреспондента, пока на него ссылаются операции.',
            ]);
        }

        return $this->correspondentRepository->delete($correspondent);
    }
}
