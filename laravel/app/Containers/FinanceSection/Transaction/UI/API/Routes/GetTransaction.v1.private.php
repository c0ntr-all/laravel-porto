<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Transaction\UI\Actions\GetTransactionAction;
use Illuminate\Support\Facades\Route;

Route::get('finance/transactions/{transaction}', GetTransactionAction::class)
    ->middleware(['auth:api']);
