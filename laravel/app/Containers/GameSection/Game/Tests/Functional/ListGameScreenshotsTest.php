<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GallerySection\Album\Models\Album;
use App\Containers\GallerySection\Image\Models\Image;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class ListGameScreenshotsTest extends TestCase
{
    use RefreshDatabase;

    private string $libraryRoot;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->libraryRoot = storage_path('framework/testing/steam-screenshots-'.uniqid());
        File::ensureDirectoryExists($this->libraryRoot);
        config()->set('filesystems.disks.steam_screenshots.root', $this->libraryRoot);
        config()->set('steam_screenshots.disk', 'steam_screenshots');
        config()->set('steam_screenshots.root_folder', 'D:\\Steam\\userdata\\36772723\\760\\remote');
        config()->set('image.windows.libraries', [[
            'key' => 'steam_screenshots',
            'label' => 'Steam screenshots',
            'disk' => 'steam_screenshots',
            'root_folder' => 'D:\\Steam\\userdata\\36772723\\760\\remote',
        ]]);
        Storage::forgetDisk('steam_screenshots');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->libraryRoot);
        parent::tearDown();
    }

    public function test_guest_cannot_list_screenshots(): void
    {
        $game = Game::factory()->create(['steam_id' => 220]);

        $this->getJson('/api/v1/games/'.$game->id.'/screenshots')->assertUnauthorized();
    }

    public function test_lists_screenshots_and_streams_the_thumbnail(): void
    {
        $game = Game::factory()->create(['steam_id' => 220]);
        $directory = $this->libraryRoot.'/Steam/userdata/36772723/760/remote/220/screenshots';
        File::ensureDirectoryExists($directory.'/thumbnails');
        File::put($directory.'/older.jpg', 'full-older');
        File::put($directory.'/newer.jpg', 'full-newer');
        File::put($directory.'/thumbnails/newer.jpg', 'thumb-newer');
        File::put($directory.'/notes.txt', 'not-an-image');
        touch($directory.'/older.jpg', 1_700_000_000);
        touch($directory.'/newer.jpg', 1_700_000_100);

        $response = $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/games/'.$game->id.'/screenshots');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'newer.jpg')
            ->assertJsonPath('data.1.name', 'older.jpg')
            ->assertJsonPath('meta.album_id', null);

        $this->assertStringContainsString(
            '/api/v1/games/'.$game->id.'/screenshots/newer.jpg',
            (string) $response->json('data.0.url'),
        );
        $this->assertStringContainsString('thumb=1', (string) $response->json('data.0.thumb_url'));

        $thumb = $this->actingAs($this->user, 'api')
            ->get('/api/v1/games/'.$game->id.'/screenshots/newer.jpg?thumb=1');
        $thumb->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->assertSame('thumb-newer', $this->responseBody($thumb));

        $full = $this->actingAs($this->user, 'api')
            ->get('/api/v1/games/'.$game->id.'/screenshots/older.jpg?thumb=1');
        $full->assertOk();
        $this->assertSame('full-older', $this->responseBody($full));
    }

    public function test_missing_folder_and_game_without_steam_id_return_an_empty_list(): void
    {
        $missing = Game::factory()->create(['steam_id' => 999999]);
        $local = Game::factory()->create(['steam_id' => null]);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/games/'.$missing->id.'/screenshots')
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/games/'.$local->id.'/screenshots')
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_screenshot_filename_cannot_escape_the_folder(): void
    {
        $game = Game::factory()->create(['steam_id' => 220]);
        File::put($this->libraryRoot.'/secret.jpg', 'secret');

        $this->actingAs($this->user, 'api')
            ->get('/api/v1/games/'.$game->id.'/screenshots/'.rawurlencode('../secret.jpg'))
            ->assertNotFound();
    }

    public function test_creates_gallery_album_from_the_screenshot_folder(): void
    {
        Queue::fake();
        $game = Game::factory()->create(['steam_id' => 220, 'name' => 'Half-Life 2']);
        $directory = $this->libraryRoot.'/Steam/userdata/36772723/760/remote/220/screenshots';
        File::ensureDirectoryExists($directory.'/thumbnails');
        File::put($directory.'/shot.jpg', 'full');
        File::put($directory.'/thumbnails/shot.jpg', 'thumb');

        $response = $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/games/'.$game->id.'/screenshots/album');

        $response->assertCreated()
            ->assertJsonPath('data.attributes.name', 'Half-Life 2');

        $album = Album::query()->where('name', 'Half-Life 2')->firstOrFail();
        $this->assertSame(
            'D:\\Steam\\userdata\\36772723\\760\\remote\\220\\screenshots',
            $album->description,
        );
        $this->assertDatabaseHas('gallery_images', [
            'user_id' => $this->user->id,
            'source' => 'windows',
            'external_url' => 'D:\\Steam\\userdata\\36772723\\760\\remote\\220\\screenshots\\shot.jpg',
        ]);
        $this->assertTrue(
            Image::query()->where('external_url', 'like', '%shot.jpg')->firstOrFail()->albums()->whereKey($album->id)->exists()
        );

        $this->actingAs($this->user, 'api')
            ->postJson('/api/v1/games/'.$game->id.'/screenshots/album')
            ->assertOk()
            ->assertJsonPath('data.id', (string) $album->id);

        $this->assertSame(1, Album::query()->where('name', 'Half-Life 2')->count());
        $this->assertSame(1, Image::query()->count());

        $this->actingAs($this->user, 'api')
            ->getJson('/api/v1/games/'.$game->id.'/screenshots')
            ->assertOk()
            ->assertJsonPath('meta.album_id', (string) $album->id)
            ->assertJsonPath('data.0.taken_at', null);
    }

    public function test_reads_capture_date_from_the_filename(): void
    {
        $game = Game::factory()->create(['steam_id' => 220]);
        $directory = $this->libraryRoot.'/Steam/userdata/36772723/760/remote/220/screenshots';
        File::ensureDirectoryExists($directory);
        File::put($directory.'/20210820215810_1.jpg', 'compact');
        File::put($directory.'/2015-02-20_00001.jpg', 'dashed');

        $rows = collect($this->actingAs($this->user, 'api')
            ->getJson('/api/v1/games/'.$game->id.'/screenshots')
            ->assertOk()
            ->json('data'))->keyBy('name');

        $this->assertSame('2021-08-20 21:58:10', $rows['20210820215810_1.jpg']['taken_at']);
        $this->assertSame('2015-02-20', $rows['2015-02-20_00001.jpg']['taken_at']);
    }

    private function responseBody(TestResponse $response): string
    {
        $base = $response->baseResponse;
        if ($base instanceof BinaryFileResponse) {
            ob_start();
            $base->sendContent();

            return (string) ob_get_clean();
        }

        return $response->streamedContent();
    }
}
