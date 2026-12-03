<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Counterparty\UI\Actions\GetCounterpartyAction;
use Illuminate\Support\Facades\Route;

Route::get('finance/counterparties/{counterparty}', GetCounterpartyAction::class)
    ->middleware(['auth:api']);
