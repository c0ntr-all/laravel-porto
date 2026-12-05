<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Movie\UI\API\Requests;

use App\Ship\Parents\Requests\AuthenticatedRequest;

class RateMovieRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'rate' => ['required', 'integer', 'between:1,10'],
        ];
    }
}
