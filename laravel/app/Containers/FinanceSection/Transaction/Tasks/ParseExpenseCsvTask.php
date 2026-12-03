<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tasks;

use App\Containers\FinanceSection\Transaction\Data\DTO\ExpenseCsvRowDto;
use App\Containers\FinanceSection\Transaction\Enums\ExpenseCsvColumn;
use App\Containers\FinanceSection\Transaction\Exceptions\ExpenseCsvException;
use App\Containers\FinanceSection\Transaction\Support\ExpenseCsvRowMapper;
use App\Ship\Parents\Tasks\Task as ParentTask;
use App\Ship\Support\Csv\CsvParseException;
use App\Ship\Support\Csv\CsvReader;
use Illuminate\Validation\ValidationException;

class ParseExpenseCsvTask extends ParentTask
{
    public function __construct(
        private readonly CsvReader $csvReader,
        private readonly ExpenseCsvRowMapper $expenseCsvRowMapper,
    ) {}

    /**
     * @return list<ExpenseCsvRowDto>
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
            $column = ExpenseCsvColumn::fromHeader($header);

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

        foreach (ExpenseCsvColumn::cases() as $column) {
            if (! isset($headers[$column->value])) {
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

        foreach ($document->rows as $csvRow) {
            $canonical = [];

            foreach ($headers as $column => $header) {
                $canonical[$column] = $csvRow->values[$header] ?? '';
            }

            try {
                $rows[] = $this->expenseCsvRowMapper->map($canonical, $csvRow->line);
            } catch (ExpenseCsvException $exception) {
                $errors[] = $exception->getMessage();
            }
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
