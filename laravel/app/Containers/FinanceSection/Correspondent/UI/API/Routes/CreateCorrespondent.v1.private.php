<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Correspondent\UI\Actions\CreateCorrespondentAction;
use Illuminate\Support\Facades\Route;

Route::post('finance/correspondents', CreateCorrespondentAction::class)
    ->middleware(['auth:api']);
