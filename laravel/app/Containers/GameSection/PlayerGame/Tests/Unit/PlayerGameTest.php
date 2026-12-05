<?php

declare(strict_types=1);

namespace App\Containers\GameSection\PlayerGame\Tests\Unit;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\PlayerGame\Models\PlayerGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerGameTest extends TestCase
{
    use RefreshDatabase;

    public function test_stores_playtime_and_raw_steam_timestamp(): void
    {
        $user = User::factory()->create();
        $game = Game::factory()->create();

        $playerGame = PlayerGame::factory()->create([
            'user_id' => $user->id,
            'game_id' => $game->id,
            'playtime_forever' => 643,
            'rtime_last_played' => 1590341960,
        ]);

        $this->assertDatabaseHas('game_player_games', [
            'id' => $playerGame->id,
            'user_id' => $user->id,
            'game_id' => $game->id,
            'playtime_forever' => 643,
            'rtime_last_played' => 1590341960,
        ]);
        $this->assertTrue($playerGame->game->is($game));
        $this->assertTrue($playerGame->user->is($user));
    }
}
