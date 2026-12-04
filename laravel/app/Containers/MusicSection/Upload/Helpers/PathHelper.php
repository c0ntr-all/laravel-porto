<?php declare(strict_types=1);

namespace App\Containers\MusicSection\Upload\Helpers;

use App\Ship\Helpers\WindowsDiskRoot;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class PathHelper
{
    public static function normalizeWindows(string $path): string
    {
        $path = str_replace('/', '\\', trim($path));
        $path = preg_replace('/\\\\+/', '\\', $path) ?? $path;

        if (!preg_match('/^([A-Za-z]):\\\\(.*)$/', $path, $matches)) {
            throw new InvalidArgumentException('Path must be an absolute Windows path, e.g. F:\\Music\\Artist');
        }

        $drive = strtoupper($matches[1]);
        $relative = rtrim($matches[2], '\\');

        return $drive . ':\\' . $relative;
    }

    public static function toLinux(string $windowsPath): string
    {
        $windowsPath = self::normalizeWindows($windowsPath);
        $drive = strtoupper($windowsPath[0]);
        $configuredDrive = strtoupper((string) config('music_upload.drive', 'F'));

        if ($drive !== $configuredDrive) {
            throw new InvalidArgumentException("Only {$configuredDrive}: drive is mounted for the music library.");
        }

        if (PHP_OS_FAMILY === 'Windows') {
            return $windowsPath;
        }

        $relative = str_replace('\\', '/', substr($windowsPath, 3));

        return Storage::disk(self::disk())->path($relative);
    }

    public static function toWindows(string $linuxPath): string
    {
        $normalizedLinux = str_replace('\\', '/', $linuxPath);
        $root = rtrim(str_replace('\\', '/', Storage::disk(self::disk())->path('')), '/');

        if (preg_match('/^[A-Za-z]:\\\\/', str_replace('/', '\\', $linuxPath))) {
            return self::normalizeWindows($linuxPath);
        }

        if (!str_starts_with($normalizedLinux, $root)) {
            throw new InvalidArgumentException('Linux path is outside of the mounted music library disk.');
        }

        $relative = ltrim(substr($normalizedLinux, strlen($root)), '/');
        $drive = strtoupper((string) config('music_upload.drive', 'F'));

        return self::normalizeWindows($drive . ':\\' . str_replace('/', '\\', $relative));
    }

    public static function exists(string $linuxPath): bool
    {
        return is_dir($linuxPath) || is_file($linuxPath);
    }

    public static function basename(string $windowsPath): string
    {
        $normalized = self::normalizeWindows($windowsPath);

        return basename(str_replace('\\', '/', $normalized));
    }

    public static function join(string $directory, string $name): string
    {
        $directory = self::normalizeWindows($directory);
        $name = trim(str_replace('/', '\\', $name), '\\');

        return self::normalizeWindows($directory . '\\' . $name);
    }

    /**
     * Move $path from $oldRoot onto $newRoot, keeping the relative tail.
     * Returns null when $path is not inside $oldRoot.
     */
    public static function rebase(string $path, string $oldRoot, string $newRoot): ?string
    {
        try {
            $path = self::normalizeWindows($path);
            $oldRoot = self::normalizeWindows($oldRoot);
            $newRoot = self::normalizeWindows($newRoot);
        } catch (InvalidArgumentException) {
            return null;
        }

        if (strcasecmp($path, $oldRoot) === 0) {
            return $newRoot;
        }

        $prefix = $oldRoot . '\\';
        if (!str_starts_with(strtolower($path), strtolower($prefix))) {
            return null;
        }

        return self::normalizeWindows($newRoot . '\\' . substr($path, strlen($prefix)));
    }

    /**
     * Longest shared directory of the given Windows file paths.
     *
     * @param list<string|null> $windowsPaths
     */
    public static function commonDirectory(array $windowsPaths): ?string
    {
        $directories = [];

        foreach ($windowsPaths as $path) {
            if (!is_string($path) || trim($path) === '') {
                continue;
            }

            try {
                $directories[] = self::dirname($path);
            } catch (InvalidArgumentException) {
                continue;
            }
        }

        if ($directories === []) {
            return null;
        }

        $split = array_map(
            static fn (string $directory): array => explode('\\', $directory),
            $directories
        );
        $length = min(array_map('count', $split));
        $common = [];

        for ($index = 0; $index < $length; $index++) {
            $segment = $split[0][$index];

            foreach ($split as $parts) {
                if (strcasecmp($parts[$index], $segment) !== 0) {
                    break 2;
                }
            }

            $common[] = $segment;
        }

        if (count($common) < 2) {
            return null;
        }

        try {
            return self::normalizeWindows(implode('\\', $common));
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public static function dirname(string $windowsPath): string
    {
        $normalized = self::normalizeWindows($windowsPath);
        $dir = dirname(str_replace('\\', '/', $normalized));

        return self::normalizeWindows(str_replace('/', '\\', $dir));
    }

    public static function libraryRootWindows(): string
    {
        return self::normalizeWindows((string) config('music_upload.root_path', 'F:\\Music'));
    }

    public static function isInsideLibrary(string $windowsPath): bool
    {
        $path = strtolower(self::normalizeWindows($windowsPath));
        $root = strtolower(rtrim(self::libraryRootWindows(), '\\'));

        return $path === $root || str_starts_with($path, $root . '\\');
    }

    public static function resolveLibraryDirectory(string $windowsPath): string
    {
        $windowsPath = self::normalizeWindows($windowsPath);

        if (!self::isInsideLibrary($windowsPath)) {
            throw new InvalidArgumentException('Path must be inside the music library root.');
        }

        $linuxPath = self::toLinux($windowsPath);
        $realPath = realpath($linuxPath);

        if ($realPath === false || !is_dir($realPath)) {
            throw new InvalidArgumentException('The chosen catalog does not exist.');
        }

        $rootReal = realpath(self::toLinux(self::libraryRootWindows()));
        if ($rootReal === false) {
            throw new InvalidArgumentException('The chosen catalog does not exist.');
        }

        if (!WindowsDiskRoot::contains($rootReal, $realPath)) {
            throw new InvalidArgumentException('Path must be inside the music library root.');
        }

        return $realPath;
    }

    private static function disk(): string
    {
        return (string) config('music_upload.disk', 'windows_f');
    }
}
