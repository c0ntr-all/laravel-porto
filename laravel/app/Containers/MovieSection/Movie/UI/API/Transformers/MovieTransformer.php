<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\UI\API\Transformers;

use App\Containers\AppSection\Country\UI\API\Transformers\CountryTransformer;
use App\Containers\MovieSection\Episode\Models\Episode;
use App\Containers\MovieSection\Genre\UI\API\Transformers\GenreTransformer;
use App\Containers\MovieSection\Movie\Models\Movie;
use App\Containers\MovieSection\Person\UI\API\Transformers\PersonTransformer;
use App\Containers\MovieSection\Season\Models\Season;
use App\Containers\MovieSection\Season\UI\API\Transformers\SeasonTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use League\Fractal\Resource\Collection;
use League\Fractal\TransformerAbstract;

class MovieTransformer extends TransformerAbstract
{
    protected array $availableIncludes = [
        'genres',
        'countries',
        'persons',
        'seasons',
    ];

    public function transform(Movie $movie): array
    {
        return [
            'id' => $movie->id,
            'kp_id' => $movie->kp_id,
            'title' => $movie->title,
            'description' => $movie->description,
            'short_description' => $movie->short_description,
            'year' => $movie->year,
            'type' => $movie->type->value,
            'cover' => $movie->cover,
            'img' => $this->mapImg($movie),
            'embed_link' => $movie->embed_link,
            'kp_rating' => $movie->kp_rating !== null ? (float) $movie->kp_rating : null,
            'user_rating' => $this->mapUserRating($movie),
            'kp_img' => $movie->kp_img,
            'kp_imported_at' => $movie->kp_imported_at?->format('Y-m-d H:i:s'),
            'created_at' => $movie->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $movie->updated_at?->format('Y-m-d H:i:s'),
            'actors_count' => (int) ($movie->actors_count ?? 0),
            'folder_slugs' => $this->mapFolderSlugs($movie),
            'folder_ids' => $this->mapFolderIds($movie),
            'credits' => $this->mapCredits($movie),
        ];
    }

    public function includeGenres(Movie $movie): Collection
    {
        return $this->collection($movie->genres, new GenreTransformer(), ContainerAliasEnum::MOVIE_GENRE->value);
    }

    public function includeCountries(Movie $movie): Collection
    {
        return $this->collection($movie->countries, new CountryTransformer(), ContainerAliasEnum::COUNTRY->value);
    }

    public function includePersons(Movie $movie): Collection
    {
        $movie->loadMissing('persons');

        return $this->collection($movie->persons, new PersonTransformer(), ContainerAliasEnum::MOVIE_PERSON->value);
    }

    public function includeSeasons(Movie $movie): Collection
    {
        $movie->loadMissing([
            'seasons.watches' => Season::constrainWatchesToCurrentUser(),
            'seasons.episodes.watches' => Episode::constrainWatchesToCurrentUser(),
        ]);

        return $this->collection($movie->seasons, new SeasonTransformer(), ContainerAliasEnum::MOVIE_SEASON->value);
    }

    private function mapUserRating(Movie $movie): ?int
    {
        if (!$movie->relationLoaded('userRate') || $movie->userRate === null) {
            return null;
        }

        return (int) $movie->userRate->rate;
    }

    private function mapImg(Movie $movie): ?string
    {
        if (!is_string($movie->img) || $movie->img === '') {
            return null;
        }

        if (str_contains($movie->img, 'http://') || str_contains($movie->img, 'https://')) {
            return $movie->img;
        }

        return url('/storage/'.$movie->img);
    }

    /**
     * @return list<string>
     */
    private function mapFolderSlugs(Movie $movie): array
    {
        if (!$movie->relationLoaded('folders')) {
            return [];
        }

        return $movie->folders
            ->pluck('slug')
            ->filter(static fn ($slug) => is_string($slug) && $slug !== '')
            ->values()
            ->all();
    }

    /**
     * @return list<int>
     */
    private function mapFolderIds(Movie $movie): array
    {
        if (!$movie->relationLoaded('folders')) {
            return [];
        }

        return $movie->folders
            ->pluck('id')
            ->map(static fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @return list<array{
     *     id: int,
     *     description: string|null,
     *     person: array{id: int, name: string, en_name: string|null, photo: string|null},
     *     profession: array{id: int, en_name: string, name: string|null}
     * }>
     */
    private function mapCredits(Movie $movie): array
    {
        if (!$movie->relationLoaded('credits')) {
            return [];
        }

        $credits = [];

        foreach ($movie->credits as $credit) {
            $mapped = MovieCreditTransformer::map($credit);

            if ($mapped === null) {
                continue;
            }

            $credits[] = $mapped;
        }

        return $credits;
    }
}
