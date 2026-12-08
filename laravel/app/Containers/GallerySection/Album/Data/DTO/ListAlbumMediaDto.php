<?php declare(strict_types=1);

namespace App\Containers\GallerySection\Album\Data\DTO;

use App\Ship\Parents\DTO\Data;

class ListAlbumMediaDto extends Data
{
    public int $per_page = 30;

    public ?string $cursor = null;

    public string $direction = 'desc';

    public ?string $type = null;

    public function __construct()
    {
    }
}
