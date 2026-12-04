<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Correspondent\UI\Actions\UpdateCorrespondentAction;
use Illuminate\Support\Facades\Route;

Route::patch('finance/correspondents/{correspondent}', UpdateCorrespondentAction::class)
    ->middleware(['auth:api']);
