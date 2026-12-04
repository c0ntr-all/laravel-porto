<?php declare(strict_types=1);

use App\Containers\MusicSection\FixNote\UI\Actions\UpdateArtistFixNoteAction;
use Illuminate\Support\Facades\Route;

Route::patch('music/artists/{artist}/fix-note', UpdateArtistFixNoteAction::class)
    ->middleware(['auth:api']);
