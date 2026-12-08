<?php

declare(strict_types=1);

namespace App\Containers\GallerySection\Image\UI\Actions;

use App\Containers\GallerySection\Image\UI\API\Requests\ListComputerLibrariesRequest;
use App\Ship\Helpers\WindowsLibraries;
use App\Ship\Helpers\WindowsPathHelper;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class ListComputerLibrariesAction extends BaseAction
{
    public function asController(ListComputerLibrariesRequest $request): JsonResponse
    {
        $libraries = [];
        foreach (WindowsLibraries::all() as $library) {
            try {
                $path = WindowsPathHelper::normalizeWindows($library->rootFolder);
            } catch (\InvalidArgumentException) {
                continue;
            }

            $libraries[] = [
                'key' => $library->key,
                'label' => $library->label,
                'path' => $path,
            ];
        }

        return response()->json([
            'data' => $libraries,
        ]);
    }
}
