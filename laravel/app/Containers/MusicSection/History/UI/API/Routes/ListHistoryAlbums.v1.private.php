<?php declare(strict_types=1);

use App\Containers\MusicSection\History\UI\Actions\ListHistoryAlbumsAction;
use Illuminate\Support\Facades\Route;

Route::get('music/history/albums', ListHistoryAlbumsAction::class)
     ->middleware(['auth:api']);
