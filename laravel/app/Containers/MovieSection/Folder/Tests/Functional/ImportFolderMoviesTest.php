<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Folder\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\MovieSection\Folder\Enums\SystemMovieFolderEnum;
use App\Containers\MovieSection\Folder\Models\Folder;
use App\Containers\MovieSection\Movie\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportFolderMoviesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_import_folder_movies(): void
    {
        $folder = Folder::factory()->create();

        $this->postJson('/api/v1/movie/folders/'.$folder->id.'/movies/import')
            ->assertUnauthorized();
    }

    public function test_user_can_import_movies_into_folder_with_added_at(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $user->id]);
        $first = Movie::factory()->create(['kp_id' => 326]);
        $second = Movie::factory()->create(['kp_id' => 435]);
        $existing = Movie::factory()->create(['kp_id' => 500]);
        $folder->movies()->attach($existing->id, ['added_at' => '2020-01-01 00:00:00']);
        $folder->update(['movies_count' => 1]);

        $csv = "id;datetime\n"
            ."326;01.07.2026, 17:51\n"
            ."435;02.12.2026, 18:40\n"
            ."500;03.12.2026, 09:05\n";

        $this->actingAs($user, 'api')
            ->post('/api/v1/movie/folders/'.$folder->id.'/movies/import', [
                'file' => UploadedFile::fake()->createWithContent('movies.csv', $csv),
            ])
            ->assertCreated()
            ->assertJsonPath('data.attached', 2)
            ->assertJsonPath('data.updated', 1);

        $this->assertSame(
            '2026-07-01 17:51:00',
            $this->addedAt($folder, $first)
        );
        $this->assertSame(
            '2026-12-02 18:40:00',
            $this->addedAt($folder, $second)
        );
        $this->assertSame(
            '2026-12-03 09:05:00',
            $this->addedAt($folder, $existing)
        );
        $this->assertSame(3, DB::table('movie_folder_movie')->where('folder_id', $folder->id)->count());
        $this->assertSame(3, (int) $folder->refresh()->movies_count);
    }

    public function test_watched_folder_rejects_import(): void
    {
        $user = User::factory()->create();
        $folder = Folder::query()
            ->where('user_id', $user->id)
            ->where('slug', SystemMovieFolderEnum::WATCHED->value)
            ->firstOrFail();
        Movie::factory()->create(['kp_id' => 326]);

        $csv = "id;datetime\n326;01.07.2026, 17:51\n";

        $this->actingAs($user, 'api')
            ->post('/api/v1/movie/folders/'.$folder->id.'/movies/import', [
                'file' => UploadedFile::fake()->createWithContent('movies.csv', $csv),
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'В папку «Просмотрено» нельзя загрузить файл.');

        $this->assertSame(0, DB::table('movie_folder_movie')->where('folder_id', $folder->id)->count());
    }

    public function test_unknown_movie_rejects_the_whole_file(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $user->id]);
        Movie::factory()->create(['kp_id' => 326]);

        $csv = "id;datetime\n326;01.07.2026, 17:51\n999001;02.12.2026, 10:00\n";

        $this->actingAs($user, 'api')
            ->post('/api/v1/movie/folders/'.$folder->id.'/movies/import', [
                'file' => UploadedFile::fake()->createWithContent('movies.csv', $csv),
            ])
            ->assertUnprocessable();

        $this->assertSame(0, DB::table('movie_folder_movie')->where('folder_id', $folder->id)->count());
    }

    public function test_user_cannot_import_into_another_users_folder(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $owner->id]);
        Movie::factory()->create(['kp_id' => 326]);

        $csv = "id;datetime\n326;01.07.2026, 17:51\n";

        $this->actingAs($other, 'api')
            ->post('/api/v1/movie/folders/'.$folder->id.'/movies/import', [
                'file' => UploadedFile::fake()->createWithContent('movies.csv', $csv),
            ])
            ->assertNotFound();
    }

    private function addedAt(Folder $folder, Movie $movie): string
    {
        $value = DB::table('movie_folder_movie')
            ->where('folder_id', $folder->id)
            ->where('movie_id', $movie->id)
            ->value('added_at');

        return Carbon::parse((string) $value)->format('Y-m-d H:i:s');
    }
}
