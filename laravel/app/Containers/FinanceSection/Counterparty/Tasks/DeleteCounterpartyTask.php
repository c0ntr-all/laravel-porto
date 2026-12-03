<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\Tasks;

use App\Containers\FinanceSection\Counterparty\Data\Repositories\CounterpartyRepository;
use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Validation\ValidationException;

class DeleteCounterpartyTask extends ParentTask
{
    public function __construct(
        private readonly CounterpartyRepository $counterpartyRepository,
    ) {}

    public function run(Counterparty $counterparty): bool
    {
        if ($counterparty->transactions()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'counterparty' => 'Нельзя удалить контрагента, пока на него ссылаются операции.',
            ]);
        }

        return $this->counterpartyRepository->delete($counterparty);
    }
}
