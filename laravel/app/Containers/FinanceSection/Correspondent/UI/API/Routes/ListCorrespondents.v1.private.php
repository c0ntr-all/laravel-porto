<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Correspondent\UI\Actions\ListCorrespondentsAction;
use Illuminate\Support\Facades\Route;

Route::get('finance/correspondents', ListCorrespondentsAction::class)
    ->middleware(['auth:api']);
