<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Transaction\UI\Actions\ImportSberOperationsAction;
use Illuminate\Support\Facades\Route;

Route::post('finance/transactions/import-jsonl', ImportSberOperationsAction::class)
    ->middleware(['auth:api']);
