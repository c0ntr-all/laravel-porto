<?php declare(strict_types=1);

namespace App\Containers\MovieSection\Folder\Tasks;

use App\Containers\MovieSection\Folder\Data\DTO\FolderMovieCsvRowDto;
use App\Containers\MovieSection\Folder\Enums\FolderMovieCsvColumn;
use App\Containers\MovieSection\Folder\Exceptions\FolderMovieCsvException;
use App\Containers\MovieSection\Folder\Support\FolderMovieCsvRowMapper;
use App\Ship\Parents\Tasks\Task as ParentTask;
use App\Ship\Support\Csv\CsvParseException;
use App\Ship\Support\Csv\CsvReader;
use Illuminate\Validation\ValidationException;

class ParseFolderMoviesCsvTask extends ParentTask
{
    public function __construct(
        private readonly CsvReader $csvReader,
        private readonly FolderMovieCsvRowMapper $folderMovieCsvRowMapper,
    ) {
    }

    /**
     * @return list<FolderMovieCsvRowDto>
     */
    public function run(string $contents): array
    {
        try {
            $document = $this->csvReader->readString($contents);
        } catch (CsvParseException $exception) {
            throw ValidationException::withMessages([
                'file' => $exception->getMessage(),
            ]);
        }

        $errors = [];
        $headers = [];

        foreach ($document->headers as $header) {
            $column = FolderMovieCsvColumn::fromHeader($header);

            if ($column === null) {
                continue;
            }

            if (isset($headers[$column->value])) {
                $errors[] = 'Колонка «'.$column->label().'» указана больше одного раза.';
                continue;
            }

            $headers[$column->value] = $header;
        }

        $missing = [];

        foreach (FolderMovieCsvColumn::cases() as $column) {
            if (!isset($headers[$column->value])) {
                $missing[] = $column->label();
            }
        }

        if ($missing !== []) {
            $errors[] = 'В файле нет колонок: '.implode(', ', $missing).'.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        $rows = [];
        $seen = [];

        foreach ($document->rows as $csvRow) {
            $canonical = [];

            foreach ($headers as $column => $header) {
                $canonical[$column] = $csvRow->values[$header] ?? '';
            }

            try {
                $row = $this->folderMovieCsvRowMapper->map($canonical, $csvRow->line);
            } catch (FolderMovieCsvException $exception) {
                $errors[] = $exception->getMessage();
                continue;
            }

            if (isset($seen[$row->kpId])) {
                $errors[] = 'Строка '.$row->line.': id '.$row->kpId.' повторяется.';
                continue;
            }

            $seen[$row->kpId] = true;
            $rows[] = $row;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'В файле нет строк для импорта.',
            ]);
        }

        return $rows;
    }
}
