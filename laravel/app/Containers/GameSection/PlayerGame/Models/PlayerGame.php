<?php

declare(strict_types=1);

namespace App\Containers\GameSection\PlayerGame\Models;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\Game\Models\Game;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $game_id
 * @property int $playtime_forever
 * @property int|null $rtime_last_played
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Game $game
 */
class PlayerGame extends Model
{
    use HasFactory;

    protected $table = 'game_player_games';

    protected $fillable = [
        'user_id',
        'game_id',
        'playtime_forever',
        'rtime_last_played',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'game_id' => 'integer',
            'playtime_forever' => 'integer',
            'rtime_last_played' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'game_id');
    }
}
