<?php

declare(strict_types=1);

use App\Containers\GameSection\Game\UI\Actions\CreateGameScreenshotAlbumAction;
use Illuminate\Support\Facades\Route;

Route::post('games/{game}/screenshots/album', CreateGameScreenshotAlbumAction::class)
    ->middleware(['auth:api'])
    ->whereNumber('game');
