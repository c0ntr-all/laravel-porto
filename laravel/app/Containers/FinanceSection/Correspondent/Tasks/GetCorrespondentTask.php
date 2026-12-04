<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Tasks;

use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Ship\Parents\Tasks\Task as ParentTask;

class GetCorrespondentTask extends ParentTask
{
    public function run(Correspondent $correspondent): Correspondent
    {
        return $correspondent;
    }
}
