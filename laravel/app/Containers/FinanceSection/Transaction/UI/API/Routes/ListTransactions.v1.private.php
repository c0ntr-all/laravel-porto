<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Transaction\UI\Actions\ListTransactionsAction;
use Illuminate\Support\Facades\Route;

Route::get('finance/transactions', ListTransactionsAction::class)
    ->middleware(['auth:api']);
