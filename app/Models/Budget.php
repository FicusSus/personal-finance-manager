<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\BudgetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $month
 * @property int $limit_cents
 * @property int $alert_threshold
 * @property-read Collection<int, BudgetLimit> $limits
 */
#[Fillable(['month', 'limit_cents', 'alert_threshold'])]
class Budget extends Model
{
    /** @use HasFactory<BudgetFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<BudgetLimit, $this> */
    public function limits(): HasMany
    {
        return $this->hasMany(BudgetLimit::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'month' => 'immutable_date:Y-m-d',
            'limit_cents' => 'integer',
            'alert_threshold' => 'integer',
        ];
    }
}
