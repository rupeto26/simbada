<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $fillable = ['name', 'symbol', 'description', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function stockItems()
    {
        return $this->hasMany(Item::class, 'stock_unit_id');
    }

    public function purchaseItems()
    {
        return $this->hasMany(Item::class, 'purchase_unit_id');
    }

    public static function findOrCreateBySymbol(string $symbol): self
    {
        $symbol = mb_strtolower(trim($symbol));

        return static::firstOrCreate(
            ['symbol' => $symbol],
            ['name' => mb_convert_case($symbol, MB_CASE_TITLE), 'is_active' => true]
        );
    }
}
