<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\Data\Repositories;

use App\Containers\MovieSection\Movie\Data\DTO\MovieCreateData;
use App\Containers\MovieSection\Movie\Data\DTO\MovieUpdateData;
use App\Containers\MovieSection\Movie\Data\Filters\MovieSearchFilter;
use App\Containers\MovieSection\Movie\Models\Movie;
use App\Ship\Parents\QueryBuilder\QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelData\Optional;
use Spatie\QueryBuilder\AllowedFilter;

class MovieRepository
{
    public function getWithCursor(): CursorPaginator
    {
        return QueryBuilder::for(Movie::class, request())
            ->allowedFilters($this->allowedFilters())
            ->allowedSorts(['title', 'year', 'kp_rating', 'created_at'])
            ->allowedIncludes(['genres', 'countries', 'persons', 'seasons'])
            ->with([
                'genres',
                'countries',
                'folders' => Movie::constrainFoldersToCurrentUser(),
                'userRate',
            ])
            ->defaultSort('-created_at')
            ->orderByDesc('id')
            ->cursorPaginate(24);
    }

    public function findByKpId(int $kpId, bool $forUpdate = false): ?Movie
    {
        $query = Movie::query()->where('kp_id', $kpId);
        if ($forUpdate) {
            $query->lockForUpdate();
        }

        return $query->first()?->load(['genres', 'countries', 'persons']);
    }

    public function create(MovieCreateData $dto): Movie
    {
        return Movie::create([
            'kp_id' => $dto->kp_id,
            'title' => $dto->title,
            'description' => $dto->description,
            'short_description' => $dto->short_description,
            'year' => $dto->year,
            'type' => $dto->type,
            'cover' => $dto->cover,
            'embed_link' => $dto->embed_link,
            'kp_rating' => $dto->kp_rating,
            'kp_img' => $dto->kp_img,
        ]);
    }

    public function update(Movie $movie, MovieUpdateData $dto): Movie
    {
        $attributes = [];

        foreach ($dto->toArray() as $key => $value) {
            if ($value instanceof Optional) {
                continue;
            }

            $attributes[$key] = $value;
        }

        if ($attributes !== []) {
            $movie->update($attributes);
        }

        return $movie->refresh();
    }

    public function delete(Movie $movie): bool
    {
        return (bool) $movie->delete();
    }

    /**
     * @param list<int> $genreIds
     */
    public function syncGenres(Movie $movie, array $genreIds): array
    {
        return $movie->genres()->sync($genreIds);
    }

    /**
     * @param list<int> $countryIds
     */
    public function syncCountries(Movie $movie, array $countryIds): array
    {
        return $movie->countries()->sync($countryIds);
    }

    /**
     * @param list<array{person_id: int, profession_id: int, description: ?string}> $rows
     */
    public function syncPersons(Movie $movie, array $rows): void
    {
        DB::table('movie_person')->where('movie_id', $movie->id)->delete();

        $now = now();
        foreach ($rows as $row) {
            DB::table('movie_person')->insert([
                'movie_id' => $movie->id,
                'person_id' => $row['person_id'],
                'profession_id' => $row['profession_id'],
                'description' => $row['description'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * @return list<AllowedFilter>
     */
    private function allowedFilters(): array
    {
        return [
            AllowedFilter::partial('title'),
            AllowedFilter::custom('search', new MovieSearchFilter()),
            AllowedFilter::exact('year'),
            $this->hasYearFilter(),
            AllowedFilter::exact('type'),
            AllowedFilter::exact('kp_id'),
            AllowedFilter::callback('genre_id', function (Builder $query, mixed $value): void {
                $ids = $this->intIds($value);
                if ($ids === []) {
                    return;
                }

                $query->whereHas('genres', function (Builder $genres) use ($ids): void {
                    $genres->whereIn('movie_genres.id', $ids);
                });
            }),
            AllowedFilter::callback('country_id', function (Builder $query, mixed $value): void {
                $ids = $this->intIds($value);
                if ($ids === []) {
                    return;
                }

                $query->whereHas('countries', function (Builder $countries) use ($ids): void {
                    $countries->whereIn('countries.id', $ids);
                });
            }),
        ];
    }

    private function hasYearFilter(): AllowedFilter
    {
        return AllowedFilter::callback('has_year', function (Builder $query, mixed $value): void {
            $enabled = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($enabled === true) {
                $query->whereNotNull('year');

                return;
            }

            if ($enabled === false) {
                $query->whereNull('year');
            }
        });
    }

    /**
     * @return list<int>
     */
    private function intIds(mixed $value): array
    {
        if (is_string($value) || is_numeric($value)) {
            $value = preg_split('/\s*,\s*/', (string) $value) ?: [];
        }

        if (!is_array($value)) {
            return [];
        }

        return collect($value)
            ->flatten()
            ->map(fn (mixed $id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }
}
