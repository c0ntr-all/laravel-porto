<?php

declare(strict_types=1);

use App\Containers\GameSection\SteamUser\UI\Actions\LinkSteamUserAction;
use Illuminate\Support\Facades\Route;

Route::post('steam-user', LinkSteamUserAction::class)
    ->middleware(['auth:api']);
