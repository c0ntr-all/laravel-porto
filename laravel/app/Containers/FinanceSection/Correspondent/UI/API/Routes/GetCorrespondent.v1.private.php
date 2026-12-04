<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Correspondent\UI\Actions\GetCorrespondentAction;
use Illuminate\Support\Facades\Route;

Route::get('finance/correspondents/{correspondent}', GetCorrespondentAction::class)
    ->middleware(['auth:api']);
