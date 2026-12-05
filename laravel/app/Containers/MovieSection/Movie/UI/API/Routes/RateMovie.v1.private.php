<?php declare(strict_types=1);

use App\Containers\MovieSection\Movie\UI\Actions\RateMovieAction;
use Illuminate\Support\Facades\Route;

Route::post('movie/movies/{movie}/rate', RateMovieAction::class)
    ->middleware(['auth:api']);
