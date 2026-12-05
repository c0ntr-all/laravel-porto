<?php declare(strict_types=1);

use App\Containers\MusicSection\History\UI\Actions\ListHistoryArtistsAction;
use Illuminate\Support\Facades\Route;

Route::get('music/history/artists', ListHistoryArtistsAction::class)
     ->middleware(['auth:api']);
