<?php declare(strict_types=1);

use App\Containers\MusicSection\FixNote\UI\Actions\UpdateTrackFixNoteAction;
use Illuminate\Support\Facades\Route;

Route::patch('music/tracks/{track}/fix-note', UpdateTrackFixNoteAction::class)
    ->middleware(['auth:api']);
