<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Models;

use App\Containers\AppSection\User\Models\Traits\HasUser;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Models\ActivityLoggableModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $icon
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 *
 * @mixin \Eloquent
 */
class SpendingCategory extends ActivityLoggableModel
{
    use HasFactory,
        HasUser;

    public const NAME_MAX_LENGTH = 255;

    public const ICON_MAX_LENGTH = 64;

    public const TIMESTAMP_FORMAT = 'Y-m-d H:i:s';

    /** @var list<string> */
    public const ICONS = [
        'shopping_cart',
        'local_gas_station',
        'subscriptions',
        'restaurant',
        'home',
        'directions_car',
        'health_and_safety',
        'school',
        'flight',
        'pets',
        'sports_esports',
        'smartphone',
        'checkroom',
        'savings',
        'coffee',
        'category',
    ];

    protected ContainerAliasEnum $loggableType = ContainerAliasEnum::FINANCE_SPENDING_CATEGORY;

    protected $table = 'finance_spending_categories';

    protected $fillable = [
        'user_id',
        'name',
        'icon',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(SpendingAssignment::class);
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
