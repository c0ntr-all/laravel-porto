<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Models;

use App\Containers\AppSection\User\Models\Traits\HasUser;
use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Models\ActivityLoggableModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $operation_type_id
 * @property int $counterparty_id
 * @property int $user_id
 * @property string $amount
 * @property TransactionDirectionEnum $direction
 * @property Carbon $occurred_on
 * @property string|null $occurred_time
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User $user
 * @property-read Counterparty $counterparty
 * @property-read OperationType $operationType
 *
 * @mixin \Eloquent
 */
class Transaction extends ActivityLoggableModel
{
    use HasFactory,
        HasUser,
        SoftDeletes;

    public const DATE_FORMAT = 'Y-m-d';

    public const TIME_FORMAT = 'H:i:s';

    public const TIMESTAMP_FORMAT = 'Y-m-d H:i:s';

    protected ContainerAliasEnum $loggableType = ContainerAliasEnum::FINANCE_TRANSACTION;

    protected $table = 'finance_transactions';

    protected $fillable = [
        'user_id',
        'operation_type_id',
        'counterparty_id',
        'amount',
        'direction',
        'occurred_on',
        'occurred_time',
    ];

    protected $casts = [
        'operation_type_id' => 'integer',
        'counterparty_id' => 'integer',
        'amount' => 'decimal:2',
        'direction' => TransactionDirectionEnum::class,
        'occurred_on' => 'date:'.self::DATE_FORMAT,
    ];

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(Counterparty::class);
    }

    public function operationType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class);
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $field ??= $this->getRouteKeyName();

        return $this->newQuery()
            ->where($this->qualifyColumn($field), $value)
            ->where($this->qualifyColumn('user_id'), auth()->id())
            ->first();
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where($query->qualifyColumn('user_id'), $userId);
    }

    public function formattedTime(): ?string
    {
        if ($this->occurred_time === null || $this->occurred_time === '') {
            return null;
        }

        $time = (string) $this->occurred_time;

        if (preg_match('/^\d{2}:\d{2}:\d{2}/', $time) === 1) {
            return substr($time, 0, 8);
        }

        if (preg_match('/^\d{2}:\d{2}$/', $time) === 1) {
            return $time.':00';
        }

        return $time;
    }
}
