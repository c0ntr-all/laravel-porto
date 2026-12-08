<?php declare(strict_types=1);

namespace App\Containers\GallerySection\Album\Tests\Functional;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GallerySection\Album\Models\Album;
use App\Containers\GallerySection\Image\Models\Image;
use App\Containers\GallerySection\Video\Models\Video;
use App\Ship\Enums\FileSourceEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListAlbumMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_album_media_is_cursor_paginated_newest_first(): void
    {
        $user = User::factory()->create();
        $album = Album::create([
            'user_id' => $user->id,
            'name' => 'Photos',
        ]);

        $oldest = $this->image($user, $album, 'oldest');
        $middle = $this->image($user, $album, 'middle');
        $newest = $this->video($user, $album, 'newest');

        $oldest->forceFill(['created_at' => now()->subMinutes(3)])->save();
        $middle->forceFill(['created_at' => now()->subMinutes(2)])->save();
        $newest->forceFill(['created_at' => now()->subMinute()])->save();

        $first = $this->actingAs($user, 'api')
            ->getJson("/api/v1/gallery/albums/{$album->id}/media?per_page=2");

        $first->assertOk()
            ->assertJsonPath('meta.has_more', true)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonCount(2, 'data');

        $this->assertSame([(string) $newest->id, (string) $middle->id], [
            $first->json('data.0.id'),
            $first->json('data.1.id'),
        ]);

        $cursor = $first->json('meta.next_cursor');
        $this->assertIsString($cursor);

        $second = $this->actingAs($user, 'api')
            ->getJson('/api/v1/gallery/albums/'.$album->id.'/media?'.http_build_query([
                'per_page' => 2,
                'cursor' => $cursor,
            ]));

        $second->assertOk()
            ->assertJsonPath('meta.has_more', false)
            ->assertJsonPath('meta.next_cursor', null)
            ->assertJsonPath('data.0.id', (string) $oldest->id)
            ->assertJsonCount(1, 'data');
    }

    public function test_photo_filter_skips_videos(): void
    {
        $user = User::factory()->create();
        $album = Album::create([
            'user_id' => $user->id,
            'name' => 'Photos',
        ]);
        $image = $this->image($user, $album, 'only');
        $this->video($user, $album, 'clip');

        $response = $this->actingAs($user, 'api')
            ->getJson("/api/v1/gallery/albums/{$album->id}/media?type=photo");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $image->id)
            ->assertJsonPath('data.0.type', 'gallery_images');
    }

    private function image(User $user, Album $album, string $name): Image
    {
        return Image::create([
            'user_id' => $user->id,
            'album_id' => $album->id,
            'source' => FileSourceEnum::WEB->value,
            'extension' => 'png',
            'external_url' => "https://cdn.example.com/{$name}.png",
            'width' => 20,
            'height' => 10,
        ]);
    }

    private function video(User $user, Album $album, string $name): Video
    {
        return Video::create([
            'user_id' => $user->id,
            'album_id' => $album->id,
            'source' => FileSourceEnum::DEVICE->value,
            'extension' => 'mp4',
            'original_name' => "{$name}.mp4",
            'external_url' => "userfiles/{$user->id}/videos/{$album->id}/{$name}.mp4",
            'width' => 640,
            'height' => 360,
            'duration' => '00:00:03',
        ]);
    }
}
