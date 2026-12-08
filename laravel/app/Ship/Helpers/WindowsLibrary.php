<?php

declare(strict_types=1);

namespace App\Ship\Helpers;

final class WindowsLibrary
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $disk,
        public readonly string $rootFolder,
    ) {}
}
