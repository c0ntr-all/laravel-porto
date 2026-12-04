<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Support;

use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Data\DTO\SberBonusRow;
use App\Containers\FinanceSection\Transaction\Data\DTO\SberOperationRow;
use App\Containers\FinanceSection\Transaction\Enums\TransactionPaymentTypeEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionStateEnum;
use App\Containers\FinanceSection\Transaction\Exceptions\SberOperationJsonException;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use DateTimeImmutable;

/**
 * Maps one Sber operation JSON object onto a finance transaction.
 * operationAmount is stored as-is, including its sign.
 */
final class SberOperationJsonMapper
{
    /**
     * @param  array<string, mixed>  $row
     */
    public function map(array $row, int $line): SberOperationRow
    {
        $externalId = $this->requiredString($row, 'uohId', $line, Transaction::EXTERNAL_ID_MAX_LENGTH);
        $correspondent = $this->requiredString($row, 'correspondent', $line, Correspondent::NAME_MAX_LENGTH);
        $operationName = $this->requiredString($row, 'description', $line, OperationType::NAME_MAX_LENGTH);
        [$date, $time] = $this->dateTime($row['date'] ?? null, $line);
        [$amount, $currency] = $this->operationAmount($row, $line);

        return new SberOperationRow(
            line: $line,
            isNfc: $this->nfc($row, $line),
            balanceAfter: $this->balance($row, $line),
            externalId: $externalId,
            correspondentName: $correspondent,
            date: $date,
            time: $time,
            operationName: $operationName,
            card: $this->card($row, $line),
            amount: $amount,
            currency: $currency,
            state: $this->state($row, $line),
            paymentType: $this->paymentType($row, $line),
            bonuses: $this->bonuses($row, $line),
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function nfc(array $row, int $line): bool
    {
        $attributes = $row['attributes'] ?? [];

        if (! is_array($attributes) || ! array_key_exists('nfc', $attributes)) {
            return false;
        }

        $nfc = $attributes['nfc'];

        if (! is_bool($nfc)) {
            throw new SberOperationJsonException('Строка '.$line.': attributes.nfc должно быть логическим значением.');
        }

        return $nfc;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function balance(array $row, int $line): ?string
    {
        if (! array_key_exists('billingAmount', $row) || $row['billingAmount'] === null) {
            return null;
        }

        if (! is_array($row['billingAmount'])) {
            throw new SberOperationJsonException('Строка '.$line.': billingAmount должен быть объектом.');
        }

        if (! array_key_exists('amount', $row['billingAmount'])) {
            return null;
        }

        return $this->money($row['billingAmount']['amount'], $line, 'billingAmount.amount');
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function card(array $row, int $line): ?string
    {
        $displayed = $this->displayedValue($row['fromResource'] ?? null)
            ?? $this->displayedValue($row['toResource'] ?? null);

        if ($displayed === null) {
            return null;
        }

        if (mb_strlen($displayed) > Transaction::CARD_MAX_LENGTH) {
            throw new SberOperationJsonException('Строка '.$line.': имя карты длиннее '.Transaction::CARD_MAX_LENGTH.' символов.');
        }

        return $displayed;
    }

    private function displayedValue(mixed $resource): ?string
    {
        if (! is_array($resource)) {
            return null;
        }

        $value = trim((string) ($resource['displayedValue'] ?? ''));

        return $value === '' ? null : $value;
    }

    /**
     * Отсутствующая или нулевая сумма остаётся NULL: строка нужна для срезов,
     * а в SUM(amount) она не попадает.
     *
     * @param  array<string, mixed>  $row
     * @return array{0: ?string, 1: ?string}
     */
    private function operationAmount(array $row, int $line): array
    {
        $amount = $row['operationAmount'] ?? null;

        if (! is_array($amount)) {
            return [null, null];
        }

        $currency = $this->currencyCode($amount, $line);

        if (! array_key_exists('amount', $amount) || $amount['amount'] === null || $amount['amount'] === '') {
            return [null, $currency];
        }

        $money = $this->money($amount['amount'], $line, 'operationAmount.amount');

        if ((float) $money == 0.0) {
            return [null, $currency];
        }

        return [$money, $currency];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function state(array $row, int $line): TransactionStateEnum
    {
        $state = $row['state'] ?? null;
        $category = is_array($state) ? ($state['category'] ?? null) : null;

        if (! is_string($category) || $category === '') {
            throw new SberOperationJsonException('Строка '.$line.': нет state.category.');
        }

        $resolved = TransactionStateEnum::tryFrom($category);

        if ($resolved === null) {
            throw new SberOperationJsonException('Строка '.$line.': неизвестный статус «'.$category.'».');
        }

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function paymentType(array $row, int $line): ?TransactionPaymentTypeEnum
    {
        if (! array_key_exists('type', $row) || $row['type'] === null || $row['type'] === '') {
            return null;
        }

        if (! is_string($row['type'])) {
            throw new SberOperationJsonException('Строка '.$line.': type должен быть строкой.');
        }

        $resolved = TransactionPaymentTypeEnum::tryFrom($row['type']);

        if ($resolved === null) {
            throw new SberOperationJsonException('Строка '.$line.': неизвестный тип платежа «'.$row['type'].'».');
        }

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<SberBonusRow>
     */
    private function bonuses(array $row, int $line): array
    {
        if (! array_key_exists('bonuses', $row) || $row['bonuses'] === null) {
            return [];
        }

        if (! is_array($row['bonuses']) || ! array_is_list($row['bonuses'])) {
            throw new SberOperationJsonException('Строка '.$line.': bonuses должен быть массивом.');
        }

        $bonuses = [];

        foreach ($row['bonuses'] as $index => $bonus) {
            if (! is_array($bonus)) {
                throw new SberOperationJsonException('Строка '.$line.': бонус '.($index + 1).' должен быть объектом.');
            }

            $mapped = $this->bonus($bonus, $line, $index + 1);

            if ($mapped !== null) {
                $bonuses[] = $mapped;
            }
        }

        return $bonuses;
    }

    /**
     * @param  array<mixed>  $bonus
     */
    private function bonus(array $bonus, int $line, int $index): ?SberBonusRow
    {
        $name = trim((string) ($bonus['currency'] ?? ''));

        if ($name === '') {
            throw new SberOperationJsonException('Строка '.$line.': у бонуса '.$index.' нет currency.');
        }

        if (mb_strlen($name) > 255) {
            throw new SberOperationJsonException('Строка '.$line.': currency бонуса '.$index.' длиннее 255 символов.');
        }

        $income = $this->bonusPart($bonus, 'income', $line);
        $outcome = $this->bonusPart($bonus, 'outcome', $line);

        if ((float) $income == 0.0 && (float) $outcome == 0.0) {
            return null;
        }

        return new SberBonusRow($name, $income, $outcome);
    }

    /**
     * @param  array<mixed>  $bonus
     */
    private function bonusPart(array $bonus, string $field, int $line): string
    {
        if (! array_key_exists($field, $bonus) || $bonus[$field] === null || $bonus[$field] === '') {
            return '0.00';
        }

        return $this->money($bonus[$field], $line, 'bonus.'.$field);
    }

    /**
     * @return array{string, string|null}
     */
    private function dateTime(mixed $value, int $line): array
    {
        if (! is_string($value) || trim($value) === '') {
            throw new SberOperationJsonException('Строка '.$line.': нет date.');
        }

        $parts = explode('T', trim($value), 2);
        $date = $this->date($parts[0], $line);
        $time = isset($parts[1]) && $parts[1] !== '' ? $this->time($parts[1], $line) : null;

        return [$date, $time];
    }

    private function date(string $value, int $line): string
    {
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

        throw new SberOperationJsonException('Строка '.$line.': дата «'.$value.'» должна быть в формате дд.мм.гггг.');
    }

    private function time(string $value, int $line): string
    {
        foreach (['H:i:s', 'G:i:s', 'H:i', 'G:i'] as $format) {
            $time = DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            $failed = $time === false
                || ($errors !== false && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0))
                || $time->format($format) !== $value;

            if (! $failed) {
                return $time->format('H:i:s');
            }
        }

        throw new SberOperationJsonException('Строка '.$line.': время «'.$value.'» должно быть в формате чч:мм:сс.');
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function requiredString(array $row, string $field, int $line, int $maxLength): string
    {
        $value = $row[$field] ?? null;

        if (! is_string($value) || trim($value) === '') {
            throw new SberOperationJsonException('Строка '.$line.': нет '.$field.'.');
        }

        $value = trim($value);

        if (mb_strlen($value) > $maxLength) {
            throw new SberOperationJsonException('Строка '.$line.': '.$field.' длиннее '.$maxLength.' символов.');
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $amount
     */
    private function currencyCode(array $amount, int $line): ?string
    {
        if (! array_key_exists('currencyCode', $amount) || $amount['currencyCode'] === null || $amount['currencyCode'] === '') {
            return null;
        }

        if (! is_string($amount['currencyCode'])) {
            throw new SberOperationJsonException('Строка '.$line.': operationAmount.currencyCode должен быть строкой.');
        }

        $code = strtoupper(trim($amount['currencyCode']));

        if (preg_match('/^[A-Z]{3}$/', $code) !== 1) {
            throw new SberOperationJsonException('Строка '.$line.': валюта «'.$amount['currencyCode'].'» должна быть кодом из трёх букв.');
        }

        return $code;
    }

    private function money(mixed $value, int $line, string $field): string
    {
        if (is_string($value)) {
            $value = str_replace(["\u{00A0}", ' '], '', trim($value));
            $value = str_replace(',', '.', $value);
        }

        if (! is_int($value) && ! is_float($value) && ! (is_string($value) && is_numeric($value))) {
            throw new SberOperationJsonException('Строка '.$line.': '.$field.' должно быть числом.');
        }

        return number_format(round((float) $value, 2), 2, '.', '');
    }
}
