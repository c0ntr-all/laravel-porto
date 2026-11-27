<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Transaction\UI\Actions\DeleteTransactionAction;
use Illuminate\Support\Facades\Route;

Route::delete('finance/transactions/{transaction}', DeleteTransactionAction::class)
    ->middleware(['auth:api']);
