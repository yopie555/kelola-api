<?php

namespace App\Models;

use App\Enums\ItemStatus;
use App\Enums\StockStatus;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'category_id',
    'code',
    'name',
    'description',
    'status',
    'quantity',
    'min_stock',
    'unit',
    'price',
    'metadata',
])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
            'quantity' => 'integer',
            'min_stock' => 'integer',
            'price' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function stockStatus(): StockStatus
    {
        if ($this->quantity <= 0) {
            return StockStatus::OutOfStock;
        }

        $threshold = $this->min_stock ?? 5;
        if ($this->quantity <= $threshold) {
            return StockStatus::LowStock;
        }

        return StockStatus::Available;
    }

    public function scopeWhereStockStatus(Builder $query, StockStatus|string $status): Builder
    {
        $value = $status instanceof StockStatus ? $status->value : $status;

        return match ($value) {
            StockStatus::OutOfStock->value => $query->where('quantity', '<=', 0),
            StockStatus::LowStock->value => $query->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'min_stock'),
            StockStatus::Available->value => $query->whereColumn('quantity', '>', 'min_stock'),
            default => $query,
        };
    }
}
