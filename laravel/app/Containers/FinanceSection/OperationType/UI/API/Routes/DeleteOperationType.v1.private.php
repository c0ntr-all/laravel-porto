<?php

declare(strict_types=1);

use App\Containers\FinanceSection\OperationType\UI\Actions\DeleteOperationTypeAction;
use Illuminate\Support\Facades\Route;

Route::delete('finance/operation-types/{operationType}', DeleteOperationTypeAction::class)
    ->middleware(['auth:api']);
