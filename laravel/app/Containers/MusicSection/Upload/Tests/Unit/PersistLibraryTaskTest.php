<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Upload\Tests\Unit;

use App\Containers\AppSection\User\Models\User;
use App\Containers\MusicSection\Album\Models\Album;
use App\Containers\MusicSection\Album\Tasks\UploadAlbumCoverTask;
use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\Artist\Tasks\UploadArtistCoverTask;
use App\Containers\MusicSection\Upload\Data\DTO\ParsedTrackDto;
use App\Containers\MusicSection\Upload\Enums\UploadStatusEnum;
use App\Containers\MusicSection\Upload\Enums\UploadTrackStatusEnum;
use App\Containers\MusicSection\Upload\Models\MusicUpload;
use App\Containers\MusicSection\Upload\Tasks\PersistLibraryTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PersistLibraryTaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_catalog_records_on_first_import(): void
    {
        Event::fake();

        $user = User::factory()->create();
        $upload = $this->makeSession($user);
        $tree = $this->makeTree();

        $counters = app(PersistLibraryTask::class)->run($upload, $tree, $user->id);

        $this->assertSame(1, $counters['artists_created']);
        $this->assertSame(1, $counters['albums_created']);
        $this->assertSame(1, $counters['tracks_created']);
        $this->assertSame(0, $counters['tracks_skipped']);

        $this->assertDatabaseCount('music_artists', 1);
        $this->assertDatabaseCount('music_albums', 1);
        $this->assertDatabaseCount('music_tracks', 1);
        $this->assertDatabaseHas('music_artists', [
            'name' => 'Metallica',
            'path' => 'F:\\Music\\Metallica',
        ]);
        $this->assertDatabaseHas('music_tracks', [
            'name' => 'Enter Sandman',
            'path' => 'F:\\Music\\Metallica\\Metallica\\01. Enter Sandman.mp3',
        ]);
        $this->assertDatabaseHas('music_upload_tracks', [
            'upload_id' => $upload->id,
            'status' => UploadTrackStatusEnum::Created->value,
        ]);

        $upload->refresh();
        $this->assertEquals(['Metallica'], $upload->artists()->pluck('name')->all());
        $this->assertEquals(['Metallica'], $upload->albums()->pluck('name')->all());
        $this->assertDatabaseCount('music_upload_artist', 1);
        $this->assertDatabaseCount('music_upload_album', 1);
        $this->assertDatabaseHas('music_upload_tracks', [
            'upload_id' => $upload->id,
            'status' => UploadTrackStatusEnum::Created->value,
            'album_id' => $upload->albums()->first()?->id,
            'artist_id' => $upload->artists()->first()?->id,
            'artist_name' => 'Metallica',
            'album_name' => 'Metallica',
            'track_name' => 'Enter Sandman',
        ]);
        $this->assertSame('Metallica', $upload->artist_name);
        $this->assertEquals([
            ['id' => (int) $upload->artists()->first()->id, 'name' => 'Metallica'],
        ], $upload->importedArtists());
    }

    public function test_it_freezes_imported_names_when_catalog_records_are_renamed(): void
    {
        Event::fake();

        $user = User::factory()->create();
        $upload = $this->makeSession($user, 'F:\\Music\\Metalica');
        $tree = $this->makeTree();
        $tree['name'] = 'Metalica';
        $tree['path'] = 'F:\\Music\\Metalica';
        $tree['albums'][0]['name'] = 'Black Albumn';
        $tree['albums'][0]['path'] = 'F:\\Music\\Metalica\\Black Albumn';
        $tree['albums'][0]['artists'] = ['Metalica'];
        $tree['albums'][0]['tracks'] = [
            $this->makeTrackDto(
                title: 'Entrer Sandman',
                album: 'Black Albumn',
                artist: 'Metalica',
                windowsPath: 'F:\\Music\\Metalica\\Black Albumn\\01. Entrer Sandman.mp3',
                albumPath: 'F:\\Music\\Metalica\\Black Albumn',
                number: 1,
            ),
        ];

        app(PersistLibraryTask::class)->run($upload, $tree, $user->id);

        $artist = \App\Containers\MusicSection\Artist\Models\Artist::query()->first();
        $album = Album::query()->first();
        $track = \App\Containers\MusicSection\Track\Models\Track::query()->first();
        $this->assertNotNull($artist);
        $this->assertNotNull($album);
        $this->assertNotNull($track);

        $artist->update(['name' => 'Metallica']);
        $album->update(['name' => 'Metallica']);
        $track->update(['name' => 'Enter Sandman']);

        $upload->refresh();
        $log = $upload->tracks()->first();

        $this->assertSame('Metalica', $upload->artist_name);
        $this->assertSame([['id' => $artist->id, 'name' => 'Metalica']], $upload->importedArtists());
        $this->assertSame('Metalica', $log?->artist_name);
        $this->assertSame('Black Albumn', $log?->album_name);
        $this->assertSame('Entrer Sandman', $log?->track_name);
        $this->assertSame('Metallica', $artist->fresh()->name);
        $this->assertSame('Metallica', $album->fresh()->name);
        $this->assertSame('Enter Sandman', $track->fresh()->name);
    }

    public function test_it_skips_unchanged_tracks_on_reimport(): void
    {
        Event::fake();

        $user = User::factory()->create();
        $first = $this->makeSession($user);
        $tree = $this->makeTree();

        app(PersistLibraryTask::class)->run($first, $tree, $user->id);

        $second = $this->makeSession($user);
        $counters = app(PersistLibraryTask::class)->run($second, $tree, $user->id);

        $this->assertSame(0, $counters['artists_created']);
        $this->assertSame(0, $counters['albums_created']);
        $this->assertSame(0, $counters['tracks_created']);
        $this->assertSame(1, $counters['tracks_skipped']);

        $this->assertDatabaseCount('music_artists', 1);
        $this->assertDatabaseCount('music_albums', 1);
        $this->assertDatabaseCount('music_tracks', 1);
        $this->assertDatabaseHas('music_upload_tracks', [
            'upload_id' => $second->id,
            'status' => UploadTrackStatusEnum::Skipped->value,
        ]);
    }

    public function test_it_updates_track_when_metadata_changes(): void
    {
        Event::fake();

        $user = User::factory()->create();
        $first = $this->makeSession($user);
        app(PersistLibraryTask::class)->run($first, $this->makeTree(), $user->id);

        $changed = $this->makeTree(title: 'Enter Sandman (Remastered)');
        $second = $this->makeSession($user);
        $counters = app(PersistLibraryTask::class)->run($second, $changed, $user->id);

        $this->assertSame(1, $counters['tracks_updated']);
        $this->assertSame(0, $counters['tracks_created']);
        $this->assertDatabaseCount('music_tracks', 1);
        $this->assertDatabaseHas('music_tracks', ['name' => 'Enter Sandman (Remastered)']);
        $this->assertDatabaseHas('music_upload_tracks', [
            'upload_id' => $second->id,
            'status' => UploadTrackStatusEnum::Updated->value,
        ]);
    }

    public function test_it_creates_two_artists_for_a_split_album(): void
    {
        Event::fake();

        $user = User::factory()->create();
        $upload = $this->makeSession($user, 'F:\\Music\\In Tongues We Speak');
        $splitTypeId = (int) \App\Containers\MusicSection\Album\Models\AlbumType::query()
            ->where('slug', 'split')
            ->value('id');

        $tree = [
            'name' => 'In Tongues We Speak',
            'path' => 'F:\\Music\\In Tongues We Speak',
            'albums' => [[
                'name' => 'In Tongues We Speak',
                'date' => '1997-01-01',
                'path' => 'F:\\Music\\In Tongues We Speak',
                'album_type_id' => $splitTypeId ?: 1,
                'original_album' => null,
                'attributes' => null,
                'image' => null,
                'artists' => ['Napalm Death', 'Coalesce'],
                'tracks' => [
                    $this->makeTrackDto(
                        title: 'Food Chain',
                        album: 'In Tongues We Speak',
                        artist: 'Napalm Death',
                        windowsPath: 'F:\\Music\\In Tongues We Speak\\01. Food Chain.mp3',
                        albumPath: 'F:\\Music\\In Tongues We Speak',
                        number: 1,
                    ),
                    $this->makeTrackDto(
                        title: 'A New Language',
                        album: 'In Tongues We Speak',
                        artist: 'Coalesce',
                        windowsPath: 'F:\\Music\\In Tongues We Speak\\02. A New Language.mp3',
                        albumPath: 'F:\\Music\\In Tongues We Speak',
                        number: 2,
                    ),
                ],
            ]],
        ];

        $counters = app(PersistLibraryTask::class)->run($upload, $tree, $user->id);

        $this->assertSame(2, $counters['artists_created']);
        $this->assertSame(1, $counters['albums_created']);
        $this->assertSame(2, $counters['tracks_created']);
        $this->assertDatabaseCount('music_artists', 2);
        $this->assertDatabaseMissing('music_artists', ['name' => 'In Tongues We Speak']);
        $this->assertDatabaseHas('music_artists', ['name' => 'Napalm Death']);
        $this->assertDatabaseHas('music_artists', ['name' => 'Coalesce']);

        $album = \App\Containers\MusicSection\Album\Models\Album::query()->first();
        $this->assertNotNull($album);
        $this->assertEqualsCanonicalizing(
            ['Napalm Death', 'Coalesce'],
            $album->artists()->get()->pluck('name')->all(),
        );

        $napalmTrack = \App\Containers\MusicSection\Track\Models\Track::query()->where('name', 'Food Chain')->first();
        $coalesceTrack = \App\Containers\MusicSection\Track\Models\Track::query()->where('name', 'A New Language')->first();
        $this->assertEquals(['Napalm Death'], $napalmTrack?->artists()->get()->pluck('name')->all());
        $this->assertEquals(['Coalesce'], $coalesceTrack?->artists()->get()->pluck('name')->all());
        $this->assertSame('primary', $napalmTrack?->artists()->first()?->pivot->role);
        $this->assertSame('primary', $coalesceTrack?->artists()->first()?->pivot->role);

        $upload->refresh();
        $this->assertEqualsCanonicalizing(
            ['Napalm Death', 'Coalesce'],
            $upload->artists()->pluck('name')->all(),
        );
        $this->assertEquals(['In Tongues We Speak'], $upload->albums()->pluck('name')->all());
        $this->assertDatabaseCount('music_upload_artist', 2);
        $this->assertDatabaseCount('music_upload_album', 1);
    }

    public function test_it_links_a_remaster_as_a_version_of_the_original_album(): void
    {
        Event::fake();

        $user = User::factory()->create();
        $upload = $this->makeSession($user);
        $tree = [
            'name' => 'Metallica',
            'path' => 'F:\\Music\\Metallica',
            'albums' => [
                [
                    'name' => 'Master Of Puppets',
                    'date' => '2017-01-01',
                    'path' => 'F:\\Music\\Metallica\\Master Of Puppets Remastered',
                    'album_type_id' => 1,
                    'original_album' => 'Master Of Puppets',
                    'edition' => 'Remastered',
                    'attributes' => 'Remastered',
                    'image' => null,
                    'artists' => ['Metallica'],
                    'tracks' => [
                        $this->makeTrackDto(
                            title: 'Battery',
                            album: 'Master Of Puppets (Remastered)',
                            artist: 'Metallica',
                            windowsPath: 'F:\\Music\\Metallica\\Master Of Puppets Remastered\\01. Battery.mp3',
                            albumPath: 'F:\\Music\\Metallica\\Master Of Puppets Remastered',
                            number: 1,
                        ),
                    ],
                ],
                [
                    'name' => 'Master Of Puppets',
                    'date' => '1986-03-03',
                    'path' => 'F:\\Music\\Metallica\\Master Of Puppets',
                    'album_type_id' => 1,
                    'original_album' => null,
                    'attributes' => null,
                    'image' => null,
                    'artists' => ['Metallica'],
                    'tracks' => [
                        $this->makeTrackDto(
                            title: 'Battery',
                            album: 'Master Of Puppets',
                            artist: 'Metallica',
                            windowsPath: 'F:\\Music\\Metallica\\Master Of Puppets\\01. Battery.mp3',
                            albumPath: 'F:\\Music\\Metallica\\Master Of Puppets',
                            number: 1,
                        ),
                    ],
                ],
            ],
        ];

        app(PersistLibraryTask::class)->run($upload, $tree, $user->id);

        $original = Album::query()->where('path', 'F:\\Music\\Metallica\\Master Of Puppets')->first();
        $remaster = Album::query()->where('path', 'F:\\Music\\Metallica\\Master Of Puppets Remastered')->first();

        $this->assertNotNull($original);
        $this->assertNotNull($remaster);
        $this->assertSame('Master Of Puppets', $remaster->name);
        $this->assertSame($original->id, $remaster->parent_id);
        $this->assertSame('Remastered', $remaster->edition);
        $this->assertCount(1, $original->versions);
    }

    public function test_it_links_an_edition_imported_before_the_original_album(): void
    {
        Event::fake();

        $user = User::factory()->create();
        $digipackUpload = $this->makeSession($user);
        $originalUpload = $this->makeSession($user, 'F:\\Music\\Metallica-2');

        app(PersistLibraryTask::class)->run($digipackUpload, [
            'name' => 'Metallica',
            'path' => 'F:\\Music\\Metallica',
            'albums' => [[
                'name' => 'Master Of Puppets',
                'date' => '2017-01-01',
                'path' => 'F:\\Music\\Metallica\\Master Of Puppets Limited Digipack',
                'album_type_id' => 1,
                'original_album' => 'Master Of Puppets',
                'edition' => 'Limited Digipack Edition',
                'image' => null,
                'artists' => ['Metallica'],
                'tracks' => [
                    $this->makeTrackDto(
                        title: 'Battery',
                        album: 'Master Of Puppets',
                        artist: 'Metallica',
                        windowsPath: 'F:\\Music\\Metallica\\Master Of Puppets Limited Digipack\\01. Battery.mp3',
                        albumPath: 'F:\\Music\\Metallica\\Master Of Puppets Limited Digipack',
                        number: 1,
                    ),
                ],
            ]],
        ], $user->id);

        $orphan = Album::query()->where('edition', 'Limited Digipack Edition')->first();
        $this->assertNotNull($orphan);
        $this->assertNull($orphan->parent_id);

        app(PersistLibraryTask::class)->run($originalUpload, [
            'name' => 'Metallica',
            'path' => 'F:\\Music\\Metallica',
            'albums' => [[
                'name' => 'Master Of Puppets',
                'date' => '1986-03-03',
                'path' => 'F:\\Music\\Metallica\\Master Of Puppets',
                'album_type_id' => 1,
                'original_album' => null,
                'edition' => null,
                'image' => null,
                'artists' => ['Metallica'],
                'tracks' => [
                    $this->makeTrackDto(
                        title: 'Battery',
                        album: 'Master Of Puppets',
                        artist: 'Metallica',
                        windowsPath: 'F:\\Music\\Metallica\\Master Of Puppets\\01. Battery.mp3',
                        albumPath: 'F:\\Music\\Metallica\\Master Of Puppets',
                        number: 1,
                    ),
                ],
            ]],
        ], $user->id);

        $original = Album::query()->whereNull('edition')->where('name', 'Master Of Puppets')->first();
        $this->assertNotNull($original);
        $this->assertSame($original->id, $orphan->fresh()->parent_id);
    }

    public function test_it_creates_discs_and_stores_track_credits(): void
    {
        Event::fake();

        $user = User::factory()->create();
        $upload = $this->makeSession($user);
        $tree = [
            'name' => 'Guns N\' Roses',
            'path' => 'F:\\Music\\GNR',
            'albums' => [[
                'name' => 'Use Your Illusion',
                'date' => '1991-01-01',
                'path' => 'F:\\Music\\GNR\\Illusion',
                'album_type_id' => 1,
                'original_album' => null,
                'edition' => null,
                'image' => null,
                'artists' => ['Guns N\' Roses'],
                'tracks' => [
                    $this->makeTrackDto(
                        title: 'Right Next Door To Hell',
                        album: 'Use Your Illusion',
                        artist: 'Guns N\' Roses',
                        windowsPath: 'F:\\Music\\GNR\\Illusion\\CD1\\01.mp3',
                        albumPath: 'F:\\Music\\GNR\\Illusion',
                        number: 1,
                        discNumber: 1,
                        credits: 'feat. Axl',
                    ),
                    $this->makeTrackDto(
                        title: 'Civil War',
                        album: 'Use Your Illusion',
                        artist: 'Guns N\' Roses',
                        windowsPath: 'F:\\Music\\GNR\\Illusion\\CD2\\01.mp3',
                        albumPath: 'F:\\Music\\GNR\\Illusion',
                        number: 1,
                        discNumber: 2,
                        credits: 'prod. Bob',
                    ),
                ],
            ]],
        ];

        app(PersistLibraryTask::class)->run($upload, $tree, $user->id);

        $album = Album::query()->where('name', 'Use Your Illusion')->first();
        $this->assertNotNull($album);
        $this->assertSame(2, $album->discs()->count());
        $this->assertDatabaseHas('music_tracks', [
            'name' => 'Right Next Door To Hell',
            'credits' => 'feat. Axl',
            'cd' => '1',
        ]);
        $this->assertDatabaseHas('music_tracks', [
            'name' => 'Civil War',
            'credits' => 'prod. Bob',
            'cd' => '2',
        ]);
        $this->assertNotNull(
            \App\Containers\MusicSection\Track\Models\Track::query()->where('name', 'Civil War')->first()?->disc_id,
        );
    }

    public function test_it_attaches_a_second_disc_folder_to_the_same_album(): void
    {
        Event::fake();

        $user = User::factory()->create();
        $first = $this->makeSession($user, 'F:\\Music\\GNR');

        app(PersistLibraryTask::class)->run($first, [
            'name' => 'Guns N\' Roses',
            'path' => 'F:\\Music\\GNR',
            'albums' => [[
                'name' => 'Use Your Illusion',
                'date' => '1991-01-01',
                'path' => 'F:\\Music\\GNR\\Illusion (CD1)',
                'album_type_id' => 1,
                'original_album' => null,
                'edition' => null,
                'image' => null,
                'artists' => ['Guns N\' Roses'],
                'tracks' => [
                    $this->makeTrackDto(
                        title: 'Right Next Door To Hell',
                        album: 'Use Your Illusion',
                        artist: 'Guns N\' Roses',
                        windowsPath: 'F:\\Music\\GNR\\Illusion (CD1)\\01.mp3',
                        albumPath: 'F:\\Music\\GNR\\Illusion (CD1)',
                        number: 1,
                        discNumber: 1,
                    ),
                ],
            ]],
        ], $user->id);

        $second = $this->makeSession($user, 'F:\\Music\\GNR');
        $counters = app(PersistLibraryTask::class)->run($second, [
            'name' => 'Guns N\' Roses',
            'path' => 'F:\\Music\\GNR',
            'albums' => [[
                'name' => 'Use Your Illusion',
                'date' => '1991-01-01',
                'path' => 'F:\\Music\\GNR\\Illusion (CD2)',
                'album_type_id' => 1,
                'original_album' => null,
                'edition' => null,
                'image' => null,
                'artists' => ['Guns N\' Roses'],
                'tracks' => [
                    $this->makeTrackDto(
                        title: 'Civil War',
                        album: 'Use Your Illusion',
                        artist: 'Guns N\' Roses',
                        windowsPath: 'F:\\Music\\GNR\\Illusion (CD2)\\01.mp3',
                        albumPath: 'F:\\Music\\GNR\\Illusion (CD2)',
                        number: 1,
                        discNumber: 2,
                    ),
                ],
            ]],
        ], $user->id);

        $this->assertSame(0, $counters['albums_created']);
        $this->assertSame(1, Album::query()->where('name', 'Use Your Illusion')->count());
        $album = Album::query()->where('name', 'Use Your Illusion')->first();
        $this->assertSame(2, $album->discs()->count());
        $this->assertSame(2, $album->tracks()->count());
    }

    public function test_it_links_featured_artists_without_adding_them_to_the_album(): void
    {
        Event::fake();

        $user = User::factory()->create();
        $upload = $this->makeSession($user, 'F:\\Music\\Drake');

        app(PersistLibraryTask::class)->run($upload, [
            'name' => 'Drake',
            'path' => 'F:\\Music\\Drake',
            'albums' => [[
                'name' => 'Nothing Was The Same',
                'date' => '2013-01-01',
                'path' => 'F:\\Music\\Drake\\NWTS',
                'album_type_id' => 1,
                'original_album' => null,
                'edition' => null,
                'image' => null,
                'artists' => ['Drake'],
                'tracks' => [
                    $this->makeTrackDto(
                        title: 'Hold On We\'re Going Home',
                        album: 'Nothing Was The Same',
                        artist: 'Drake',
                        windowsPath: 'F:\\Music\\Drake\\NWTS\\01.mp3',
                        albumPath: 'F:\\Music\\Drake\\NWTS',
                        number: 1,
                        credits: 'feat. Majid Jordan',
                        featuredArtists: ['Majid Jordan'],
                    ),
                ],
            ]],
        ], $user->id);

        $album = Album::query()->where('name', 'Nothing Was The Same')->first();
        $this->assertNotNull($album);
        $this->assertEquals(['Drake'], $album->artists()->pluck('name')->all());

        $track = \App\Containers\MusicSection\Track\Models\Track::query()
            ->where('name', 'Hold On We\'re Going Home')
            ->first();
        $this->assertNotNull($track);

        $roles = $track->artists()->get()->mapWithKeys(
            static fn ($artist) => [$artist->name => $artist->pivot->role],
        )->all();
        $this->assertSame('primary', $roles['Drake'] ?? null);
        $this->assertSame('featured', $roles['Majid Jordan'] ?? null);
        $this->assertDatabaseHas('music_artists', ['name' => 'Majid Jordan']);
    }

    public function test_it_assigns_artist_cover_from_the_latest_album_with_cover(): void
    {
        Event::fake();

        $oldCover = sys_get_temp_dir().DIRECTORY_SEPARATOR.'old-cover-'.uniqid('', true).'.jpg';
        $newCover = sys_get_temp_dir().DIRECTORY_SEPARATOR.'new-cover-'.uniqid('', true).'.jpg';
        file_put_contents($oldCover, 'old-bytes');
        file_put_contents($newCover, 'new-bytes');

        try {
            $this->mock(UploadAlbumCoverTask::class, function ($mock): void {
                $mock->shouldReceive('run')->andReturnUsing(
                    static fn (): string => 'music/artists/1/covers/'.uniqid('', true).'.jpg',
                );
            });

            $this->mock(UploadArtistCoverTask::class, function ($mock) use ($newCover): void {
                $mock->shouldReceive('run')
                    ->once()
                    ->withArgs(static function ($file) use ($newCover): bool {
                        return $file instanceof File
                            && realpath($file->getPathname()) === realpath($newCover);
                    })
                    ->andReturn('music/artists/1/images/artist.jpg');
            });

            $user = User::factory()->create();
            $upload = $this->makeSession($user);

            app(PersistLibraryTask::class)->run($upload, [
                'name' => 'Metallica',
                'path' => 'F:\\Music\\Metallica',
                'albums' => [
                    [
                        'name' => 'Kill \'Em All',
                        'date' => '1983-07-25',
                        'path' => 'F:\\Music\\Metallica\\Kill Em All',
                        'album_type_id' => 1,
                        'original_album' => null,
                        'edition' => null,
                        'image' => $oldCover,
                        'artists' => ['Metallica'],
                        'tracks' => [
                            $this->makeTrackDto(
                                title: 'Hit The Lights',
                                album: 'Kill \'Em All',
                                artist: 'Metallica',
                                windowsPath: 'F:\\Music\\Metallica\\Kill Em All\\01.mp3',
                                albumPath: 'F:\\Music\\Metallica\\Kill Em All',
                                number: 1,
                            ),
                        ],
                    ],
                    [
                        'name' => 'Load',
                        'date' => '1996-06-04',
                        'path' => 'F:\\Music\\Metallica\\Load',
                        'album_type_id' => 1,
                        'original_album' => null,
                        'edition' => null,
                        'image' => null,
                        'artists' => ['Metallica'],
                        'tracks' => [
                            $this->makeTrackDto(
                                title: 'Until It Sleeps',
                                album: 'Load',
                                artist: 'Metallica',
                                windowsPath: 'F:\\Music\\Metallica\\Load\\01.mp3',
                                albumPath: 'F:\\Music\\Metallica\\Load',
                                number: 1,
                            ),
                        ],
                    ],
                    [
                        'name' => '72 Seasons',
                        'date' => '2023-04-14',
                        'path' => 'F:\\Music\\Metallica\\72 Seasons',
                        'album_type_id' => 1,
                        'original_album' => null,
                        'edition' => null,
                        'image' => $newCover,
                        'artists' => ['Metallica'],
                        'tracks' => [
                            $this->makeTrackDto(
                                title: 'Lux Aeterna',
                                album: '72 Seasons',
                                artist: 'Metallica',
                                windowsPath: 'F:\\Music\\Metallica\\72 Seasons\\01.mp3',
                                albumPath: 'F:\\Music\\Metallica\\72 Seasons',
                                number: 1,
                            ),
                        ],
                    ],
                ],
            ], $user->id);

            $artist = Artist::query()->where('name', 'Metallica')->first();
            $this->assertNotNull($artist);
            $this->assertSame('music/artists/1/images/artist.jpg', $artist->image);
        } finally {
            @unlink($oldCover);
            @unlink($newCover);
        }
    }

    public function test_it_replaces_artist_cover_when_a_newer_album_has_one(): void
    {
        Event::fake();

        $cover = sys_get_temp_dir().DIRECTORY_SEPARATOR.'newer-cover-'.uniqid('', true).'.jpg';
        file_put_contents($cover, 'newer-bytes');

        try {
            $this->mock(UploadAlbumCoverTask::class, function ($mock): void {
                $mock->shouldReceive('run')->andReturn('music/albums/covers/72.jpg');
            });
            $this->mock(UploadArtistCoverTask::class, function ($mock) use ($cover): void {
                $mock->shouldReceive('run')
                    ->once()
                    ->withArgs(static function ($file) use ($cover): bool {
                        return $file instanceof File
                            && realpath($file->getPathname()) === realpath($cover);
                    })
                    ->andReturn('music/artists/1/images/newer.jpg');
            });

            $user = User::factory()->create();
            $artist = Artist::query()->create([
                'user_id' => $user->id,
                'name' => 'Metallica',
                'path' => 'F:\\Music\\Metallica',
                'image' => 'music/artists/1/images/old.jpg',
            ]);
            $older = Album::query()->create([
                'name' => 'Kill \'Em All',
                'path' => 'F:\\Music\\Metallica\\Kill Em All',
                'album_type_id' => 1,
                'date' => '1983-07-25',
                'image' => 'music/albums/covers/old.jpg',
            ]);
            $artist->albums()->attach($older->id);

            app(PersistLibraryTask::class)->run($this->makeSession($user), [
                'name' => 'Metallica',
                'path' => 'F:\\Music\\Metallica',
                'albums' => [[
                    'name' => '72 Seasons',
                    'date' => '2023-04-14',
                    'path' => 'F:\\Music\\Metallica\\72 Seasons',
                    'album_type_id' => 1,
                    'original_album' => null,
                    'edition' => null,
                    'image' => $cover,
                    'artists' => ['Metallica'],
                    'tracks' => [
                        $this->makeTrackDto(
                            title: 'Lux Aeterna',
                            album: '72 Seasons',
                            artist: 'Metallica',
                            windowsPath: 'F:\\Music\\Metallica\\72 Seasons\\01.mp3',
                            albumPath: 'F:\\Music\\Metallica\\72 Seasons',
                            number: 1,
                        ),
                    ],
                ]],
            ], $user->id);

            $artist->refresh();
            $this->assertSame('music/artists/1/images/newer.jpg', $artist->image);
        } finally {
            @unlink($cover);
        }
    }

    public function test_it_keeps_artist_cover_when_import_only_has_an_older_album_cover(): void
    {
        Event::fake();

        $cover = sys_get_temp_dir().DIRECTORY_SEPARATOR.'older-cover-'.uniqid('', true).'.jpg';
        file_put_contents($cover, 'older-bytes');

        try {
            $this->mock(UploadAlbumCoverTask::class, function ($mock): void {
                $mock->shouldReceive('run')->andReturn('music/albums/covers/old.jpg');
            });
            $this->mock(UploadArtistCoverTask::class, function ($mock): void {
                $mock->shouldReceive('run')->never();
            });

            $user = User::factory()->create();
            $artist = Artist::query()->create([
                'user_id' => $user->id,
                'name' => 'Metallica',
                'path' => 'F:\\Music\\Metallica',
                'image' => 'music/artists/1/images/current.jpg',
            ]);
            $newer = Album::query()->create([
                'name' => '72 Seasons',
                'path' => 'F:\\Music\\Metallica\\72 Seasons',
                'album_type_id' => 1,
                'date' => '2023-04-14',
                'image' => 'music/albums/covers/72.jpg',
            ]);
            $artist->albums()->attach($newer->id);

            app(PersistLibraryTask::class)->run($this->makeSession($user), [
                'name' => 'Metallica',
                'path' => 'F:\\Music\\Metallica',
                'albums' => [[
                    'name' => 'Kill \'Em All',
                    'date' => '1983-07-25',
                    'path' => 'F:\\Music\\Metallica\\Kill Em All',
                    'album_type_id' => 1,
                    'original_album' => null,
                    'edition' => null,
                    'image' => $cover,
                    'artists' => ['Metallica'],
                    'tracks' => [
                        $this->makeTrackDto(
                            title: 'Hit The Lights',
                            album: 'Kill \'Em All',
                            artist: 'Metallica',
                            windowsPath: 'F:\\Music\\Metallica\\Kill Em All\\01.mp3',
                            albumPath: 'F:\\Music\\Metallica\\Kill Em All',
                            number: 1,
                        ),
                    ],
                ]],
            ], $user->id);

            $artist->refresh();
            $this->assertSame('music/artists/1/images/current.jpg', $artist->image);
        } finally {
            @unlink($cover);
        }
    }

    private function makeSession(User $user, string $sourcePath = 'F:\\Music\\Metallica'): MusicUpload
    {
        return MusicUpload::create([
            'user_id' => $user->id,
            'source_path' => $sourcePath,
            'status' => UploadStatusEnum::Running,
        ]);
    }

    private function makeTree(string $title = 'Enter Sandman'): array
    {
        $track = $this->makeTrackDto(
            title: $title,
            album: 'Metallica',
            artist: 'Metallica',
            windowsPath: 'F:\\Music\\Metallica\\Metallica\\01. Enter Sandman.mp3',
            albumPath: 'F:\\Music\\Metallica\\Metallica',
            number: 1,
        );

        return [
            'name' => 'Metallica',
            'path' => 'F:\\Music\\Metallica',
            'albums' => [[
                'name' => 'Metallica',
                'date' => '1991-08-12',
                'path' => 'F:\\Music\\Metallica\\Metallica',
                'album_type_id' => 1,
                'original_album' => null,
                'attributes' => null,
                'image' => null,
                'artists' => ['Metallica'],
                'tracks' => [$track],
            ]],
        ];
    }

    private function makeTrackDto(
        string $title,
        string $album,
        string $artist,
        string $windowsPath,
        string $albumPath,
        int $number,
        int $discNumber = 1,
        ?string $credits = null,
        array $featuredArtists = [],
    ): ParsedTrackDto {
        return ParsedTrackDto::from([
            'linux_path' => '/tmp/' . basename(str_replace('\\', '/', $windowsPath)),
            'windows_path' => $windowsPath,
            'title' => $title,
            'album' => $album,
            'artist' => $artist,
            'genre' => null,
            'year' => '1991',
            'date' => '1991-08-12',
            'track_number' => $number,
            'disc_number' => $discNumber,
            'credits' => $credits,
            'featured_artists' => $featuredArtists,
            'duration' => '00:05:31',
            'bitrate' => 320,
            'album_cover_linux_path' => null,
            'album_windows_path' => $albumPath,
            'album_version' => null,
            'original_album' => null,
            'album_type_id' => 1,
        ]);
    }
}
