<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\Support;

use App\Ship\Helpers\WindowsDiskRoot;
use App\Ship\Helpers\WindowsPathHelper;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class GameScreenshotPath
{
    /**
     * @var list<string>
     */
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public static function disk(): string
    {
        return (string) config('steam_screenshots.disk', 'steam_screenshots');
    }

    public static function rootFolder(): string
    {
        return (string) config(
            'steam_screenshots.root_folder',
            'D:\\Steam\\userdata\\36772723\\760\\remote',
        );
    }

    public static function screenshotsDirectory(int $appId): ?string
    {
        if ($appId < 1) {
            return null;
        }

        try {
            return WindowsPathHelper::assertReadableDirectory(
                self::screenshotsWindowsPath($appId),
                self::disk(),
                self::rootFolder(),
            );
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public static function absoluteFile(int $appId, string $filename, bool $thumbnail): string
    {
        $safeName = self::safeFilename($filename);
        $directory = self::screenshotsDirectory($appId);
        if ($directory === null || $safeName === null) {
            throw new NotFoundHttpException('Screenshot was not found.');
        }

        $candidates = $thumbnail
            ? [
                $directory.DIRECTORY_SEPARATOR.self::thumbnailsDirname().DIRECTORY_SEPARATOR.$safeName,
                $directory.DIRECTORY_SEPARATOR.$safeName,
            ]
            : [$directory.DIRECTORY_SEPARATOR.$safeName];

        foreach ($candidates as $candidate) {
            $real = realpath($candidate);
            if ($real !== false && is_file($real) && WindowsDiskRoot::contains($directory, $real)) {
                return $real;
            }
        }

        throw new NotFoundHttpException('Screenshot was not found.');
    }

    public static function isImageFilename(string $filename): bool
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return in_array($extension, self::EXTENSIONS, true) && self::safeFilename($filename) !== null;
    }

    public static function screenshotsWindowsPath(int $appId): string
    {
        $dirname = trim((string) config('steam_screenshots.screenshots_dirname', 'screenshots'), '\\/');

        return rtrim(WindowsPathHelper::normalizeWindows(self::rootFolder()), '\\')
            .'\\'.$appId
            .'\\'.$dirname;
    }

    public static function thumbnailsDirname(): string
    {
        $name = trim((string) config('steam_screenshots.thumbnails_dirname', 'thumbnails'), '\\/');

        return $name !== '' ? $name : 'thumbnails';
    }

    public static function safeFilename(string $filename): ?string
    {
        $filename = trim(str_replace('\\', '/', $filename));
        if ($filename === '' || str_contains($filename, '/') || $filename !== basename($filename)) {
            return null;
        }

        if (!preg_match('/\A[A-Za-z0-9._-]+\z/', $filename)) {
            return null;
        }

        return $filename;
    }
}
