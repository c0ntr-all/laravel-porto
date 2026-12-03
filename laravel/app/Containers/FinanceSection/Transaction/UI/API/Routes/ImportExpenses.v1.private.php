<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Transaction\UI\Actions\ImportExpensesAction;
use Illuminate\Support\Facades\Route;

Route::post('finance/transactions/import', ImportExpensesAction::class)
    ->middleware(['auth:api']);
