<?php

declare(strict_types=1);

use App\Containers\GameSection\Game\UI\Actions\GetGameScreenshotFileAction;
use Illuminate\Support\Facades\Route;

Route::get('games/{game}/screenshots/{filename}', GetGameScreenshotFileAction::class)
    ->middleware(['auth:api'])
    ->whereNumber('game')
    ->where('filename', '[A-Za-z0-9._-]+');
