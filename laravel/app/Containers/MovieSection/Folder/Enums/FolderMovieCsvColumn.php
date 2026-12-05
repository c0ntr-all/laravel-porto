<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Folder\Enums;

enum FolderMovieCsvColumn: string
{
    case ID = 'id';
    case DATETIME = 'datetime';

    public function label(): string
    {
        return $this->value;
    }

    public static function fromHeader(string $header): ?self
    {
        $normalized = mb_strtolower(trim($header));

        foreach (self::cases() as $case) {
            if ($case->value === $normalized) {
                return $case;
            }
        }

        return null;
    }
}
