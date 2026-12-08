<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\UI\API\Requests;

use App\Ship\Parents\Requests\AuthenticatedRequest;

class GetGameScreenshotFileRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [];
    }
}
