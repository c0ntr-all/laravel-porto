<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Counterparty\UI\Actions\CreateCounterpartyAction;
use Illuminate\Support\Facades\Route;

Route::post('finance/counterparties', CreateCounterpartyAction::class)
    ->middleware(['auth:api']);
