<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Steam\Data\DTO;

use App\Ship\Parents\DTO\Data;

class SteamUserStatDto extends Data
{
    public function __construct(
        public string $name,
        public int $value,
    ) {}

    /**
     * @param  array<string, mixed>  $stat
     */
    public static function fromApi(array $stat): ?self
    {
        $name = $stat['name'] ?? null;
        if (! is_string($name) || trim($name) === '') {
            return null;
        }

        $value = $stat['value'] ?? null;
        if (! is_numeric($value)) {
            return null;
        }

        $int = (int) round((float) $value);
        if ($int < 0) {
            $int = 0;
        }
        if ($int > 4294967295) {
            $int = 4294967295;
        }

        return new self(trim($name), $int);
    }
}
