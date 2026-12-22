<?php

namespace App\Models;

use App\Data\TransactionFilters;
use App\Enums\TransactionType;
use Carbon\CarbonImmutable;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $category_id
 * @property TransactionType $type
 * @property int $amount_cents
 * @property string|null $description
 * @property CarbonImmutable $occurred_on
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Category|null $category
 */
#[Fillable(['category_id', 'type', 'amount_cents', 'description', 'occurred_on'])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function filter(Builder $query, TransactionFilters $filters): void
    {
        $query
            ->when($filters->type, fn (Builder $q, TransactionType $type) => $q->where('type', $type))
            ->when($filters->uncategorized, fn (Builder $q) => $q->whereNull('category_id'))
            ->when($filters->categoryId, fn (Builder $q, int $id) => $q->where('category_id', $id))
            ->when($filters->dateFrom, fn (Builder $q, string $date) => $q->where('occurred_on', '>=', $date))
            ->when($filters->dateTo, fn (Builder $q, string $date) => $q->where('occurred_on', '<=', $date))
            ->when($filters->search, fn (Builder $q, string $term) => $q->whereLike(
                'description',
                '%'.addcslashes($term, '%_\\').'%',
            ));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount_cents' => 'integer',
            'occurred_on' => 'immutable_date:Y-m-d',
        ];
    }
}
