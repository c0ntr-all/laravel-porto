<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Models;

use App\Containers\AppSection\User\Models\Traits\HasUser;
use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\BonusTransaction\Models\BonusTransaction;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\SpendingCategory\Models\SpendingAssignment;
use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionPaymentTypeEnum;
use App\Containers\FinanceSection\Transaction\Enums\TransactionStateEnum;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Models\ActivityLoggableModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $correspondent_id
 * @property int $operation_type_id
 * @property bool $is_nfc
 * @property string|null $external_transaction_id
 * @property string|null $card
 * @property string|null $amount
 * @property string|null $currency
 * @property TransactionDirectionEnum|null $direction
 * @property TransactionStateEnum $state
 * @property TransactionPaymentTypeEnum|null $payment_type
 * @property string|null $balance_after_transaction
 * @property Carbon $date
 * @property string|null $time
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User $user
 * @property-read Correspondent $correspondent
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

    public const EXTERNAL_ID_MAX_LENGTH = 64;

    public const CARD_MAX_LENGTH = 255;

    public const NOTE_MAX_LENGTH = 2000;

    public const CURRENCY_LENGTH = 3;

    protected ContainerAliasEnum $loggableType = ContainerAliasEnum::FINANCE_TRANSACTION;

    protected $table = 'finance_transactions';

    protected $fillable = [
        'user_id',
        'correspondent_id',
        'operation_type_id',
        'is_nfc',
        'external_transaction_id',
        'card',
        'amount',
        'currency',
        'state',
        'payment_type',
        'balance_after_transaction',
        'date',
        'time',
        'note',
    ];

    protected $casts = [
        'correspondent_id' => 'integer',
        'operation_type_id' => 'integer',
        'is_nfc' => 'boolean',
        'amount' => 'decimal:2',
        'direction' => TransactionDirectionEnum::class,
        'state' => TransactionStateEnum::class,
        'payment_type' => TransactionPaymentTypeEnum::class,
        'balance_after_transaction' => 'decimal:2',
        'date' => 'date:'.self::DATE_FORMAT,
    ];

    public function correspondent(): BelongsTo
    {
        return $this->belongsTo(Correspondent::class);
    }

    public function operationType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class);
    }

    public function bonusTransactions(): HasMany
    {
        return $this->hasMany(BonusTransaction::class);
    }

    public function spendingAssignment(): MorphOne
    {
        return $this->morphOne(SpendingAssignment::class, 'spendable');
    }

    /**
     * Direct assignment wins. Otherwise the correspondent's category is used.
     *
     * @return array{id: string, name: string, icon: string, source: string}|null
     */
    public function effectiveSpendingCategory(): ?array
    {
        $direct = $this->spendingAssignment?->category;

        if ($direct !== null) {
            return $this->spendingCategoryPayload($direct, 'transaction');
        }

        $inherited = $this->correspondent?->spendingAssignment?->category;

        if ($inherited !== null) {
            return $this->spendingCategoryPayload($inherited, 'correspondent');
        }

        return null;
    }

    /**
     * @param  list<int>  $categoryIds
     */
    public function scopeWhereEffectiveSpendingCategory(Builder $query, array $categoryIds): Builder
    {
        return $query->where(function (Builder $inner) use ($categoryIds): void {
            $inner->whereHas('spendingAssignment', function (Builder $assignment) use ($categoryIds): void {
                $assignment->whereIn('spending_category_id', $categoryIds);
            })->orWhere(function (Builder $fallback) use ($categoryIds): void {
                $fallback->whereDoesntHave('spendingAssignment')
                    ->whereHas('correspondent.spendingAssignment', function (Builder $assignment) use ($categoryIds): void {
                        $assignment->whereIn('spending_category_id', $categoryIds);
                    });
            });
        });
    }

    /**
     * @return array{id: string, name: string, icon: string, source: string}
     */
    private function spendingCategoryPayload(SpendingCategory $category, string $source): array
    {
        return [
            'id' => (string) $category->id,
            'name' => $category->name,
            'icon' => $category->icon,
            'source' => $source,
        ];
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
        if ($this->time === null || $this->time === '') {
            return null;
        }

        $time = (string) $this->time;

        if (preg_match('/^\d{2}:\d{2}:\d{2}/', $time) === 1) {
            return substr($time, 0, 8);
        }

        if (preg_match('/^\d{2}:\d{2}$/', $time) === 1) {
            return $time.':00';
        }

        return $time;
    }
}
