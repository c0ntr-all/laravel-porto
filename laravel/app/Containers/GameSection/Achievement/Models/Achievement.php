<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Achievement\Models;

use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\PlayerAchievement\Models\PlayerAchievement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $game_id
 * @property string $steam_internal_name
 * @property string $steam_localized_name
 * @property string|null $steam_localized_desc
 * @property string|null $steam_icon
 * @property string|null $steam_icon_gray
 * @property bool $steam_hidden
 * @property string|null $steam_player_percent_unlocked
 * @property int|null $steam_internal_key
 * @property int|null $steam_min_progress_int
 * @property int|null $steam_max_progress_int
 * @property int|null $steam_groupid
 * @property bool $steam_archived
 * @property int|null $steam_progress_type
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Game $game
 * @property-read Collection<int, PlayerAchievement> $playerAchievements
 */
class Achievement extends Model
{
    use HasFactory;

    protected $table = 'game_achievements';

    protected $fillable = [
        'game_id',
        'steam_internal_name',
        'steam_localized_name',
        'steam_localized_desc',
        'steam_icon',
        'steam_icon_gray',
        'steam_hidden',
        'steam_player_percent_unlocked',
        'steam_internal_key',
        'steam_min_progress_int',
        'steam_max_progress_int',
        'steam_groupid',
        'steam_archived',
        'steam_progress_type',
    ];

    protected function casts(): array
    {
        return [
            'game_id' => 'integer',
            'steam_hidden' => 'boolean',
            'steam_internal_key' => 'integer',
            'steam_min_progress_int' => 'integer',
            'steam_max_progress_int' => 'integer',
            'steam_groupid' => 'integer',
            'steam_archived' => 'boolean',
            'steam_progress_type' => 'integer',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'game_id');
    }

    public function playerAchievements(): HasMany
    {
        return $this->hasMany(PlayerAchievement::class, 'achievement_id');
    }
}
