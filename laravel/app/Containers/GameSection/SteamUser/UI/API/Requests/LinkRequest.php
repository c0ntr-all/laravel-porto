<?php

declare(strict_types=1);

namespace App\Containers\GameSection\SteamUser\UI\API\Requests;

use App\Ship\Parents\Requests\AuthenticatedRequest;

class LinkRequest extends AuthenticatedRequest
{
    public function rules(): array
    {
        return [
            'steam_id' => ['required', 'string', 'regex:/^7656119\d{10}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'steam_id.regex' => 'Steam ID должен состоять из 17 цифр и начинаться с 7656119.',
        ];
    }
}
