<?php

declare(strict_types=1);

use App\Containers\FinanceSection\SpendingCategory\UI\Actions\UpdateSpendingCategoryAction;
use Illuminate\Support\Facades\Route;

Route::patch('finance/spending-categories/{spendingCategory}', UpdateSpendingCategoryAction::class)
    ->middleware(['auth:api']);
