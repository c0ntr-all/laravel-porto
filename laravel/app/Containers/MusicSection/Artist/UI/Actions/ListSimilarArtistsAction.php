<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Artist\UI\Actions;

use App\Containers\MusicSection\Artist\Contracts\SimilarArtistsAlgorithm;
use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\Artist\UI\API\Requests\ListSimilarRequest;
use App\Containers\MusicSection\Artist\UI\API\Transformers\ArtistTransformer;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class ListSimilarArtistsAction extends BaseAction
{
    public function __construct(
        private readonly SimilarArtistsAlgorithm $algorithm
    ) {
    }

    /**
     * @return Collection<int, Artist>
     */
    public function handle(Artist $artist): Collection
    {
        return $this->algorithm->find($artist);
    }

    public function asController(Artist $artist, ListSimilarRequest $request): JsonResponse
    {
        unset($request);

        return fractal($this->handle($artist), new ArtistTransformer())
            ->withResourceName('artists')
            ->parseIncludes(['tags'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
