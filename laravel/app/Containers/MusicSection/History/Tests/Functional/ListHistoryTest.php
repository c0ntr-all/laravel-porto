<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\MusicSection\Album\Models\Album;
use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\History\Models\History;
use App\Containers\MusicSection\Track\Models\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ListHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_list_history(): void
    {
        $this->getJson('/api/v1/music/history')->assertUnauthorized();
    }

    public function test_user_can_list_history_with_nested_track_includes(): void
    {
        $user = User::factory()->create();
        $track = $this->makeTrack($user, 'Enter Sandman');

        History::query()->create([
            'user_id' => $user->id,
            'track_id' => $track->id,
        ]);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history?include=track,track.artists,track.album')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'history')
            ->assertJsonPath('data.0.relationships.track.data.type', 'tracks')
            ->assertJsonPath('data.0.relationships.track.data.id', (string) $track->id)
            ->assertJsonFragment([
                'type' => 'tracks',
                'id' => (string) $track->id,
            ]);
    }

    public function test_user_history_includes_soft_deleted_tracks(): void
    {
        $user = User::factory()->create();
        $track = $this->makeTrack($user, 'Deleted Track');

        History::query()->create([
            'user_id' => $user->id,
            'track_id' => $track->id,
        ]);

        $track->delete();

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history?include=track')
            ->assertOk()
            ->assertJsonPath('data.0.relationships.track.data.id', (string) $track->id)
            ->assertJsonFragment([
                'type' => 'tracks',
                'id' => (string) $track->id,
            ]);
    }

    public function test_history_is_split_into_pages(): void
    {
        $user = User::factory()->create();
        $track = $this->makeTrack($user, 'Battery');

        for ($index = 0; $index < 51; $index++) {
            $history = History::query()->create([
                'user_id' => $user->id,
                'track_id' => $track->id,
            ]);
            $history->created_at = Carbon::parse('2026-12-05 12:00:00')->subMinutes($index);
            $history->save();
        }

        $page = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history?page=2');

        $page->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.per_page', 50)
            ->assertJsonPath('meta.total', 51)
            ->assertJsonCount(1, 'data');
    }

    public function test_history_stats_use_utc_plus_three_years_and_a_daily_average(): void
    {
        Carbon::setTestNow('2026-12-05 12:00:00');

        $user = User::factory()->create();
        $track = $this->makeTrack($user, 'One');

        $this->playAt($user, $track, '2024-06-01 10:00:00');
        $this->playAt($user, $track, '2025-12-31 22:30:00');
        $this->playAt($user, $track, '2026-12-05 10:00:00');

        $firstDay = Carbon::parse('2024-06-01 10:00:00', 'UTC')->addHours(3)->startOfDay();
        $today = Carbon::parse('2026-12-05 12:00:00', 'UTC')->addHours(3)->startOfDay();
        $days = (int) $firstDay->diffInDays($today, true) + 1;

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history/stats');

        $response->assertOk()
            ->assertJsonPath('data.attributes.total', 3)
            ->assertJsonPath('data.attributes.days', $days)
            ->assertJsonPath('data.attributes.unit', 'year')
            ->assertJsonPath('data.attributes.points.0', ['label' => '2024', 'value' => 1])
            ->assertJsonPath('data.attributes.points.1', ['label' => '2025', 'value' => 0])
            ->assertJsonPath('data.attributes.points.2', ['label' => '2026', 'value' => 2])
            ->assertJsonPath('data.attributes.artists_total', 1)
            ->assertJsonPath('data.attributes.artists_points.0', ['label' => '2024', 'value' => 1])
            ->assertJsonPath('data.attributes.artists_points.1', ['label' => '2025', 'value' => 0])
            ->assertJsonPath('data.attributes.artists_points.2', ['label' => '2026', 'value' => 1])
            ->assertJsonPath('data.attributes.albums_total', 1)
            ->assertJsonPath('data.attributes.albums_points.2', ['label' => '2026', 'value' => 1])
            ->assertJsonPath('data.attributes.tracks_total', 1)
            ->assertJsonPath('data.attributes.tracks_points.1', ['label' => '2025', 'value' => 0]);

        $this->assertEqualsWithDelta(round(3 / $days, 2), $response->json('data.attributes.per_day'), 0.001);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history/stats?from=2026-12-04&to=2026-12-05')
            ->assertOk()
            ->assertJsonPath('data.attributes.total', 3)
            ->assertJsonPath('data.attributes.unit', 'day')
            ->assertJsonPath('data.attributes.points.0', ['label' => '4 Dec', 'value' => 0])
            ->assertJsonPath('data.attributes.points.1', ['label' => '5 Dec', 'value' => 1])
            ->assertJsonPath('data.attributes.artists_points.1.value', 1)
            ->assertJsonPath('data.attributes.tracks_points.0.value', 0);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history/stats?from=2026-09-07&to=2026-12-05')
            ->assertOk()
            ->assertJsonPath('data.attributes.unit', 'month')
            ->assertJsonPath('data.attributes.points.0.label', 'Sep 2026')
            ->assertJsonPath('data.attributes.points.1.label', 'Oct 2026')
            ->assertJsonPath('data.attributes.points.2.label', 'Nov 2026')
            ->assertJsonPath('data.attributes.points.3', ['label' => 'Dec 2026', 'value' => 1]);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history/stats?from=2026-12-06&to=2026-12-01')
            ->assertStatus(422);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history/artists')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('data.0.attributes.name', 'Metallica')
            ->assertJsonPath('data.0.attributes.plays_count', 3);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history/albums')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.name', 'Black Album')
            ->assertJsonPath('data.0.attributes.plays_count', 3);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history/tracks')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.attributes.name', 'One')
            ->assertJsonPath('data.0.attributes.plays_count', 3);

        Carbon::setTestNow();
    }

    private function playAt(User $user, Track $track, string $createdAt): void
    {
        $history = History::query()->create([
            'user_id' => $user->id,
            'track_id' => $track->id,
        ]);
        $history->created_at = Carbon::parse($createdAt, 'UTC');
        $history->save();
    }

    public function test_scrobbled_catalog_is_ordered_by_play_count(): void
    {
        $user = User::factory()->create();
        $quiet = $this->makeTrack($user, 'Quiet Song', 'Quiet Artist', 'Quiet Album');
        $loud = $this->makeTrack($user, 'Loud Song', 'Loud Artist', 'Loud Album');

        $this->playAt($user, $quiet, '2026-12-01 10:00:00');
        $this->playAt($user, $loud, '2026-12-02 10:00:00');
        $this->playAt($user, $loud, '2026-12-03 10:00:00');

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history/artists')
            ->assertOk()
            ->assertJsonPath('data.0.attributes.name', 'Loud Artist')
            ->assertJsonPath('data.0.attributes.plays_count', 2)
            ->assertJsonPath('data.1.attributes.plays_count', 1);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history/albums')
            ->assertOk()
            ->assertJsonPath('data.0.attributes.name', 'Loud Album')
            ->assertJsonPath('data.1.attributes.name', 'Quiet Album');

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/history/tracks')
            ->assertOk()
            ->assertJsonPath('data.0.attributes.name', 'Loud Song')
            ->assertJsonPath('data.1.attributes.name', 'Quiet Song');
    }

    private function makeTrack(
        User $user,
        string $name,
        string $artistName = 'Metallica',
        string $albumName = 'Black Album',
    ): Track {
        $artist = Artist::query()->create([
            'user_id' => $user->id,
            'name' => $artistName,
            'path' => 'F:\\Music\\' . $artistName,
        ]);

        $album = Album::query()->create([
            'name' => $albumName,
            'path' => 'F:\\Music\\' . $artistName . '\\' . $albumName,
            'album_type_id' => 1,
        ]);
        $album->artists()->attach($artist->id);

        $track = Track::query()->create([
            'album_id' => $album->id,
            'name' => $name,
            'number' => 1,
            'path' => 'F:\\Music\\' . $artistName . '\\' . $albumName . '\\01. ' . $name . '.mp3',
            'duration' => '00:05:31',
        ]);
        $track->artists()->attach($artist->id, [
            'is_author' => true,
            'role' => 'primary',
        ]);

        return $track;
    }
}
