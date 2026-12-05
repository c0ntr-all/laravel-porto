<?php

declare(strict_types=1);

namespace App\Containers\GameSection\OwnedGame\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\OwnedGame\Models\OwnedGame;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateOwnedGameTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_adds_catalog_game_to_library(): void
    {
        $user = User::factory()->create();
        $game = Game::factory()->create(['name' => 'Half-Life 2']);

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/owned-games', ['game_id' => $game->id])
            ->assertCreated()
            ->assertJsonPath('data.type', 'game_owned_games')
            ->assertJsonPath('data.attributes.game_id', $game->id)
            ->assertJsonPath('data.attributes.user_id', $user->id)
            ->assertJsonPath('data.attributes.playtime_forever', 0);

        $this->assertDatabaseHas('game_owned_games', [
            'user_id' => $user->id,
            'game_id' => $game->id,
            'playtime_forever' => 0,
        ]);

        $list = $this->actingAs($user, 'api')
            ->getJson('/api/v1/owned-games?'.http_build_query([
                'filter' => ['game_id' => $game->id],
            ]));

        $list->assertOk()
            ->assertJsonCount(1, 'data');

        $includedGame = collect($list->json('included'))->firstWhere('type', 'games');
        $this->assertIsArray($includedGame);
        $this->assertSame('Half-Life 2', $includedGame['attributes']['name']);

        $other = User::factory()->create();
        $this->actingAs($other, 'api')
            ->getJson('/api/v1/owned-games')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_adding_again_keeps_existing_playtime(): void
    {
        $user = User::factory()->create();
        $game = Game::factory()->create();
        OwnedGame::factory()->create([
            'user_id' => $user->id,
            'game_id' => $game->id,
            'playtime_forever' => 643,
        ]);

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/owned-games', ['game_id' => $game->id])
            ->assertOk()
            ->assertJsonPath('data.attributes.playtime_forever', 643);

        $this->assertDatabaseCount('game_owned_games', 1);
        $this->assertDatabaseHas('game_owned_games', [
            'user_id' => $user->id,
            'game_id' => $game->id,
            'playtime_forever' => 643,
        ]);
    }

    public function test_unknown_game_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/owned-games', ['game_id' => 999999])
            ->assertStatus(422);
    }

    public function test_guest_cannot_add_game(): void
    {
        $game = Game::factory()->create();

        $this->postJson('/api/v1/owned-games', ['game_id' => $game->id])
            ->assertUnauthorized();
    }
}
