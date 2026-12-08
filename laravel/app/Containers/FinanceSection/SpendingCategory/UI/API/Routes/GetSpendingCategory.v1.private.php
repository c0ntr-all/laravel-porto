<?php

declare(strict_types=1);

use App\Containers\FinanceSection\SpendingCategory\UI\Actions\GetSpendingCategoryAction;
use Illuminate\Support\Facades\Route;

Route::get('finance/spending-categories/{spendingCategory}', GetSpendingCategoryAction::class)
    ->middleware(['auth:api']);
