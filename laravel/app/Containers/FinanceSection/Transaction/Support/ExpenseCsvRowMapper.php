<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Support;

use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Data\DTO\ExpenseCsvRowDto;
use App\Containers\FinanceSection\Transaction\Enums\ExpenseCsvColumn;
use App\Containers\FinanceSection\Transaction\Exceptions\ExpenseCsvException;
use App\Ship\Support\Csv\Contracts\CsvRowMapper;
use DateTimeImmutable;

/**
 * @implements CsvRowMapper<ExpenseCsvRowDto>
 */
final class ExpenseCsvRowMapper implements CsvRowMapper
{
    public function map(array $row, int $line): ExpenseCsvRowDto
    {
        $counterparty = $this->requiredName($row, ExpenseCsvColumn::COUNTERPARTY, $line, Counterparty::NAME_MAX_LENGTH);
        $operation = $this->requiredName($row, ExpenseCsvColumn::OPERATION, $line, OperationType::NAME_MAX_LENGTH);

        return ExpenseCsvRowDto::from([
            'line' => $line,
            'occurred_on' => $this->date($row[ExpenseCsvColumn::DATE->value] ?? '', $line),
            'counterparty_name' => $counterparty,
            'operation_name' => $operation,
            'amount' => $this->amount($row[ExpenseCsvColumn::AMOUNT->value] ?? '', $line),
        ]);
    }

    /**
     * @param  array<string, string>  $row
     */
    private function requiredName(array $row, ExpenseCsvColumn $column, int $line, int $maxLength): string
    {
        $value = trim($row[$column->value] ?? '');

        if ($value === '') {
            throw new ExpenseCsvException('Строка '.$line.': колонка «'.$column->label().'» пустая.');
        }

        if (mb_strlen($value) > $maxLength) {
            throw new ExpenseCsvException('Строка '.$line.': колонка «'.$column->label().'» длиннее '.$maxLength.' символов.');
        }

        return $value;
    }

    private function date(string $value, int $line): string
    {
        $value = trim($value);

        foreach (['d.m.Y', 'j.n.Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            $failed = $date === false
                || ($errors !== false && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0))
                || $date->format($format) !== $value;

            if (! $failed) {
                return $date->format('Y-m-d');
            }
        }

        throw new ExpenseCsvException('Строка '.$line.': дата «'.$value.'» должна быть в формате дд.мм.гггг.');
    }

    private function amount(string $value, int $line): string
    {
        $original = trim($value);
        $normalized = str_replace(["\u{00A0}", "\u{202F}", ' '], '', $original);

        if (str_starts_with($normalized, '+')) {
            $normalized = substr($normalized, 1);
        }

        $normalized = $this->normalizeDecimalSeparator($normalized);

        if (! preg_match('/^\d+(\.\d{1,2})?$/', $normalized)) {
            throw new ExpenseCsvException('Строка '.$line.': сумма «'.$original.'» должна быть положительным числом.');
        }

        $amount = number_format((float) $normalized, 2, '.', '');

        if ((float) $amount <= 0) {
            throw new ExpenseCsvException('Строка '.$line.': сумма должна быть больше нуля.');
        }

        return $amount;
    }

    private function normalizeDecimalSeparator(string $value): string
    {
        $lastComma = strrpos($value, ',');
        $lastDot = strrpos($value, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                return str_replace(',', '.', str_replace('.', '', $value));
            }

            return str_replace(',', '', $value);
        }

        if ($lastComma !== false) {
            return str_replace(',', '.', $value);
        }

        return $value;
    }
}
