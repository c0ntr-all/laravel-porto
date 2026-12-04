<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Enums;

enum ExpenseCsvColumn: string
{
    case DATE = 'date';
    case CORRESPONDENT = 'correspondent';
    case OPERATION = 'operation';
    case AMOUNT = 'amount';

    public function label(): string
    {
        return match ($this) {
            self::DATE => 'Дата',
            self::CORRESPONDENT => 'Цель',
            self::OPERATION => 'Операция',
            self::AMOUNT => 'Сумма',
        };
    }

    public static function fromHeader(string $header): ?self
    {
        $normalized = mb_strtolower(trim($header));

        foreach (self::cases() as $case) {
            if (mb_strtolower($case->label()) === $normalized) {
                return $case;
            }
        }

        return null;
    }
}
