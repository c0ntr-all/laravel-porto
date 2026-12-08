<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $spending_category_id
 * @property string $spendable_type
 * @property int $spendable_id
 * @property-read SpendingCategory $category
 * @property-read Model $spendable
 *
 * @mixin \Eloquent
 */
class SpendingAssignment extends Model
{
    protected $table = 'finance_spending_assignments';

    protected $fillable = [
        'user_id',
        'spending_category_id',
        'spendable_type',
        'spendable_id',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'spending_category_id' => 'integer',
        'spendable_id' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(SpendingCategory::class, 'spending_category_id');
    }

    public function spendable(): MorphTo
    {
        return $this->morphTo();
    }
}
