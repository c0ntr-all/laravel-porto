<?php declare(strict_types=1);

use App\Containers\GallerySection\Album\UI\Actions\ListAlbumMediaAction;
use Illuminate\Support\Facades\Route;

Route::get('gallery/albums/{album}/media', ListAlbumMediaAction::class)
    ->middleware(['auth:api']);
