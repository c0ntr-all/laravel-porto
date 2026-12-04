<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Track\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\MusicSection\Album\Models\Album;
use App\Containers\MusicSection\History\Models\History;
use App\Containers\MusicSection\Track\Models\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetTrackTest extends TestCase
{
    use RefreshDatabase;

    public function test_track_includes_the_current_user_play_count(): void
    {
        $listener = User::factory()->create();
        $other = User::factory()->create();
        $album = Album::query()->create([
            'name' => 'Kill Em All',
            'path' => 'F:\\Music\\Metallica\\Kill Em All',
            'album_type_id' => 1,
        ]);
        $track = Track::query()->create([
            'album_id' => $album->id,
            'name' => 'Battery',
            'number' => 1,
        ]);

        History::query()->create(['user_id' => $listener->id, 'track_id' => $track->id, 'progress' => 90]);
        History::query()->create(['user_id' => $listener->id, 'track_id' => $track->id, 'progress' => 100]);
        History::query()->create(['user_id' => $other->id, 'track_id' => $track->id, 'progress' => 100]);

        $response = $this->actingAs($listener, 'api')
            ->getJson('/api/v1/music/tracks/'.$track->id);

        $response->assertOk()
            ->assertJsonPath('data.attributes.plays_count', 2)
            ->assertJsonPath('data.attributes.name', 'Battery');
    }
}
