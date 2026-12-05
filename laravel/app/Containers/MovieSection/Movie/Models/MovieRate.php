<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $user_id
 * @property int $movie_id
 * @property int $rate
 */
class MovieRate extends Model
{
    protected $table = 'movie_rates';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'movie_id',
        'rate',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'movie_id' => 'integer',
            'rate' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('user', function ($builder): void {
            if (auth()->check()) {
                $builder->where($builder->getModel()->getTable().'.user_id', auth()->id());
            }
        });
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class, 'movie_id');
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<static>  $query
     * @return \Illuminate\Database\Eloquent\Builder<static>
     */
    protected function setKeysForSaveQuery($query)
    {
        $query->where('user_id', '=', $this->keyValue('user_id'))
            ->where('movie_id', '=', $this->keyValue('movie_id'));

        return $query;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<static>  $query
     * @return \Illuminate\Database\Eloquent\Builder<static>
     */
    protected function setKeysForSelectQuery($query)
    {
        return $this->setKeysForSaveQuery($query);
    }

    private function keyValue(string $key): mixed
    {
        if (array_key_exists($key, $this->original)) {
            return $this->original[$key];
        }

        return $this->getAttribute($key);
    }
}
