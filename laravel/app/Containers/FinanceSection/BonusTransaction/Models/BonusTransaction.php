<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\BonusTransaction\Models;

use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Models\ActivityLoggableModel;
use App\Ship\Models\Traits\HasUuidV7;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property int $transaction_id
 * @property string $name
 * @property string $income
 * @property string $outcome
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Transaction $transaction
 *
 * @mixin \Eloquent
 */
class BonusTransaction extends ActivityLoggableModel
{
    use HasFactory,
        HasUuidV7;

    public const NAME_MAX_LENGTH = 255;

    public const TIMESTAMP_FORMAT = 'Y-m-d H:i:s';

    protected ContainerAliasEnum $loggableType = ContainerAliasEnum::FINANCE_BONUS_TRANSACTION;

    protected $table = 'finance_bonuses_transactions';

    protected $fillable = [
        'transaction_id',
        'name',
        'income',
        'outcome',
    ];

    protected $casts = [
        'transaction_id' => 'integer',
        'income' => 'decimal:2',
        'outcome' => 'decimal:2',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
