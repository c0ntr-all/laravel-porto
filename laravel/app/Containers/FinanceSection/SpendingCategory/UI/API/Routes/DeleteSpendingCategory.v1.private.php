<?php

declare(strict_types=1);

use App\Containers\FinanceSection\SpendingCategory\UI\Actions\DeleteSpendingCategoryAction;
use Illuminate\Support\Facades\Route;

Route::delete('finance/spending-categories/{spendingCategory}', DeleteSpendingCategoryAction::class)
    ->middleware(['auth:api']);
