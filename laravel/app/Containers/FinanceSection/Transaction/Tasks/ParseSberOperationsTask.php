<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Tasks;

use App\Containers\FinanceSection\Transaction\Data\DTO\SberOperationRow;
use App\Containers\FinanceSection\Transaction\Exceptions\SberOperationJsonException;
use App\Containers\FinanceSection\Transaction\Support\SberOperationJsonMapper;
use App\Ship\Parents\Tasks\Task as ParentTask;
use App\Ship\Support\Jsonl\JsonlParseException;
use App\Ship\Support\Jsonl\JsonlReader;
use Illuminate\Validation\ValidationException;

class ParseSberOperationsTask extends ParentTask
{
    public function __construct(
        private readonly JsonlReader $jsonlReader,
        private readonly SberOperationJsonMapper $sberOperationJsonMapper,
    ) {}

    /**
     * @return list<SberOperationRow>
     */
    public function run(string $contents): array
    {
        try {
            $document = $this->jsonlReader->readString($contents);
        } catch (JsonlParseException $exception) {
            throw ValidationException::withMessages([
                'file' => $exception->getMessage(),
            ]);
        }

        $errors = [];
        $rows = [];
        $seen = [];

        foreach ($document as $jsonlRow) {
            try {
                $row = $this->sberOperationJsonMapper->map($jsonlRow->values, $jsonlRow->line);
            } catch (SberOperationJsonException $exception) {
                $errors[] = $exception->getMessage();

                continue;
            }

            if (isset($seen[$row->externalId])) {
                $errors[] = 'Строка '.$row->line.': uohId «'.$row->externalId.'» повторяется в файле.';

                continue;
            }

            $seen[$row->externalId] = true;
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
