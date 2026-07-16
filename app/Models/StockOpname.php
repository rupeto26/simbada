<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpname extends Model
{
    protected $fillable = [
        'item_id',
        'location_id',
        'user_id',
        'opname_date',
        'system_stock',
        'actual_stock',
        'difference',
        'apply_adjustment',
        'notes',
        'verification_token',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'opname_date' => 'date',
            'apply_adjustment' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function item()
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }
}
