<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Models;

use App\Containers\AppSection\User\Models\Traits\HasUser;
use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\SpendingCategory\Models\SpendingAssignment;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Models\ActivityLoggableModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 *
 * @mixin \Eloquent
 */
class Correspondent extends ActivityLoggableModel
{
    use HasFactory,
        HasUser;

    public const NAME_MAX_LENGTH = 255;

    public const KEY_MAX_LENGTH = 64;

    public const TIMESTAMP_FORMAT = 'Y-m-d H:i:s';

    protected ContainerAliasEnum $loggableType = ContainerAliasEnum::FINANCE_CORRESPONDENT;

    protected $table = 'finance_correspondents';

    protected $fillable = [
        'user_id',
        'name',
        'key',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function spendingAssignment(): MorphOne
    {
        return $this->morphOne(SpendingAssignment::class, 'spendable');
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
}
