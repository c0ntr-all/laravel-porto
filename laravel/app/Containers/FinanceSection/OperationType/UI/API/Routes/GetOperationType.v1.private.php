<?php

declare(strict_types=1);

use App\Containers\FinanceSection\OperationType\UI\Actions\GetOperationTypeAction;
use Illuminate\Support\Facades\Route;

Route::get('finance/operation-types/{operationType}', GetOperationTypeAction::class)
    ->middleware(['auth:api']);
