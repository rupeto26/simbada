<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'item_id',
        'location_id',
        'user_id',
        'type',
        'status',
        'approved_by',
        'approved_at',
        'quantity',
        'input_quantity',
        'input_unit',
        'unit_conversion',
        'stock_before',
        'stock_after',
        'movement_date',
        'reference',
        'notes',
        'verification_token',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'movement_date' => 'date',
            'approved_at' => 'datetime',
            'verified_at' => 'datetime',
            'input_quantity' => 'integer',
            'unit_conversion' => 'integer',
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

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }
}
