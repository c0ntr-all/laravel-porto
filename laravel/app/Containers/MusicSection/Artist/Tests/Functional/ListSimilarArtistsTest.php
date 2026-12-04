<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Artist\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\MusicSection\Artist\Models\Artist;
use App\Containers\MusicSection\Tag\Models\MusicTag;
use App\Containers\MusicSection\Tag\Models\MusicTagGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListSimilarArtistsTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_list_similar_artists(): void
    {
        $user = User::factory()->create();
        $artist = $this->makeArtist($user, 'Metallica');

        $this->getJson('/api/v1/music/artists/'.$artist->id.'/similar')
            ->assertUnauthorized();
    }

    public function test_similar_artists_have_the_same_tag_set(): void
    {
        $user = User::factory()->create();
        [$metal, $thrash] = $this->makeTags();
        $source = $this->makeArtist($user, 'Metallica');
        $same = $this->makeArtist($user, 'Megadeth');
        $extra = $this->makeArtist($user, 'Opeth');
        $subset = $this->makeArtist($user, 'Slayer');
        $untagged = $this->makeArtist($user, 'Untagged');

        $this->attachTag($source, $metal);
        $this->attachTag($source, $thrash);
        $this->attachTag($same, $metal);
        $this->attachTag($same, $thrash);
        $this->attachTag($extra, $metal);
        $this->attachTag($extra, $thrash);
        $this->attachTag($extra, $this->makeTag((int) $metal->group_id, 'Progressive'));
        $this->attachTag($subset, $metal);

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/artists/'.$source->id.'/similar?include=tags')
            ->assertOk();

        $ids = collect($response->json('data'))->pluck('id')->map(static fn ($id) => (int) $id)->all();

        $this->assertSame([$same->id], $ids);
        $this->assertNotContains($source->id, $ids);
        $this->assertNotContains($extra->id, $ids);
        $this->assertNotContains($subset->id, $ids);
        $this->assertNotContains($untagged->id, $ids);
    }

    public function test_artist_without_tags_has_no_similar_artists(): void
    {
        $user = User::factory()->create();
        $source = $this->makeArtist($user, 'Unknown');
        $other = $this->makeArtist($user, 'Also unknown');

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/music/artists/'.$source->id.'/similar')
            ->assertOk();

        $this->assertSame([], $response->json('data'));
        $this->assertNotSame($other->id, $source->id);
    }

    private function makeArtist(User $user, string $name): Artist
    {
        return Artist::query()->create([
            'user_id' => $user->id,
            'name' => $name,
            'path' => 'F:\\Music\\'.$name,
        ]);
    }

    /**
     * @return array{0: MusicTag, 1: MusicTag}
     */
    private function makeTags(): array
    {
        $group = MusicTagGroup::query()->create([
            'name' => 'Genre',
            'slug' => 'genre-'.uniqid(),
            'is_system' => true,
        ]);

        return [
            $this->makeTag($group->id, 'Metal'),
            $this->makeTag($group->id, 'Thrash'),
        ];
    }

    private function makeTag(int $groupId, string $name): MusicTag
    {
        return MusicTag::query()->create([
            'name' => $name,
            'group_id' => $groupId,
            'is_active' => true,
        ]);
    }

    private function attachTag(Artist $artist, MusicTag $tag): void
    {
        $artist->tags()->attach($tag->id, [
            'tracks_count' => 1,
            'percentage' => 100,
        ]);
    }
}
