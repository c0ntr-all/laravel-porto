<?php declare(strict_types=1);

return [
    'disk' => env('GALLERY_DISK', 'public'),

    'default' => [
        /*
        |--------------------------------------------------------------------------
        | Допустимые MIME-типы
        |--------------------------------------------------------------------------
        |
        | Список MIME-типов, которые разрешено загружать в контейнере Image.
        |
        */
        'allowed_mimes' => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/svg'
        ],

        /*
        |--------------------------------------------------------------------------
        | Максимальный размер файла
        |--------------------------------------------------------------------------
        |
        | Размер указывается в килобайтах (10240 = 10 МБ)
        |
        */
        'max_file_size' => 15360,

        /*
        |--------------------------------------------------------------------------
        | Маска хранения файлов
        |--------------------------------------------------------------------------
        |
        | Путь относительно storage/app/public
        |
        */
        'mask' => [
            'base' => 'userfiles/{user_id}/images/{album_id}/{file_id}.{ext}',
            'list_thumb' => 'userfiles/{user_id}/images/{album_id}/thumbnails/{file_id}_list_thumbnail.{ext}',
            'preview_thumb' => 'userfiles/{user_id}/images/{album_id}/thumbnails/{file_id}_preview_thumbnail.{ext}',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Локальный диск Windows (F:\Images и аналоги)
    |--------------------------------------------------------------------------
    |
    | Путь хранится как Windows-путь, а сервер резолвит его через смонтированный диск.
    |
    */
    'windows' => [
        'disk' => env('GALLERY_WINDOWS_DISK', 'windows_f'),
        'drive' => env('GALLERY_WINDOWS_DRIVE', 'F'),
        'root_folder' => env('WINDOWS_IMAGES_ROOT_FOLDER', 'F:\\Images\\'),
        // Extra computer folders besides F:\Images. Each entry has its own disk.
        'libraries' => [
            [
                'key' => 'steam_screenshots',
                'label' => 'Steam screenshots',
                'disk' => env('STEAM_SCREENSHOTS_DISK', 'steam_screenshots'),
                'root_folder' => env(
                    'STEAM_SCREENSHOTS_ROOT',
                    'D:\\Steam\\userdata\\36772723\\760\\remote',
                ),
            ],
        ],
    ],
];
