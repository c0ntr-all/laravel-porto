<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\MovieSection\Movie\Models\Movie;
use App\Containers\MovieSection\Movie\Models\MovieRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateMovieTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_rate_movie(): void
    {
        $movie = Movie::factory()->create();

        $this->postJson('/api/v1/movie/movies/'.$movie->id.'/rate', ['rate' => 8])
            ->assertUnauthorized();
    }

    public function test_user_can_rate_movie_and_change_rating(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create(['kp_rating' => 7.4]);

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/movie/movies/'.$movie->id.'/rate', ['rate' => 6])
            ->assertOk()
            ->assertJsonPath('meta.message', 'Фильм оценен');

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/movie/movies/'.$movie->id.'/rate', ['rate' => 9])
            ->assertOk();

        $this->assertDatabaseHas('movie_rates', [
            'user_id' => $user->id,
            'movie_id' => $movie->id,
            'rate' => 9,
        ]);
        $this->assertSame(1, MovieRate::withoutGlobalScopes()->where('movie_id', $movie->id)->count());
        $this->assertSame('7.4', (string) $movie->refresh()->kp_rating);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/movie/movies/'.$movie->id)
            ->assertOk()
            ->assertJsonPath('data.attributes.user_rating', 9)
            ->assertJsonPath('data.attributes.kp_rating', 7.4);
    }

    public function test_rating_belongs_to_the_current_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $movie = Movie::factory()->create();

        $this->actingAs($owner, 'api')
            ->postJson('/api/v1/movie/movies/'.$movie->id.'/rate', ['rate' => 8])
            ->assertOk();

        $this->actingAs($other, 'api')
            ->postJson('/api/v1/movie/movies/'.$movie->id.'/rate', ['rate' => 3])
            ->assertOk();

        $this->actingAs($other, 'api')
            ->getJson('/api/v1/movie/movies/'.$movie->id)
            ->assertOk()
            ->assertJsonPath('data.attributes.user_rating', 3);

        $this->actingAs($owner, 'api')
            ->getJson('/api/v1/movie/movies/'.$movie->id)
            ->assertOk()
            ->assertJsonPath('data.attributes.user_rating', 8);
    }

    public function test_rate_must_be_between_1_and_10(): void
    {
        $user = User::factory()->create();
        $movie = Movie::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/movie/movies/'.$movie->id.'/rate', ['rate' => 0])
            ->assertUnprocessable();

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/movie/movies/'.$movie->id.'/rate', ['rate' => 11])
            ->assertUnprocessable();
    }

    public function test_unauthenticated_user_cannot_delete_rating(): void
    {
        $movie = Movie::factory()->create();

        $this->deleteJson('/api/v1/movie/movies/'.$movie->id.'/rate')
            ->assertUnauthorized();
    }

    public function test_user_can_delete_own_rating(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $movie = Movie::factory()->create(['kp_rating' => 7.4]);

        $this->actingAs($user, 'api')
            ->postJson('/api/v1/movie/movies/'.$movie->id.'/rate', ['rate' => 8])
            ->assertOk();

        $this->actingAs($other, 'api')
            ->postJson('/api/v1/movie/movies/'.$movie->id.'/rate', ['rate' => 3])
            ->assertOk();

        $this->actingAs($user, 'api')
            ->deleteJson('/api/v1/movie/movies/'.$movie->id.'/rate')
            ->assertOk()
            ->assertJsonPath('meta.message', 'Оценка удалена');

        $this->assertDatabaseMissing('movie_rates', [
            'user_id' => $user->id,
            'movie_id' => $movie->id,
        ]);
        $this->assertDatabaseHas('movie_rates', [
            'user_id' => $other->id,
            'movie_id' => $movie->id,
            'rate' => 3,
        ]);
        $this->assertSame('7.4', (string) $movie->refresh()->kp_rating);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/movie/movies/'.$movie->id)
            ->assertOk()
            ->assertJsonPath('data.attributes.user_rating', null);

        $this->actingAs($other, 'api')
            ->getJson('/api/v1/movie/movies/'.$movie->id)
            ->assertOk()
            ->assertJsonPath('data.attributes.user_rating', 3);
    }
}
