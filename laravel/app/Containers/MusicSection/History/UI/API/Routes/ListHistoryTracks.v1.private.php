<?php declare(strict_types=1);

use App\Containers\MusicSection\History\UI\Actions\ListHistoryTracksAction;
use Illuminate\Support\Facades\Route;

Route::get('music/history/tracks', ListHistoryTracksAction::class)
     ->middleware(['auth:api']);
