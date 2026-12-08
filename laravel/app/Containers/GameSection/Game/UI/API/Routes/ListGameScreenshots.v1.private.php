<?php

declare(strict_types=1);

use App\Containers\GameSection\Game\UI\Actions\ListGameScreenshotsAction;
use Illuminate\Support\Facades\Route;

Route::get('games/{game}/screenshots', ListGameScreenshotsAction::class)
    ->middleware(['auth:api'])
    ->whereNumber('game');
