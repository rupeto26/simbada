<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'category_id',
        'location_id',
        'name',
        'unit',
        'stock_unit_id',
        'purchase_unit',
        'purchase_unit_id',
        'purchase_unit_conversion',
        'stock',
        'minimum_stock',
        'approval_threshold',
        'is_priority',
        'is_special_order',
        'description',
        'image_path',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_priority' => 'boolean',
        'is_special_order' => 'boolean',
        'purchase_unit_conversion' => 'integer',
    ];

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockOpnames()
    {
        return $this->hasMany(StockOpname::class);
    }

    public function locationStocks()
    {
        return $this->hasMany(ItemStock::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function stockUnit()
    {
        return $this->belongsTo(Unit::class, 'stock_unit_id');
    }

    public function purchaseUnit()
    {
        return $this->belongsTo(Unit::class, 'purchase_unit_id');
    }

    protected static function booted(): void
    {
        static::saving(function (Item $item): void {
            if ($item->stock_unit_id) {
                $item->unit = Unit::find($item->stock_unit_id)?->symbol ?? $item->unit;
            } elseif (filled($item->unit)) {
                $item->stock_unit_id = Unit::findOrCreateBySymbol($item->unit)->id;
            }
            if ($item->purchase_unit_id) {
                $item->purchase_unit = Unit::find($item->purchase_unit_id)?->symbol ?? $item->purchase_unit;
            } else {
                $item->purchase_unit_id = Unit::findOrCreateBySymbol($item->purchase_unit ?: $item->unit)->id;
                $item->purchase_unit = Unit::find($item->purchase_unit_id)?->symbol ?? $item->purchase_unit;
            }
        });
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock <= $this->minimum_stock;
    }

    public function getImageUrlAttribute(): ?string
    {
        return filled($this->image_path) ? asset($this->image_path) : null;
    }

    public function syncTotalStock(): void
    {
        $this->update(['stock' => (int) $this->locationStocks()->sum('stock')]);
    }

    public function needsApprovalForOut(int $quantity, bool $isAdmin = false): bool
    {
        return ! $isAdmin && $quantity >= $this->approval_threshold;
    }
}
