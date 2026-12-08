<?php declare(strict_types=1);

namespace App\Containers\GallerySection\Image\Tasks;

use App\Containers\GallerySection\Image\Models\Image;
use App\Ship\Enums\FileSourceEnum;
use App\Ship\Helpers\WindowsLibraries;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ResolveImageFilePathTask extends ParentTask
{
    public function run(Image $image): string
    {
        return match ($image->source) {
            FileSourceEnum::DEVICE->value => $this->devicePath($image),
            FileSourceEnum::WINDOWS->value => $this->windowsPath($image),
            default => throw new NotFoundHttpException('Image is not stored as a local file.'),
        };
    }

    private function devicePath(Image $image): string
    {
        $disk = Storage::disk((string) config('image.disk', 'public'));
        $relative = $image->relativePath('base');
        $absolute = $disk->path($relative);

        if (!is_file($absolute)) {
            throw new NotFoundHttpException('Image file was not found on disk.');
        }

        return $absolute;
    }

    private function windowsPath(Image $image): string
    {
        if ($image->external_url === null || trim($image->external_url) === '') {
            throw new NotFoundHttpException('Image has no local file path.');
        }

        try {
            return WindowsLibraries::assertFile($image->external_url);
        } catch (\InvalidArgumentException) {
            throw new NotFoundHttpException('Image file was not found on disk.');
        }
    }
}
