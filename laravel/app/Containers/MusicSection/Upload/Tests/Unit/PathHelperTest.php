<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Upload\Tests\Unit;

use App\Containers\MusicSection\Upload\Helpers\PathHelper;
use Tests\TestCase;

class PathHelperTest extends TestCase
{
    public function test_rebase_keeps_the_relative_tail(): void
    {
        $rebased = PathHelper::rebase(
            'F:\\Music\\Metallica\\Kill Em All\\CD2\\02.mp3',
            'F:\\Music\\Metallica',
            'F:\\Music\\Metal'
        );

        $this->assertSame('F:\\Music\\Metal\\Kill Em All\\CD2\\02.mp3', $rebased);
    }

    public function test_rebase_is_case_insensitive_and_returns_null_outside_the_root(): void
    {
        $this->assertSame(
            'F:\\Music\\Metal\\Kill Em All',
            PathHelper::rebase('f:\\music\\metallica\\Kill Em All', 'F:\\Music\\Metallica', 'F:\\Music\\Metal')
        );

        $this->assertNull(PathHelper::rebase(
            'F:\\Music\\Other\\feat.mp3',
            'F:\\Music\\Metallica',
            'F:\\Music\\Metal'
        ));
    }

    public function test_common_directory_stops_at_the_shared_folder(): void
    {
        $common = PathHelper::commonDirectory([
            'F:\\Music\\Metallica\\Kill Em All\\01.mp3',
            'F:\\Music\\Metallica\\Kill Em All\\CD2\\02.mp3',
        ]);

        $this->assertSame('F:\\Music\\Metallica\\Kill Em All', $common);
        $this->assertNull(PathHelper::commonDirectory([
            'F:\\Music\\Metallica\\01.mp3',
            'D:\\Other\\01.mp3',
        ]));
    }
}
