<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Artist\Contracts;

use App\Containers\MusicSection\Artist\Models\Artist;
use Illuminate\Support\Collection;

interface SimilarArtistsAlgorithm
{
    /**
     * Artists related to the source. The source itself is never included.
     *
     * @return Collection<int, Artist>
     */
    public function find(Artist $artist): Collection;
}
