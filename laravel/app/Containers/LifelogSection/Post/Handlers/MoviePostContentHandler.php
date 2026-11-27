<?php declare(strict_types=1);

namespace App\Containers\LifelogSection\Post\Handlers;

use App\Containers\LifelogSection\Post\Contracts\PostContentHandlerInterface;
use App\Containers\LifelogSection\Post\Data\DTO\PostContentAttachDto;
use App\Containers\LifelogSection\Post\Data\ValueObjects\MovieSubjectPayload;
use App\Containers\LifelogSection\Post\Data\ValueObjects\SeriesWatchProgress;
use App\Containers\LifelogSection\Post\Enums\PostContentTypeEnum;
use App\Containers\LifelogSection\Post\Models\Post;
use App\Containers\MovieSection\Movie\Enums\MovieTypeEnum;
use App\Containers\MovieSection\Movie\Models\Movie;
use App\Containers\MovieSection\Movie\Tasks\FindMovieByIdTask;
use App\Containers\MovieSection\Movie\Tasks\FindOrCreateMovieByTitleTask;
use App\Ship\Enums\ContainerAliasEnum;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class MoviePostContentHandler implements PostContentHandlerInterface
{
    public function __construct(
        private readonly FindMovieByIdTask $findMovieByIdTask,
        private readonly FindOrCreateMovieByTitleTask $findOrCreateMovieByTitleTask,
    ) {
    }

    public function supports(PostContentTypeEnum $contentType): bool
    {
        return $contentType === PostContentTypeEnum::MOVIE;
    }

    public function attach(Post $post, PostContentAttachDto $dto): void
    {
        $movie = $this->resolveMovie($post, $dto);
        $payload = $this->resolvePayload($post, $movie, $dto);

        $post->attachMovie($movie, $payload);
    }

    public function subjectableType(): ContainerAliasEnum
    {
        return ContainerAliasEnum::MOVIE;
    }

    public function eagerLoadRelations(): array
    {
        return ['movies.genres', 'movies.countries'];
    }

    private function resolveMovie(Post $post, PostContentAttachDto $dto): Movie
    {
        if ($dto->movie_id !== null) {
            return $this->findMovieByIdTask->run($dto->movie_id);
        }

        if ($dto->movie_title !== null && trim($dto->movie_title) !== '') {
            return $this->findOrCreateMovieByTitleTask->run($dto->movie_title, MovieTypeEnum::MOVIE);
        }

        $existing = $this->currentMovie($post);

        if ($existing) {
            return $existing;
        }

        throw new InvalidArgumentException('Movie post requires movie_id or movie_title.');
    }

    private function resolvePayload(
        Post $post,
        Movie $movie,
        PostContentAttachDto $dto,
    ): ?MovieSubjectPayload {
        $watch = $this->resolveWatch($post, $movie, $dto);
        $startedAt = $this->resolveStartedAt($post, $movie, $dto);

        return MovieSubjectPayload::make($watch, $startedAt);
    }

    private function resolveWatch(Post $post, Movie $movie, PostContentAttachDto $dto): ?SeriesWatchProgress
    {
        if ($dto->hasWatchPayload()) {
            $watch = $dto->watchProgress();

            if ($watch === null) {
                return null;
            }

            if ($movie->type !== MovieTypeEnum::TV_SERIES) {
                if ($watch->hasSeriesProgress()) {
                    throw ValidationException::withMessages([
                        'watch' => 'Season and episode progress is allowed only for tv_series.',
                    ]);
                }

                return $watch;
            }

            if (!$watch->hasSeriesProgress()) {
                throw ValidationException::withMessages([
                    'watch' => 'Season and episodes are required for tv_series.',
                ]);
            }

            return $watch;
        }

        $current = $this->currentMovie($post);
        if ($current && (int) $current->id === (int) $movie->id) {
            return $post->watchProgress();
        }

        return null;
    }

    private function resolveStartedAt(Post $post, Movie $movie, PostContentAttachDto $dto): ?string
    {
        if ($dto->hasStartedAtInput()) {
            return $dto->startedAt();
        }

        $current = $this->currentMovie($post);
        if ($current && (int) $current->id === (int) $movie->id) {
            return $post->startedAt();
        }

        return null;
    }

    private function currentMovie(Post $post): ?Movie
    {
        return $post->relationLoaded('movies')
            ? $post->movies->first()
            : $post->movies()->first();
    }
}
