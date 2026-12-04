<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Upload\Tests\Unit;

use App\Containers\AppSection\User\Models\User;
use App\Containers\MusicSection\Album\Models\Album;
use App\Containers\MusicSection\Album\Tasks\RelocateAlbumFolderTask;
use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\Artist\Tasks\RelocateArtistFolderTask;
use App\Containers\MusicSection\Track\Models\Track;
use App\Containers\MusicSection\Track\Tasks\RelocateTrackFolderTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RelocateMusicFolderTest extends TestCase
{
    use RefreshDatabase;

    private string $libraryRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->libraryRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'music-library-' . uniqid('', true);
        mkdir($this->libraryRoot, 0777, true);

        config([
            'filesystems.disks.windows_f.root' => $this->libraryRoot,
            'music_upload.disk' => 'windows_f',
            'music_upload.drive' => 'F',
            'music_upload.root_path' => 'F:\\Music',
        ]);
        Storage::forgetDisk('windows_f');
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->libraryRoot);
        parent::tearDown();
    }

    public function test_track_folder_change_keeps_the_file_name(): void
    {
        $this->makeDirectory('Music/Metallica/Kill Em All');
        $this->makeDirectory('Music/Metallica/Moved');
        $this->putFile('Music/Metallica/Moved/01.mp3');

        $track = $this->makeTrack(
            $this->makeAlbum('Kill Em All', 'F:\\Music\\Metallica\\Kill Em All'),
            'Battery',
            'F:\\Music\\Metallica\\Kill Em All\\01.mp3'
        );

        app(RelocateTrackFolderTask::class)->run($track, 'F:\\Music\\Metallica\\Moved');

        $this->assertSame('F:\\Music\\Metallica\\Moved\\01.mp3', $track->refresh()->path);
    }

    public function test_track_folder_change_rejects_a_missing_file(): void
    {
        $this->makeDirectory('Music/Metallica/Missing');
        $track = $this->makeTrack(
            $this->makeAlbum('Kill Em All', 'F:\\Music\\Metallica\\Kill Em All'),
            'Battery',
            'F:\\Music\\Metallica\\Kill Em All\\01.mp3'
        );

        $this->expectException(ValidationException::class);

        app(RelocateTrackFolderTask::class)->run($track, 'F:\\Music\\Metallica\\Missing');
    }

    public function test_album_folder_change_rewrites_every_track(): void
    {
        $this->makeDirectory('Music/Metallica/Ride The Lightning');
        $album = $this->makeAlbum('Kill Em All', 'F:\\Music\\Metallica\\Kill Em All');
        $nested = $this->makeTrack($album, 'Battery', 'F:\\Music\\Metallica\\Kill Em All\\CD2\\02.mp3');
        $root = $this->makeTrack($album, 'Hit The Lights', 'F:\\Music\\Metallica\\Kill Em All\\01.mp3');
        $outside = $this->makeTrack($album, 'Bonus', 'F:\\Music\\Other\\bonus.mp3');

        app(RelocateAlbumFolderTask::class)->run($album, 'F:\\Music\\Metallica\\Ride The Lightning');

        $this->assertSame('F:\\Music\\Metallica\\Ride The Lightning', $album->refresh()->path);
        $this->assertSame('F:\\Music\\Metallica\\Ride The Lightning\\CD2\\02.mp3', $nested->refresh()->path);
        $this->assertSame('F:\\Music\\Metallica\\Ride The Lightning\\01.mp3', $root->refresh()->path);
        $this->assertSame('F:\\Music\\Metallica\\Ride The Lightning\\bonus.mp3', $outside->refresh()->path);
    }

    public function test_artist_folder_change_rewrites_albums_and_tracks_inside_it(): void
    {
        $this->makeDirectory('Music/Metal/Kill Em All/CD2');
        $user = User::factory()->create();
        $artist = Artist::query()->create([
            'user_id' => $user->id,
            'name' => 'Metallica',
            'path' => 'F:\\Music\\Metallica',
        ]);
        $album = $this->makeAlbum('Kill Em All', 'F:\\Music\\Metallica\\Kill Em All');
        $album->artists()->attach($artist->id);
        $nested = $this->makeTrack($album, 'Battery', 'F:\\Music\\Metallica\\Kill Em All\\CD2\\02.mp3');
        $nested->artists()->attach($artist->id, ['is_author' => true, 'role' => 'primary']);
        $outsideAlbum = $this->makeAlbum('Collaboration', 'F:\\Music\\Other\\Collaboration');
        $outsideAlbum->artists()->attach($artist->id);
        $outside = $this->makeTrack($outsideAlbum, 'Feat', 'F:\\Music\\Other\\Collaboration\\feat.mp3');
        $outside->artists()->attach($artist->id, ['is_author' => false, 'role' => 'featured']);

        app(RelocateArtistFolderTask::class)->run($artist, 'F:\\Music\\Metal');

        $this->assertSame('F:\\Music\\Metal', $artist->refresh()->path);
        $this->assertSame('F:\\Music\\Metal\\Kill Em All', $album->refresh()->path);
        $this->assertSame('F:\\Music\\Metal\\Kill Em All\\CD2\\02.mp3', $nested->refresh()->path);
        $this->assertSame('F:\\Music\\Other\\Collaboration', $outsideAlbum->refresh()->path);
        $this->assertSame('F:\\Music\\Other\\Collaboration\\feat.mp3', $outside->refresh()->path);
    }

    private function makeAlbum(string $name, string $path): Album
    {
        return Album::query()->create([
            'name' => $name,
            'path' => $path,
            'album_type_id' => 1,
        ]);
    }

    private function makeTrack(Album $album, string $name, string $path): Track
    {
        return Track::query()->create([
            'album_id' => $album->id,
            'name' => $name,
            'number' => 1,
            'path' => $path,
        ]);
    }

    private function makeDirectory(string $relative): void
    {
        $path = $this->libraryRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_dir($path)) {
            mkdir($path, 0777, true);
        }
    }

    private function putFile(string $relative): void
    {
        $path = $this->libraryRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $this->makeDirectory(dirname(str_replace('\\', '/', $relative)) === '.' ? '' : dirname(str_replace('\\', '/', $relative)));
        file_put_contents($path, 'bytes');
    }

    private function deleteDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }
}
