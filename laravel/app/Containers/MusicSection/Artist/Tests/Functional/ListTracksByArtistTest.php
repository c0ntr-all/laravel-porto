<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Artist\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\MusicSection\Album\Models\Album;
use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\Track\Enums\TrackArtistRoleEnum;
use App\Containers\MusicSection\Track\Models\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListTracksByArtistTest extends TestCase
{
    use RefreshDatabase;

    public function test_artist_track_list_uses_track_links_not_the_whole_split_album(): void
    {
        $user = User::factory()->create();
        $napalm = $this->makeArtist($user, 'Napalm Death', 'F:\\Music\\Napalm Death');
        $coalesce = $this->makeArtist($user, 'Coalesce', 'F:\\Music\\Coalesce');
        $album = $this->makeAlbum('In Tongues We Speak', 'F:\\Music\\Split');
        $album->artists()->attach([$napalm->id, $coalesce->id]);

        $napalmTrack = $this->makeTrack($album, 'Food Chain', 1);
        $coalesceTrack = $this->makeTrack($album, 'A New Language', 2);
        $napalmTrack->artists()->sync([
            $napalm->id => ['is_author' => true, 'role' => TrackArtistRoleEnum::Primary->value],
        ]);
        $coalesceTrack->artists()->sync([
            $coalesce->id => ['is_author' => true, 'role' => TrackArtistRoleEnum::Primary->value],
        ]);

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/artists/'.$napalm->id.'/tracks');

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id')->map(static fn (mixed $id) => (int) $id)->all();
        $this->assertEquals([$napalmTrack->id], $ids);
        $this->assertNotContains($coalesceTrack->id, $ids);
    }

    public function test_artist_tracks_can_be_filtered_by_name(): void
    {
        $user = User::factory()->create();
        $artist = $this->makeArtist($user, 'Metallica', 'F:\\Music\\Metallica');
        $album = $this->makeAlbum('Kill Em All', 'F:\\Music\\Metallica\\Kill Em All');
        $album->artists()->attach($artist->id);

        $battery = $this->makeTrack($album, 'Battery', 1);
        $one = $this->makeTrack($album, 'One', 2);
        $battery->artists()->sync([
            $artist->id => ['is_author' => true, 'role' => TrackArtistRoleEnum::Primary->value],
        ]);
        $one->artists()->sync([
            $artist->id => ['is_author' => true, 'role' => TrackArtistRoleEnum::Primary->value],
        ]);

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/artists/'.$artist->id.'/tracks?filter[name]=Batt');

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id')->map(static fn (mixed $id) => (int) $id)->all();
        $this->assertSame([$battery->id], $ids);
    }

    public function test_artist_tracks_follow_album_date_then_track_number(): void
    {
        $user = User::factory()->create();
        $artist = $this->makeArtist($user, 'Metallica', 'F:\\Music\\Metallica\\Order');
        $older = $this->makeAlbum('Kill Em All', 'F:\\Music\\Metallica\\Kill Em All Order');
        $newer = $this->makeAlbum('Black Album', 'F:\\Music\\Metallica\\Black Album Order');
        $older->date = '1983-07-25';
        $older->save();
        $newer->date = '1991-08-12';
        $newer->save();
        $older->artists()->attach($artist->id);
        $newer->artists()->attach($artist->id);

        $second = $this->makeTrack($newer, 'Sad But True', 2);
        $first = $this->makeTrack($newer, 'Enter Sandman', 1);
        $old = $this->makeTrack($older, 'Whiplash', 1);
        foreach ([$second, $first, $old] as $track) {
            $track->artists()->sync([
                $artist->id => ['is_author' => true, 'role' => TrackArtistRoleEnum::Primary->value],
            ]);
        }

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/artists/'.$artist->id.'/tracks');

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id')->map(static fn (mixed $id) => (int) $id)->all();
        $this->assertSame([$first->id, $second->id, $old->id], $ids);
    }

    public function test_artist_tracks_return_a_cursor_when_another_page_exists(): void
    {
        $user = User::factory()->create();
        $artist = $this->makeArtist($user, 'Metallica', 'F:\\Music\\Metallica\\Pages');
        $album = $this->makeAlbum('Black Album', 'F:\\Music\\Metallica\\Black Album Pages');
        $album->date = '1991-08-12';
        $album->save();
        $album->artists()->attach($artist->id);

        $tracks = [];
        for ($number = 1; $number <= 51; $number++) {
            $track = $this->makeTrack($album, 'Track '.$number, $number);
            $track->artists()->sync([
                $artist->id => ['is_author' => true, 'role' => TrackArtistRoleEnum::Primary->value],
            ]);
            $tracks[] = $track;
        }

        $first = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/artists/'.$artist->id.'/tracks');

        $first->assertOk();
        $first->assertJsonCount(50, 'data');
        $first->assertJsonPath('meta.has_more', true);
        $cursor = $first->json('meta.next_cursor');
        $this->assertIsString($cursor);
        $this->assertNotSame('', $cursor);

        $second = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/artists/'.$artist->id.'/tracks?'.http_build_query(['cursor' => $cursor]));

        $second->assertOk();
        $second->assertJsonPath('meta.has_more', false);
        $ids = collect($second->json('data'))->pluck('id')->map(static fn (mixed $id) => (int) $id)->all();
        $this->assertSame([$tracks[50]->id], $ids);
    }

    public function test_featured_tracks_are_listed_and_can_be_filtered_by_role(): void
    {
        $user = User::factory()->create();
        $drake = $this->makeArtist($user, 'Drake', 'F:\\Music\\Drake');
        $rihanna = $this->makeArtist($user, 'Rihanna', 'F:\\Music\\Rihanna');
        $album = $this->makeAlbum('Nothing Was The Same', 'F:\\Music\\Drake\\NWTS');
        $album->artists()->attach($drake->id);

        $own = $this->makeTrack($album, 'Started From The Bottom', 1);
        $feat = $this->makeTrack($album, 'Take Care', 2);
        $own->artists()->sync([
            $drake->id => ['is_author' => true, 'role' => TrackArtistRoleEnum::Primary->value],
        ]);
        $feat->artists()->sync([
            $drake->id => ['is_author' => true, 'role' => TrackArtistRoleEnum::Primary->value],
            $rihanna->id => ['is_author' => false, 'role' => TrackArtistRoleEnum::Featured->value],
        ]);

        $all = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/artists/'.$rihanna->id.'/tracks');
        $all->assertOk();
        $this->assertEquals([$feat->id], collect($all->json('data'))->pluck('id')->map(static fn (mixed $id) => (int) $id)->all());

        $featured = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/artists/'.$rihanna->id.'/tracks?filter[role]=featured');
        $featured->assertOk();
        $this->assertEquals([$feat->id], collect($featured->json('data'))->pluck('id')->map(static fn (mixed $id) => (int) $id)->all());

        $primary = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/artists/'.$rihanna->id.'/tracks?filter[role]=primary');
        $primary->assertOk();
        $this->assertSame([], $primary->json('data'));
    }

    private function makeArtist(User $user, string $name, string $path): Artist
    {
        return Artist::query()->create([
            'user_id' => $user->id,
            'name' => $name,
            'path' => $path,
        ]);
    }

    private function makeAlbum(string $name, string $path): Album
    {
        return Album::query()->create([
            'name' => $name,
            'path' => $path,
            'album_type_id' => 1,
        ]);
    }

    private function makeTrack(Album $album, string $name, int $number): Track
    {
        return Track::query()->create([
            'album_id' => $album->id,
            'name' => $name,
            'number' => $number,
        ]);
    }
}
