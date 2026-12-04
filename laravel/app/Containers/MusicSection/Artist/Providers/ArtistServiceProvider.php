<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Artist\Providers;

use App\Containers\MusicSection\Artist\Contracts\SimilarArtistsAlgorithm;
use App\Containers\MusicSection\Artist\Tasks\FindArtistsWithSameTagSetTask;
use Illuminate\Support\ServiceProvider;

class ArtistServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SimilarArtistsAlgorithm::class, FindArtistsWithSameTagSetTask::class);
    }
}
