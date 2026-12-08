<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Transaction\UI\Actions\SummaryTransactionsAction;
use Illuminate\Support\Facades\Route;

Route::get('finance/transactions/summary', SummaryTransactionsAction::class)
    ->middleware(['auth:api']);
