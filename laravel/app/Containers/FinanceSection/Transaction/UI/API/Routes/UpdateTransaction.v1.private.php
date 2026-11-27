<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Transaction\UI\Actions\UpdateTransactionAction;
use Illuminate\Support\Facades\Route;

Route::patch('finance/transactions/{transaction}', UpdateTransactionAction::class)
    ->middleware(['auth:api']);
