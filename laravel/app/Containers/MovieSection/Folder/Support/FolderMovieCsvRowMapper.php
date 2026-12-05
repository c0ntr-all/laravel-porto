<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Folder\Support;

use App\Containers\MovieSection\Folder\Data\DTO\FolderMovieCsvRowDto;
use App\Containers\MovieSection\Folder\Enums\FolderMovieCsvColumn;
use App\Containers\MovieSection\Folder\Exceptions\FolderMovieCsvException;
use App\Ship\Support\Csv\Contracts\CsvRowMapper;
use DateTimeImmutable;
use Illuminate\Support\Carbon;

/**
 * @implements CsvRowMapper<FolderMovieCsvRowDto>
 */
final class FolderMovieCsvRowMapper implements CsvRowMapper
{
    public function map(array $row, int $line): FolderMovieCsvRowDto
    {
        return new FolderMovieCsvRowDto(
            line: $line,
            kpId: $this->kpId($row[FolderMovieCsvColumn::ID->value] ?? '', $line),
            addedAt: $this->addedAt($row[FolderMovieCsvColumn::DATETIME->value] ?? '', $line),
        );
    }

    private function kpId(string $value, int $line): int
    {
        $value = trim($value);

        if ($value === '' || preg_match('/^\d+$/', $value) !== 1) {
            throw new FolderMovieCsvException('Строка '.$line.': id «'.$value.'» должен быть целым числом.');
        }

        $id = (int) $value;

        if ($id < 1 || $id > 4294967295) {
            throw new FolderMovieCsvException('Строка '.$line.': id «'.$value.'» должен быть целым числом.');
        }

        return $id;
    }

    private function addedAt(string $value, int $line): Carbon
    {
        $value = trim($value);
        $formats = [
            'd.m.Y, H:i:s',
            'd.m.Y, H:i',
            'j.n.Y, H:i:s',
            'j.n.Y, H:i',
            'd.m.Y H:i:s',
            'd.m.Y H:i',
            'j.n.Y H:i:s',
            'j.n.Y H:i',
            'Y-m-d H:i:s',
            'Y-m-d H:i',
            'd.m.Y',
            'j.n.Y',
            'Y-m-d',
        ];

        foreach ($formats as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            $failed = $date === false
                || ($errors !== false && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0))
                || $date->format($format) !== $value;

            if ($failed) {
                continue;
            }

            return Carbon::instance($date);
        }

        throw new FolderMovieCsvException(
            'Строка '.$line.': datetime «'.$value.'» должна быть в формате дд.мм.гггг, чч:мм.'
        );
    }
}
