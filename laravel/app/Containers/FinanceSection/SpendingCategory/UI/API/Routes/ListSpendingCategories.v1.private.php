<?php

declare(strict_types=1);

use App\Containers\FinanceSection\SpendingCategory\UI\Actions\ListSpendingCategoriesAction;
use Illuminate\Support\Facades\Route;

Route::get('finance/spending-categories', ListSpendingCategoriesAction::class)
    ->middleware(['auth:api']);
