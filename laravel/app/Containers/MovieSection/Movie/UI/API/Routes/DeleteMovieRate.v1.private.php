<?php declare(strict_types=1);

use App\Containers\MovieSection\Movie\UI\Actions\DeleteMovieRateAction;
use Illuminate\Support\Facades\Route;

Route::delete('movie/movies/{movie}/rate', DeleteMovieRateAction::class)
    ->middleware(['auth:api']);
