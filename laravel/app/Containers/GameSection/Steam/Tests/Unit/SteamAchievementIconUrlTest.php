<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Steam\Tests\Unit;

use App\Containers\GameSection\Steam\Support\SteamAchievementIconUrl;
use Tests\TestCase;

class SteamAchievementIconUrlTest extends TestCase
{
    public function test_builds_cdn_url_from_achievement_file_name(): void
    {
        config()->set(
            'steam_web_api.achievement_icon_url',
            'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps',
        );

        $this->assertSame(
            'https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/3010850/ff9f928e37583a0eb0d02095756f2b5508aa0499.jpg',
            SteamAchievementIconUrl::fromFilename(3010850, 'ff9f928e37583a0eb0d02095756f2b5508aa0499.jpg'),
        );
    }

    public function test_rejects_empty_and_unsafe_file_names(): void
    {
        $this->assertNull(SteamAchievementIconUrl::fromFilename(3010850, null));
        $this->assertNull(SteamAchievementIconUrl::fromFilename(3010850, ''));
        $this->assertNull(SteamAchievementIconUrl::fromFilename(3010850, '../secret.jpg'));
        $this->assertNull(SteamAchievementIconUrl::fromFilename(0, 'icon.jpg'));
    }
}
