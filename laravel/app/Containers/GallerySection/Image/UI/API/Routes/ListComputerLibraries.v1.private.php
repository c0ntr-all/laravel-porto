<?php

declare(strict_types=1);

use App\Containers\GallerySection\Image\UI\Actions\ListComputerLibrariesAction;
use Illuminate\Support\Facades\Route;

Route::get('gallery/library/sources', ListComputerLibrariesAction::class)
    ->middleware(['auth:api']);
