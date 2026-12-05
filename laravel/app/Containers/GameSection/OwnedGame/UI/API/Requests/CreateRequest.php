<?php

declare(strict_types=1);

namespace App\Containers\GameSection\OwnedGame\UI\API\Requests;

use App\Ship\Parents\Requests\AuthenticatedRequest;

class CreateRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'game_id' => 'required|integer|min:1|exists:games,id',
        ];
    }
}
