<?php

declare(strict_types=1);

use App\Containers\FinanceSection\SpendingCategory\UI\Actions\CreateSpendingCategoryAction;
use Illuminate\Support\Facades\Route;

Route::post('finance/spending-categories', CreateSpendingCategoryAction::class)
    ->middleware(['auth:api']);
