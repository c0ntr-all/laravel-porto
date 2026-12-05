<?php

declare(strict_types=1);

use App\Containers\GameSection\OwnedGame\UI\Actions\CreateOwnedGameAction;
use Illuminate\Support\Facades\Route;

Route::post('owned-games', CreateOwnedGameAction::class)
    ->middleware(['auth:api']);
