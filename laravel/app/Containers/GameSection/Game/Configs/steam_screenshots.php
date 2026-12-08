<?php

declare(strict_types=1);

return [
    'disk' => env('STEAM_SCREENSHOTS_DISK', 'steam_screenshots'),
    'drive' => env('STEAM_SCREENSHOTS_DRIVE', 'D'),
    // Folder that contains {appid}/screenshots and {appid}/screenshots/thumbnails.
    'root_folder' => env(
        'STEAM_SCREENSHOTS_ROOT',
        'D:\\Steam\\userdata\\36772723\\760\\remote',
    ),
    'screenshots_dirname' => 'screenshots',
    'thumbnails_dirname' => 'thumbnails',
];
