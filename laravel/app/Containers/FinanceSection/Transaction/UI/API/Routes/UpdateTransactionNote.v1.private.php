<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Transaction\UI\Actions\UpdateTransactionNoteAction;
use Illuminate\Support\Facades\Route;

Route::patch('finance/transactions/{transaction}/note', UpdateTransactionNoteAction::class)
    ->middleware(['auth:api']);
