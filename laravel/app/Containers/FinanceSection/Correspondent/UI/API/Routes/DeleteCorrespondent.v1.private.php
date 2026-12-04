<?php

declare(strict_types=1);

use App\Containers\FinanceSection\Correspondent\UI\Actions\DeleteCorrespondentAction;
use Illuminate\Support\Facades\Route;

Route::delete('finance/correspondents/{correspondent}', DeleteCorrespondentAction::class)
    ->middleware(['auth:api']);
