<?php declare(strict_types=1);

namespace App\Containers\MusicSection\FixNote\Tests\Unit;

use App\Containers\AppSection\User\Models\User;
use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\FixNote\Data\Filters\NeedsFixFilter;
use App\Containers\MusicSection\FixNote\Tasks\UpdateFixNoteTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FixNoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_note_is_stored_and_blank_clears_it(): void
    {
        $artist = $this->makeArtist('Metallica');

        app(UpdateFixNoteTask::class)->run($artist, '  Wrong cover  ');
        $this->assertSame('Wrong cover', $artist->refresh()->fix_note);

        app(UpdateFixNoteTask::class)->run($artist, '   ');
        $this->assertNull($artist->refresh()->fix_note);
    }

    public function test_needs_fix_filter_returns_only_noted_rows(): void
    {
        $flagged = $this->makeArtist('Flagged', 'Missing year');
        $this->makeArtist('Clean');
        $this->makeArtist('Blank', '');

        $query = Artist::query();
        (new NeedsFixFilter())($query, '1', 'needs_fix');

        $this->assertSame([$flagged->id], $query->orderBy('id')->pluck('id')->all());
    }

    private function makeArtist(string $name, ?string $note = null): Artist
    {
        $user = User::factory()->create();

        return Artist::query()->create([
            'user_id' => $user->id,
            'name' => $name,
            'path' => 'F:\\Music\\'.$name,
            'fix_note' => $note,
        ]);
    }
}
