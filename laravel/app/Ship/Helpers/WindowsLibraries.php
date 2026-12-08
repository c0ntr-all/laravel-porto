<?php

declare(strict_types=1);

namespace App\Ship\Helpers;

use InvalidArgumentException;

/**
 * Computer folders the gallery may read. The first library is F:\Images.
 * Extra libraries (Steam screenshots and others) come from image.windows.libraries.
 */
final class WindowsLibraries
{
    /**
     * @return list<WindowsLibrary>
     */
    public static function all(): array
    {
        $libraries = [
            new WindowsLibrary(
                'images',
                'Images',
                (string) config('image.windows.disk', 'windows_f'),
                (string) config('image.windows.root_folder', config('app.windows_images_root_folder', 'F:\\Images\\')),
            ),
        ];

        $extra = config('image.windows.libraries', []);
        if (!is_array($extra)) {
            return $libraries;
        }

        foreach ($extra as $item) {
            if (!is_array($item)) {
                continue;
            }

            $root = trim((string) ($item['root_folder'] ?? ''));
            $disk = trim((string) ($item['disk'] ?? ''));
            if ($root === '' || $disk === '') {
                continue;
            }

            $key = trim((string) ($item['key'] ?? ''));
            $libraries[] = new WindowsLibrary(
                $key !== '' ? $key : $disk,
                trim((string) ($item['label'] ?? $key)) ?: $disk,
                $disk,
                $root,
            );
        }

        return $libraries;
    }

    public static function match(string $windowsPath): ?WindowsLibrary
    {
        try {
            $normalized = WindowsPathHelper::normalizeWindows($windowsPath);
        } catch (InvalidArgumentException) {
            return null;
        }

        $matches = [];
        foreach (self::all() as $library) {
            if (WindowsPathHelper::isUnderRoot($normalized, $library->rootFolder)) {
                $matches[] = $library;
            }
        }

        if ($matches === []) {
            return null;
        }

        usort($matches, static function (WindowsLibrary $left, WindowsLibrary $right): int {
            return strlen($right->rootFolder) <=> strlen($left->rootFolder);
        });

        return $matches[0];
    }

    public static function assertFile(string $windowsPath): string
    {
        $library = self::match($windowsPath);
        if ($library === null) {
            throw new InvalidArgumentException('Path is outside of the allowed root folder.');
        }

        return WindowsPathHelper::assertReadableFile($windowsPath, $library->disk, $library->rootFolder);
    }

    public static function assertDirectory(string $windowsPath): string
    {
        $library = self::match($windowsPath);
        if ($library === null) {
            throw new InvalidArgumentException('Path is outside of the allowed root folder.');
        }

        return WindowsPathHelper::assertReadableDirectory($windowsPath, $library->disk, $library->rootFolder);
    }
}
