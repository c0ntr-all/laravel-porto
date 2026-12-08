<?php

declare(strict_types=1);

namespace App\Containers\GallerySection\Image\UI\API\Requests;

use App\Ship\Parents\Requests\AuthenticatedRequest;

class ListComputerLibrariesRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [];
    }
}
