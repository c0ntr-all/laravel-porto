<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Support;

use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionPaymentTypeEnum;
use App\Containers\FinanceSection\Transaction\Models\Transaction;

final class TransactionFlow
{
    public const INCOME = 'income';

    public const EXPENSE = 'expense';

    public const TRANSFER = 'transfer';

    /** @var list<string> */
    private const TRANSFER_NAMES = [
        'перевод',
        'между своими',
    ];

    public static function bucket(Transaction $transaction): string
    {
        if ($transaction->payment_type === TransactionPaymentTypeEnum::UFS_PAYMENT) {
            return self::TRANSFER;
        }

        $name = mb_strtolower(trim((string) $transaction->operationType?->name));

        if (in_array($name, self::TRANSFER_NAMES, true)) {
            return self::TRANSFER;
        }

        if ($transaction->direction === TransactionDirectionEnum::INCOME) {
            return self::INCOME;
        }

        return self::EXPENSE;
    }
}
