<?php

declare(strict_types=1);

use App\Containers\FinanceSection\OperationType\UI\Actions\ListOperationTypesAction;
use Illuminate\Support\Facades\Route;

Route::get('finance/operation-types', ListOperationTypesAction::class)
    ->middleware(['auth:api']);
