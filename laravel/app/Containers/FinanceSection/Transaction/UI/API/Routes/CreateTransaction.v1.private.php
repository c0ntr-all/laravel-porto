<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Transaction\UI\Actions\CreateTransactionAction;
use Illuminate\Support\Facades\Route;

Route::post('finance/transactions', CreateTransactionAction::class)
    ->middleware(['auth:api']);
