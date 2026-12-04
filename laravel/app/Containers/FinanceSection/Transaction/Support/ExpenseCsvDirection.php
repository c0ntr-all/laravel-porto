<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Support;

use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;

/**
 * Правило импорта CSV: направление выводится из названия операции и наличия суммы.
 * Тип операции в справочнике это название не хранит.
 */
final class ExpenseCsvDirection
{
    /**
     * Операции с суммой, которые импортируются как доход.
     * Любая другая операция с суммой — расход. Пустая сумма направления не имеет.
     *
     * @var list<string>
     */
    public const INCOME_OPERATION_NAMES = [
        'Возврат перевода',
        'Возврат, отмена операций',
        'Зарплата',
    ];

    public static function resolve(?string $amount, string $operationName): ?TransactionDirectionEnum
    {
        if ($amount === null) {
            return null;
        }

        $name = self::normalize($operationName);

        foreach (self::INCOME_OPERATION_NAMES as $incomeName) {
            if (self::normalize($incomeName) === $name) {
                return TransactionDirectionEnum::INCOME;
            }
        }

        return TransactionDirectionEnum::EXPENSE;
    }

    public static function signedAmount(?string $absoluteAmount, string $operationName): ?string
    {
        if ($absoluteAmount === null) {
            return null;
        }

        if (self::resolve($absoluteAmount, $operationName) === TransactionDirectionEnum::INCOME) {
            return $absoluteAmount;
        }

        return '-'.$absoluteAmount;
    }

    private static function normalize(string $name): string
    {
        $name = str_replace(["\u{00A0}", "\u{202F}"], ' ', trim($name));
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

        return mb_strtolower($name);
    }
}
