<?php

declare(strict_types=1);

use App\Containers\FinanceSection\OperationType\UI\Actions\CreateOperationTypeAction;
use Illuminate\Support\Facades\Route;

Route::post('finance/operation-types', CreateOperationTypeAction::class)
    ->middleware(['auth:api']);
