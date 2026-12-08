<?php

declare(strict_types=1);

namespace App\Ship\Tests\Unit;

use App\Ship\Helpers\ScreenshotFilenameDate;
use PHPUnit\Framework\TestCase;

class ScreenshotFilenameDateTest extends TestCase
{
    public function test_it_reads_compact_and_dashed_screenshot_names(): void
    {
        $this->assertSame(
            '2021-08-20 21:58:10',
            ScreenshotFilenameDate::fromPath('20210820215810_1.jpg'),
        );
        $this->assertSame(
            '2015-02-20',
            ScreenshotFilenameDate::fromPath('D:\\Steam\\remote\\220\\screenshots\\2015-02-20_00001.jpg'),
        );
        $this->assertNull(ScreenshotFilenameDate::fromPath('shot.jpg'));
        $this->assertNull(ScreenshotFilenameDate::fromPath('20211340215810_1.jpg'));
    }
}
