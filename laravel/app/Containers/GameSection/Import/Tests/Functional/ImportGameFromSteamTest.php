<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Import\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\Achievement\Models\Achievement;
use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\Import\Enums\GameImportStatusEnum;
use App\Containers\GameSection\PlayerAchievement\Models\PlayerAchievement;
use App\Containers\GameSection\SteamUser\Models\SteamUser;
use App\Containers\GameSection\Import\Jobs\ImportGameFromSteamJob;
use App\Containers\GameSection\Import\Models\GameImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportGameFromSteamTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        config()->set('steam_store.base_url', 'https://store.steampowered.com');
        config()->set('steam_store.app_path', '/app/%d');
        config()->set('steam_store.locale', 'russian');
        config()->set('steam_store.retries', 1);
        config()->set('steam_store.retry_sleep_ms', 0);
        config()->set('steam_web_api.key', '');
        Storage::fake('public');
    }

    public function test_guest_cannot_import_game(): void
    {
        $this->postJson('/api/v1/games/imports', ['steam_id' => 892970])->assertUnauthorized();
    }

    public function test_import_is_queued_and_returns_pending(): void
    {
        Queue::fake();

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/games/imports', ['steam_id' => 220])
            ->assertStatus(202)
            ->assertJsonPath('data.attributes.status', GameImportStatusEnum::Pending->value)
            ->assertJsonPath('data.attributes.steam_id', 220)
            ->assertJsonPath('meta.message', 'Game import started.');

        Queue::assertPushed(ImportGameFromSteamJob::class, function (ImportGameFromSteamJob $job): bool {
            return GameImport::query()->whereKey($job->importId)->where('steam_id', 220)->exists();
        });
    }

    public function test_imports_game_from_store_page_and_updates_it_on_repeat(): void
    {
        Http::fake([
            'https://store.steampowered.com/app/892970*' => Http::sequence()
                ->push($this->storeHtml('Valheim', 'Feb 2, 2021'), 200)
                ->push($this->storeHtml('Valheim Updated', 'Feb 2, 2021'), 200),
            'https://shared.akamai.steamstatic.com/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $created = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/games/imports', ['steam_id' => 892970]);

        $created->assertCreated()
            ->assertJsonPath('data.type', 'game_imports')
            ->assertJsonPath('data.attributes.status', GameImportStatusEnum::Completed->value)
            ->assertJsonPath('data.attributes.steam_id', 892970)
            ->assertJsonPath('data.attributes.was_created', true)
            ->assertJsonPath('data.attributes.source_url', 'https://store.steampowered.com/app/892970?l=russian')
            ->assertJsonPath('data.meta.source', 'steam')
            ->assertJsonPath('data.meta.action', 'created')
            ->assertJsonPath('data.meta.duplicate', false)
            ->assertJsonPath('data.meta.after.name', 'Valheim')
            ->assertJsonPath('data.meta.after.air_date', '2021-02-02')
            ->assertJsonPath('data.meta.after.developer', 'Iron Gate AB')
            ->assertJsonPath('data.meta.after.publisher', 'Coffee Stain Publishing')
            ->assertJsonPath('meta.message', 'Game imported successfully!')
            ->assertJsonPath('data.meta.achievements.imported', false);

        $this->assertNull($created->json('data.meta.before'));

        $included = collect($created->json('included'))->firstWhere('type', 'games');
        $this->assertIsArray($included);
        $this->assertSame('Valheim', $included['attributes']['name']);

        $game = Game::query()->where('steam_id', 892970)->firstOrFail();
        $this->assertSame('Valheim', $game->name);
        $this->assertSame('games/'.$game->id.'/header.jpg', $game->img);
        Storage::disk('public')->assertExists($game->img);
        $this->assertStringContainsString('/storage/'.$game->img, (string) $included['attributes']['img']);
        $this->assertDatabaseHas('game_imports', [
            'user_id' => $this->user->id,
            'steam_id' => 892970,
            'status' => GameImportStatusEnum::Completed->value,
            'was_created' => true,
        ]);

        $updated = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/games/imports', ['steam_id' => 892970]);

        $updated->assertCreated()
            ->assertJsonPath('data.attributes.was_created', false)
            ->assertJsonPath('data.meta.action', 'updated')
            ->assertJsonPath('data.meta.duplicate', true)
            ->assertJsonPath('data.meta.before.name', 'Valheim')
            ->assertJsonPath('data.meta.after.name', 'Valheim Updated')
            ->assertJsonPath('data.meta.changes.name.old', 'Valheim')
            ->assertJsonPath('data.meta.changes.name.new', 'Valheim Updated')
            ->assertJsonPath('meta.message', 'Game updated from Steam.');

        $this->assertSame(1, Game::query()->count());
        $this->assertSame(2, GameImport::query()->count());

        Http::assertSent(function (Request $request): bool {
            $cookie = implode(' ', $request->header('Cookie'));

            return $request->url() === 'https://store.steampowered.com/app/892970?l=russian'
                && str_contains($cookie, 'wants_mature_content=1')
                && str_contains($cookie, 'Steam_Language=russian')
                && str_contains(implode(' ', $request->header('Accept-Language')), 'ru-RU');
        });
    }

    public function test_missing_store_page_is_logged_as_failed(): void
    {
        Http::fake([
            'https://store.steampowered.com/app/1*' => Http::response('<html><body>Not found</body></html>', 404),
        ]);

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/games/imports', ['steam_id' => 1])
            ->assertNotFound()
            ->assertJsonPath('data.type', 'game_imports')
            ->assertJsonPath('data.attributes.status', GameImportStatusEnum::Failed->value)
            ->assertJsonPath('data.attributes.http_status', 404)
            ->assertJsonPath('data.meta.reason', 'not_found')
            ->assertJsonPath('data.meta.steam.http_status', 404);

        $this->assertDatabaseCount('games', 0);
        $this->assertDatabaseHas('game_imports', [
            'user_id' => $this->user->id,
            'steam_id' => 1,
            'status' => GameImportStatusEnum::Failed->value,
        ]);
    }

    public function test_user_can_list_and_get_own_import_history(): void
    {
        Http::fake([
            'https://store.steampowered.com/app/892970*' => Http::response($this->storeHtml('Valheim', 'Feb 2, 2021'), 200),
            'https://shared.akamai.steamstatic.com/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $created = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/games/imports', ['steam_id' => 892970])
            ->assertCreated();

        $importId = (int) $created->json('data.id');
        $other = User::factory()->create();
        GameImport::factory()->create(['user_id' => $other->id, 'steam_id' => 10]);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/games/imports')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.steam_id', 892970)
            ->assertJsonPath('data.0.attributes.status', GameImportStatusEnum::Completed->value);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/games/imports/'.$importId)
            ->assertOk()
            ->assertJsonPath('data.attributes.steam_id', 892970)
            ->assertJsonPath('data.attributes.game_id', $created->json('data.attributes.game_id'));

        $this->actingAs($other, 'api')
            ->getJson('/api/v1/games/imports/'.$importId)
            ->assertForbidden();

        $this->actingAs($other, 'api')
            ->getJson('/api/v1/games/imports')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.steam_id', 10);
    }

    public function test_legacy_import_path_writes_the_same_log(): void
    {
        Http::fake([
            'https://store.steampowered.com/app/892970*' => Http::response($this->storeHtml('Valheim', 'Feb 2, 2021'), 200),
            'https://shared.akamai.steamstatic.com/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/games/import', ['steam_id' => 892970])
            ->assertCreated()
            ->assertJsonPath('data.type', 'game_imports')
            ->assertJsonPath('data.attributes.was_created', true);
    }

    public function test_import_keeps_remote_img_when_cover_download_fails(): void
    {
        Http::fake([
            'https://store.steampowered.com/app/892970*' => Http::response($this->storeHtml('Valheim', 'Feb 2, 2021'), 200),
            'https://shared.akamai.steamstatic.com/*' => Http::response('nope', 500),
        ]);

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/games/imports', ['steam_id' => 892970])
            ->assertCreated()
            ->assertJsonPath('data.attributes.was_created', true);

        $this->assertDatabaseHas('games', [
            'steam_id' => 892970,
            'name' => 'Valheim',
            'img' => 'https://shared.akamai.steamstatic.com/store_item_assets/steam/apps/892970/header.jpg',
        ]);
    }

    public function test_import_also_saves_russian_achievement_catalog_and_icons(): void
    {
        config()->set('steam_web_api.key', 'test-steam-key');
        config()->set('steam_web_api.base_url', 'https://api.steampowered.com');
        config()->set('steam_web_api.retries', 1);
        config()->set('steam_web_api.retry_sleep_ms', 0);
        config()->set(
            'steam_web_api.achievement_icon_url',
            'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps',
        );

        Http::fake([
            'https://store.steampowered.com/app/3010850*' => Http::response($this->storeHtml('Gears', 'Jan 1, 2026'), 200),
            'https://shared.akamai.steamstatic.com/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
            'https://api.steampowered.com/IPlayerService/GetGameAchievements/v1/*' => Http::response([
                'response' => [
                    'achievements' => [[
                        'internal_name' => 'Spend_Energy',
                        'localized_name' => 'Стопка за стопкой, за стопкой',
                        'localized_desc' => 'Потратьте 150 000 энергии.',
                        'icon' => 'ff9f928e37583a0eb0d02095756f2b5508aa0499.jpg',
                        'icon_gray' => 'ff9f928e37583a0eb0d02095756f2b5508aa0499.jpg',
                        'hidden' => false,
                        'player_percent_unlocked' => '14.8',
                        'internal_key' => 4864,
                        'min_progress_int' => 0,
                        'max_progress_int' => 150000,
                        'groupid' => 0,
                        'archived' => false,
                        'progress_type' => 1,
                    ]],
                ],
            ], 200),
            'https://cdn.cloudflare.steamstatic.com/*' => Http::response('icon-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $response = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/games/imports', ['steam_id' => 3010850]);

        $response->assertCreated()
            ->assertJsonPath('data.attributes.source_url', 'https://store.steampowered.com/app/3010850?l=russian')
            ->assertJsonPath('data.meta.achievements.imported', true)
            ->assertJsonPath('data.meta.achievements.created', 1)
            ->assertJsonPath('data.meta.achievements.total', 1);

        $game = Game::query()->where('steam_id', 3010850)->firstOrFail();
        $iconPath = 'games/'.$game->id.'/achievements/ff9f928e37583a0eb0d02095756f2b5508aa0499.jpg';
        $this->assertDatabaseHas('game_achievements', [
            'game_id' => $game->id,
            'steam_internal_name' => 'Spend_Energy',
            'steam_localized_name' => 'Стопка за стопкой, за стопкой',
            'steam_icon' => $iconPath,
            'steam_icon_gray' => $iconPath,
        ]);
        Storage::disk('public')->assertExists($iconPath);
        $this->assertSame(1, Achievement::query()->where('game_id', $game->id)->count());

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), 'IPlayerService/GetGameAchievements/v1/')
                && str_contains($request->url(), 'appid=3010850')
                && str_contains($request->url(), 'language=russian');
        });
        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/3010850/ff9f928e37583a0eb0d02095756f2b5508aa0499.jpg';
        });
    }

    public function test_reimport_updates_russian_details_and_player_progress(): void
    {
        config()->set('steam_web_api.key', 'test-steam-key');
        config()->set('steam_web_api.base_url', 'https://api.steampowered.com');
        config()->set('steam_web_api.retries', 1);
        config()->set('steam_web_api.retry_sleep_ms', 0);

        SteamUser::factory()->create([
            'user_id' => $this->user->id,
            'steam_id' => '76561197997038451',
        ]);
        $game = Game::factory()->create([
            'steam_id' => 220,
            'name' => 'Old name',
            'developer' => null,
            'publisher' => null,
            'air_date' => null,
        ]);
        $achievement = Achievement::factory()->create([
            'game_id' => $game->id,
            'steam_internal_name' => 'Spend_Energy',
            'steam_min_progress_int' => 0,
            'steam_max_progress_int' => 3,
        ]);
        PlayerAchievement::factory()->create([
            'user_id' => $this->user->id,
            'achievement_id' => $achievement->id,
            'achieved' => false,
            'unlock_time' => null,
            'stat_value' => 1,
        ]);

        Http::fake([
            'https://store.steampowered.com/app/220*' => Http::response($this->russianStoreHtml(), 200),
            'https://shared.akamai.steamstatic.com/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
            'https://api.steampowered.com/IPlayerService/GetGameAchievements/v1/*' => Http::response([
                'response' => ['achievements' => []],
            ], 200),
            'https://api.steampowered.com/ISteamUserStats/GetPlayerAchievements/v0001/*' => Http::response([
                'playerstats' => [
                    'steamID' => '76561197997038451',
                    'gameName' => 'Half-Life 2',
                    'success' => true,
                    'achievements' => [[
                        'apiname' => 'Spend_Energy',
                        'achieved' => 1,
                        'unlocktime' => 1792241916,
                    ]],
                ],
            ], 200),
            'https://api.steampowered.com/ISteamUserStats/GetUserStatsForGame/v0002/*' => Http::response([
                'playerstats' => [
                    'stats' => [[
                        'name' => 'STAT_Spend_Energy',
                        'value' => 2,
                    ]],
                ],
            ], 200),
        ]);

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/games/imports', ['steam_id' => 220])
            ->assertCreated()
            ->assertJsonPath('data.attributes.was_created', false)
            ->assertJsonPath('data.meta.after.air_date', '2004-11-16')
            ->assertJsonPath('data.meta.after.developer', 'Valve')
            ->assertJsonPath('data.meta.after.publisher', 'Valve')
            ->assertJsonPath('data.meta.player_achievements.imported', true)
            ->assertJsonPath('data.meta.player_achievements.updated', 1);

        $this->assertDatabaseHas('games', [
            'id' => $game->id,
            'name' => 'Half-Life 2',
            'air_date' => '2004-11-16',
            'developer' => 'Valve',
            'publisher' => 'Valve',
        ]);

        $player = PlayerAchievement::query()
            ->where('user_id', $this->user->id)
            ->where('achievement_id', $achievement->id)
            ->first();
        $this->assertNotNull($player);
        $this->assertTrue($player->achieved);
        $this->assertSame(2, $player->stat_value);
        $this->assertNotNull($player->unlock_time);
    }

    private function russianStoreHtml(): string
    {
        return <<<'HTML'
            <div class="apphub_AppName">Half-Life 2</div>
            <img class="game_header_image_full" src="https://shared.akamai.steamstatic.com/store_item_assets/steam/apps/220/header.jpg">
            <div class="release_date">
                <div class="subtitle column">Дата выхода:</div>
                <div class="date">16 ноя. 2004 г.</div>
            </div>
            <div class="dev_row">
                <div class="subtitle column">Разработчик:</div>
                <div class="summary column"><a>Valve</a></div>
            </div>
            <div class="dev_row">
                <div class="subtitle column">Издатель:</div>
                <div class="summary column"><a>Valve</a></div>
            </div>
        HTML;
    }

    private function storeHtml(string $name, string $date): string
    {
        return <<<HTML
            <div class="apphub_AppName">{$name}</div>
            <div class="game_description_snippet">A brutal exploration and survival game.</div>
            <img class="game_header_image_full" src="https://shared.akamai.steamstatic.com/store_item_assets/steam/apps/892970/header.jpg">
            <div class="release_date"><div class="date">{$date}</div></div>
            <div class="dev_row">
                <div class="subtitle column">Developer:</div>
                <div class="summary column"><a>Iron Gate AB</a></div>
            </div>
            <div class="dev_row">
                <div class="subtitle column">Publisher:</div>
                <div class="summary column"><a>Coffee Stain Publishing</a></div>
            </div>
        HTML;
    }
}
