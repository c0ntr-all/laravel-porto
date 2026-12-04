<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Artist\Tasks;

use App\Containers\MusicSection\Artist\Contracts\SimilarArtistsAlgorithm;
use App\Containers\MusicSection\Artist\Models\Artist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FindArtistsWithSameTagSetTask implements SimilarArtistsAlgorithm
{
    private const LIMIT = 100;

    public function find(Artist $artist): Collection
    {
        $tagIds = $artist->tags()
            ->pluck('music_tags.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        if ($tagIds->isEmpty()) {
            return new Collection();
        }

        $count = $tagIds->count();

        return Artist::query()
            ->whereKeyNot($artist->getKey())
            ->has('tags', '=', $count)
            ->whereHas('tags', function (Builder $tags) use ($tagIds): void {
                $tags->whereIn('music_tags.id', $tagIds->all());
            }, '=', $count)
            ->with('tags')
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get();
    }
}
