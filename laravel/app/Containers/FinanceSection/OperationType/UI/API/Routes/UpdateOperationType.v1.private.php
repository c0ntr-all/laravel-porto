<?php

declare(strict_types=1);

use App\Containers\FinanceSection\OperationType\UI\Actions\UpdateOperationTypeAction;
use Illuminate\Support\Facades\Route;

Route::patch('finance/operation-types/{operationType}', UpdateOperationTypeAction::class)
    ->middleware(['auth:api']);
