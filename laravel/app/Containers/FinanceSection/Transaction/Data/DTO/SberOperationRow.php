<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\DTO;

use App\Containers\FinanceSection\Transaction\Enums\TransactionPaymentTypeEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionStateEnum;

final readonly class SberOperationRow
{
    /**
     * @param  list<SberBonusRow>  $bonuses
     */
    public function __construct(
        public int $line,
        public bool $isNfc,
        public ?string $balanceAfter,
        public string $externalId,
        public string $correspondentName,
        public string $date,
        public ?string $time,
        public string $operationName,
        public ?string $card,
        public ?string $amount,
        public ?string $currency,
        public TransactionStateEnum $state,
        public ?TransactionPaymentTypeEnum $paymentType,
        public array $bonuses,
    ) {}
}
