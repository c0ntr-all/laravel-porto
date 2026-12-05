<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\Tests\Unit;

use App\Containers\GameSection\Game\Data\DTO\GameUpdateData;
use App\Containers\GameSection\Game\Data\Repositories\GameRepository;
use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\Game\Support\GameImagePath;
use App\Containers\GameSection\Game\Tasks\PersistExistingGameImagesTask;
use App\Containers\GameSection\Game\Tasks\PersistGameImageTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PersistGameImageTaskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_downloads_remote_img_and_stores_relative_path(): void
    {
        $game = Game::factory()->create([
            'img' => 'https://cdn.example.com/header.jpg',
        ]);

        Http::fake([
            'https://cdn.example.com/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $updated = app(PersistGameImageTask::class)->run($game);

        $this->assertSame('games/'.$game->id.'/header.jpg', $updated->img);
        Storage::disk('public')->assertExists($updated->img);
        $this->assertSame('jpeg-bytes', Storage::disk('public')->get((string) $updated->img));
    }

    public function test_leaves_local_and_empty_img_untouched(): void
    {
        Http::fake();

        $local = Game::factory()->create(['img' => 'games/1/header.jpg']);
        $empty = Game::factory()->create(['img' => null]);

        $this->assertSame('games/1/header.jpg', app(PersistGameImageTask::class)->run($local)->img);
        $this->assertNull(app(PersistGameImageTask::class)->run($empty)->img);
        Http::assertNothingSent();
    }

    public function test_backfill_saves_remote_images_and_continues_after_failure(): void
    {
        $remote = Game::factory()->create([
            'img' => 'https://cdn.example.com/ok.jpg',
        ]);
        $broken = Game::factory()->create([
            'img' => 'https://cdn.example.com/broken.jpg',
        ]);
        $local = Game::factory()->create([
            'img' => 'games/9/header.jpg',
        ]);
        Game::factory()->create(['img' => null]);

        Http::fake([
            'https://cdn.example.com/ok.jpg' => Http::response('ok', 200, ['Content-Type' => 'image/jpeg']),
            'https://cdn.example.com/broken.jpg' => Http::response('nope', 500),
        ]);

        $stats = app(PersistExistingGameImagesTask::class)->run();

        $remote->refresh();
        $broken->refresh();
        $local->refresh();

        $this->assertSame('games/'.$remote->id.'/header.jpg', $remote->img);
        Storage::disk('public')->assertExists($remote->img);
        $this->assertSame('https://cdn.example.com/broken.jpg', $broken->img);
        $this->assertSame('games/9/header.jpg', $local->img);
        $this->assertSame(2, $stats['processed']);
        $this->assertSame(1, $stats['saved']);
        $this->assertSame(1, $stats['failed']);
        $this->assertSame(1, $stats['skipped']);
    }

    public function test_public_storage_url_is_stored_as_relative_path(): void
    {
        $this->assertSame(
            'games/5/header.jpg',
            GameImagePath::storedPath('http://localhost/storage/games/5/header.jpg'),
        );
        $this->assertSame(
            'https://shared.akamai.steamstatic.com/header.jpg',
            GameImagePath::storedPath('https://shared.akamai.steamstatic.com/header.jpg'),
        );

        $game = Game::factory()->create(['img' => 'games/5/header.jpg']);

        app(GameRepository::class)->update($game, GameUpdateData::from([
            'img' => 'http://localhost/storage/games/5/header.jpg',
        ]));

        $this->assertSame('games/5/header.jpg', $game->refresh()->img);
    }

    public function test_failed_download_does_not_replace_img(): void
    {
        $game = Game::factory()->create([
            'img' => 'https://cdn.example.com/missing.jpg',
        ]);

        Http::fake([
            'https://cdn.example.com/*' => Http::response('nope', 404),
        ]);

        try {
            app(PersistGameImageTask::class)->run($game);
            $this->fail('Expected the remote image download to fail.');
        } catch (RuntimeException) {
            $game->refresh();
            $this->assertSame('https://cdn.example.com/missing.jpg', $game->img);
        }
    }
}
