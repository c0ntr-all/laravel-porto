<?php

declare(strict_types=1);

use App\Containers\FinanceSection\SpendingCategory\UI\Actions\AssignSpendingCategoryAction;
use Illuminate\Support\Facades\Route;

Route::put('finance/spending-assignments', AssignSpendingCategoryAction::class)
    ->middleware(['auth:api']);
