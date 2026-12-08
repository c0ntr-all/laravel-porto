<?php

declare(strict_types=1);

namespace App\Containers\GameSection\SteamUser\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\SteamUser\Models\SteamUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinkSteamUserTest extends TestCase
{
    use RefreshDatabase;

    private const STEAM_ID = '76561197997038451';

    public function test_saves_steam_id_without_calling_steam(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/steam-user', ['steam_id' => self::STEAM_ID])
            ->assertOk()
            ->assertJsonPath('data.attributes.steam_id', self::STEAM_ID)
            ->assertJsonPath('data.attributes.persona_name', '')
            ->assertJsonPath('data.attributes.game_count', null);

        $this->assertDatabaseHas('steam_users', [
            'user_id' => $user->id,
            'steam_id' => self::STEAM_ID,
            'persona_name' => '',
        ]);
    }

    public function test_rejects_an_invalid_steam_id(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/steam-user', ['steam_id' => '12345'])
            ->assertUnprocessable();

        $this->assertDatabaseCount('steam_users', 0);
    }

    public function test_changing_steam_id_clears_the_loaded_profile(): void
    {
        $user = User::factory()->create();
        SteamUser::factory()->create([
            'user_id' => $user->id,
            'steam_id' => self::STEAM_ID,
            'persona_name' => 'Old',
            'game_count' => 10,
        ]);

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/steam-user', ['steam_id' => '76561198000000000'])
            ->assertOk()
            ->assertJsonPath('data.attributes.steam_id', '76561198000000000')
            ->assertJsonPath('data.attributes.persona_name', '')
            ->assertJsonPath('data.attributes.game_count', null);
    }
}
