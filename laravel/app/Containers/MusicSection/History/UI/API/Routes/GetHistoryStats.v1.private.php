<?php declare(strict_types=1);

use App\Containers\MusicSection\History\UI\Actions\GetHistoryStatsAction;
use Illuminate\Support\Facades\Route;

Route::get('music/history/stats', GetHistoryStatsAction::class)
     ->middleware(['auth:api']);
