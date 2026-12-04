<?php declare(strict_types=1);

use App\Containers\MusicSection\FixNote\UI\Actions\UpdateAlbumFixNoteAction;
use Illuminate\Support\Facades\Route;

Route::patch('music/albums/{album}/fix-note', UpdateAlbumFixNoteAction::class)
    ->middleware(['auth:api']);
