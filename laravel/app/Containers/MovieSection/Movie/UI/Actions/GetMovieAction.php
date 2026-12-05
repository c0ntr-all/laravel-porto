<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\UI\Actions;

use App\Containers\MovieSection\Episode\Models\Episode;
use App\Containers\MovieSection\Movie\Enums\MovieTypeEnum;
use App\Containers\MovieSection\Movie\Models\Movie;
use App\Containers\MovieSection\Movie\UI\API\Requests\GetRequest;
use App\Containers\MovieSection\Movie\UI\API\Transformers\MovieTransformer;
use App\Containers\MovieSection\Season\Models\Season;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class GetMovieAction extends BaseAction
{
    public const ACTOR_PROFESSION = 'actor';
    public const ACTORS_PREVIEW_LIMIT = 10;

    public function handle(Movie $movie): Movie
    {
        $movie->load([
            'genres',
            'countries',
            'folders' => Movie::constrainFoldersToCurrentUser(),
            'userRate',
        ]);

        if (
            $movie->type === MovieTypeEnum::TV_SERIES
            || $movie->type === MovieTypeEnum::SHOW
        ) {
            $movie->load([
                'seasons.watches' => Season::constrainWatchesToCurrentUser(),
                'seasons.episodes.watches' => Episode::constrainWatchesToCurrentUser(),
            ]);
        }
        $movie->loadCount([
            'credits as actors_count' => function ($query): void {
                $query->whereHas('profession', function ($profession): void {
                    $profession->where('en_name', self::ACTOR_PROFESSION);
                });
            },
        ]);

        $actorIds = $movie->credits()
            ->whereHas('profession', function ($profession): void {
                $profession->where('en_name', self::ACTOR_PROFESSION);
            })
            ->orderBy('id')
            ->limit(self::ACTORS_PREVIEW_LIMIT)
            ->pluck('id');

        $crewIds = $movie->credits()
            ->whereDoesntHave('profession', function ($profession): void {
                $profession->where('en_name', self::ACTOR_PROFESSION);
            })
            ->orderBy('id')
            ->pluck('id');

        $previewIds = $crewIds->concat($actorIds)->unique()->values();

        $movie->setRelation(
            'credits',
            $previewIds->isEmpty()
                ? $movie->credits()->getRelated()->newCollection()
                : $movie->credits()
                    ->with(['person', 'profession'])
                    ->whereIn('id', $previewIds)
                    ->orderBy('id')
                    ->get(),
        );

        return $movie;
    }

    public function asController(Movie $movie, GetRequest $request): JsonResponse
    {
        $movie = $this->handle($movie);
        $includes = (string) $request->query('include', $this->defaultIncludes($movie));

        if (str_contains($includes, 'seasons')) {
            $movie->loadMissing('seasons.episodes');
        }

        return fractal($movie, new MovieTransformer())
            ->withResourceName(ContainerAliasEnum::MOVIE->value)
            ->parseIncludes($includes)
            ->respond(200, [], JSON_PRETTY_PRINT);
    }

    private function defaultIncludes(Movie $movie): string
    {
        $includes = 'genres,countries';

        if (
            $movie->type === MovieTypeEnum::TV_SERIES
            || $movie->type === MovieTypeEnum::SHOW
        ) {
            $includes .= ',seasons.episodes';
        }

        return $includes;
    }
}
