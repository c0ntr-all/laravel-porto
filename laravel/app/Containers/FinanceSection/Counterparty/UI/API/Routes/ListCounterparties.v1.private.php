<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Counterparty\UI\Actions\ListCounterpartiesAction;
use Illuminate\Support\Facades\Route;

Route::get('finance/counterparties', ListCounterpartiesAction::class)
    ->middleware(['auth:api']);
