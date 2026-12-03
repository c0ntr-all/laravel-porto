<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Counterparty\UI\Actions\DeleteCounterpartyAction;
use Illuminate\Support\Facades\Route;

Route::delete('finance/counterparties/{counterparty}', DeleteCounterpartyAction::class)
    ->middleware(['auth:api']);
