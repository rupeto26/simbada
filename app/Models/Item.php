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
        'purchase_unit',
        'purchase_unit_conversion',
        'stock',
        'minimum_stock',
        'approval_threshold',
        'is_priority',
        'is_special_order',
        'description',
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

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock <= $this->minimum_stock;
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
