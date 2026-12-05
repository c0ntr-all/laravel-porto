<?php declare(strict_types=1);

use App\Containers\MovieSection\Folder\UI\Actions\ImportFolderMoviesAction;
use Illuminate\Support\Facades\Route;

Route::post('movie/folders/{folder}/movies/import', ImportFolderMoviesAction::class)
    ->middleware(['auth:api']);
