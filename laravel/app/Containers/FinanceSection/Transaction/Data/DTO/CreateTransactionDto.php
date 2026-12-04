<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\DTO;

use App\Containers\FinanceSection\Transaction\Enums\TransactionPaymentTypeEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionStateEnum;
use App\Ship\Parents\DTO\Data;

class CreateTransactionDto extends Data
{
    public int $user_id;

    public int $correspondent_id;

    public int $operation_type_id;

    public bool $is_nfc = false;

    public ?string $external_transaction_id = null;

    public ?string $card = null;

    public string|float|int|null $amount = null;

    public ?string $currency = null;

    public TransactionStateEnum $state = TransactionStateEnum::EXECUTED;

    public ?TransactionPaymentTypeEnum $payment_type = null;

    public string|float|int|null $balance_after_transaction = null;

    public string $date;

    public ?string $time = null;

    public function __construct() {}
}
