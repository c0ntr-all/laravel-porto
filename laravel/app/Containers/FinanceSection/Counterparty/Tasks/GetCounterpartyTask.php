<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\Tasks;

use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Ship\Parents\Tasks\Task as ParentTask;

class GetCounterpartyTask extends ParentTask
{
    public function run(Counterparty $counterparty): Counterparty
    {
        return $counterparty;
    }
}
