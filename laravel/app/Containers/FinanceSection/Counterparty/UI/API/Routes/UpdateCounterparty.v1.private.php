<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Counterparty\UI\Actions\UpdateCounterpartyAction;
use Illuminate\Support\Facades\Route;

Route::patch('finance/counterparties/{counterparty}', UpdateCounterpartyAction::class)
    ->middleware(['auth:api']);
