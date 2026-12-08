<?php declare(strict_types=1);

namespace App\Containers\GallerySection\Image\UI\API\Requests;

use App\Containers\GallerySection\Image\Enums\ImageMimeEnum;
use App\Ship\Parents\Requests\AuthenticatedRequest;
use App\Ship\Rules\ValidateWindowsLibraryFilePath;

class UploadImagesFromWindowsRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'paths' => 'required|array|min:1',
            'paths.*' => [
                'required',
                'string',
                new ValidateWindowsLibraryFilePath(ImageMimeEnum::libraryExtensions()),
            ],
        ];
    }
}
