<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\Models;

use App\Containers\AppSection\Country\Models\Country;
use App\Containers\MovieSection\Episode\Models\Episode;
use App\Containers\MovieSection\Folder\Models\Folder;
use App\Containers\MovieSection\Folder\Support\FolderMoviesCountCache;
use App\Containers\MovieSection\Franchise\Models\Franchise;
use App\Containers\MovieSection\Franchise\Models\Traits\HasFranchises;
use App\Containers\MovieSection\Genre\Models\Genre;
use App\Containers\MovieSection\Genre\Models\Traits\HasGenres;
use App\Containers\MovieSection\Movie\Enums\MovieTypeEnum;
use App\Containers\MovieSection\Person\Models\Person;
use App\Containers\MovieSection\Season\Models\Season;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int|null $kp_id
 * @property string $title
 * @property string|null $description
 * @property string|null $short_description
 * @property int|null $year
 * @property MovieTypeEnum $type
 * @property string|null $cover
 * @property string|null $img
 * @property string|null $embed_link
 * @property string|null $kp_rating
 * @property string|null $kp_img
 * @property Carbon|null $kp_imported_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Genre> $genres
 * @property-read Collection<int, Country> $countries
 * @property-read Collection<int, Person> $persons
 * @property-read Collection<int, Folder> $folders
 * @property-read Collection<int, Franchise> $franchises
 * @property-read Collection<int, Season> $seasons
 * @property-read Collection<int, Episode> $episodes
 * @property-read Collection<int, MoviePersonCredit> $credits
 * @property-read MovieRate|null $userRate
 * @property-read int $actors_count
 */
class Movie extends Model
{
    use HasFactory;
    use HasFranchises;
    use HasGenres;

    protected $table = 'movies';

    protected $fillable = [
        'kp_id',
        'title',
        'description',
        'short_description',
        'year',
        'type',
        'cover',
        'img',
        'embed_link',
        'kp_rating',
        'kp_img',
        'kp_imported_at',
    ];

    protected $attributes = [
        'type' => MovieTypeEnum::MOVIE->value,
    ];

    protected function casts(): array
    {
        return [
            'kp_id' => 'integer',
            'year' => 'integer',
            'type' => MovieTypeEnum::class,
            'kp_rating' => 'decimal:1',
            'kp_imported_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Movie $movie): void {
            $folderIds = DB::table('movie_folder_movie')
                ->where('movie_id', $movie->id)
                ->pluck('folder_id');

            $movie->countries()->detach();
            $movie->persons()->detach();
            $movie->folders()->detach();

            Folder::query()
                ->whereIn('id', $folderIds)
                ->get()
                ->each(static function (Folder $folder): void {
                    FolderMoviesCountCache::refresh($folder);
                });

            DB::table('lifelog_post_subjectables')
                ->where('subjectable_type', $movie->getMorphClass())
                ->where('subjectable_id', $movie->getKey())
                ->delete();
        });
    }

    public function countries(): BelongsToMany
    {
        return $this->belongsToMany(
            Country::class,
            'movie_country',
            'movie_id',
            'country_id',
        )->withTimestamps();
    }

    public function persons(): BelongsToMany
    {
        return $this->belongsToMany(
            Person::class,
            'movie_person',
            'movie_id',
            'person_id',
        )
            ->withPivot(['profession_id', 'description'])
            ->withTimestamps();
    }

    public function credits(): HasMany
    {
        return $this->hasMany(MoviePersonCredit::class, 'movie_id')->orderBy('id');
    }

    public function folders(): BelongsToMany
    {
        return $this->belongsToMany(
            Folder::class,
            'movie_folder_movie',
            'movie_id',
            'folder_id',
        )
            ->withPivot(['added_at'])
            ->withTimestamps();
    }

    public function userRate(): HasOne
    {
        $relation = $this->hasOne(MovieRate::class, 'movie_id');
        $userId = auth()->id();

        if ($userId === null) {
            $relation->whereRaw('1 = 0');
        } else {
            $relation->where($relation->getRelated()->getTable().'.user_id', $userId);
        }

        return $relation;
    }

    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class, 'movie_id')->orderBy('number')->orderBy('id');
    }

    public function episodes(): HasManyThrough
    {
        return $this->hasManyThrough(
            Episode::class,
            Season::class,
            'movie_id',
            'season_id',
        )->orderBy('movie_episodes.number');
    }

    /**
     * @return \Closure(\Illuminate\Database\Eloquent\Relations\BelongsToMany): void
     */
    public static function constrainFoldersToCurrentUser(): \Closure
    {
        $userId = auth()->id();

        return static function ($query) use ($userId): void {
            if ($userId === null) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->where('movie_folders.user_id', $userId);
        };
    }
}
