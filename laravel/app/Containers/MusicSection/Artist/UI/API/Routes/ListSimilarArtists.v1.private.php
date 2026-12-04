<?php declare(strict_types=1);

use App\Containers\MusicSection\Artist\UI\Actions\ListSimilarArtistsAction;
use Illuminate\Support\Facades\Route;

Route::get('music/artists/{artist}/similar', ListSimilarArtistsAction::class)
    ->middleware(['auth:api']);
