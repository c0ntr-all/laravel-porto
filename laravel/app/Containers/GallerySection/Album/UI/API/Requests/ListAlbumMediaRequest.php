<?php declare(strict_types=1);

namespace App\Containers\GallerySection\Album\UI\API\Requests;

use App\Ship\Parents\Requests\AuthenticatedRequest;

class ListAlbumMediaRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'cursor' => ['sometimes', 'nullable', 'string'],
            'sort' => ['sometimes', 'string', 'in:created_at,-created_at'],
            'type' => ['sometimes', 'string', 'in:photo,video'],
        ];
    }
}
