<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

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
        'document_hash',
        'document_issued_at',
        'document_number',
        'reversal_of_id',
        'correction_reason',
        'verified_by',
        'verified_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'movement_date' => 'date',
            'approved_at' => 'datetime',
            'verified_at' => 'datetime',
            'document_issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'item_id' => 'integer',
            'location_id' => 'integer',
            'user_id' => 'integer',
            'approved_by' => 'integer',
            'reversal_of_id' => 'integer',
            'cancelled_by' => 'integer',
            'quantity' => 'integer',
            'input_quantity' => 'integer',
            'unit_conversion' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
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

    public function canceller()
    {
        return $this->belongsTo(User::class, 'cancelled_by')->withTrashed();
    }

    public function originalMovement()
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function correctionMovement()
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isCorrection(): bool
    {
        return $this->reversal_of_id !== null;
    }

    public function scopeEffectiveApproved($query)
    {
        return $query
            ->where('status', 'approved')
            ->whereNull('reversal_of_id')
            ->whereDoesntHave('correctionMovement');
    }

    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isAdmin() || $user->isVerifikator()) {
            return $query;
        }

        if ($user->isPengguna()) {
            return $query->where(function ($roleQuery) use ($user) {
                $roleQuery->where('user_id', $user->id)
                    ->orWhereHas('originalMovement', fn ($originalQuery) => $originalQuery->where('user_id', $user->id));
            });
        }

        if ($user->isPengelola()) {
            return $query->where(function ($roleQuery) {
                $roleQuery->where(function ($originalQuery) {
                    $originalQuery->whereNull('reversal_of_id')->where('type', 'in');
                })->orWhereHas('originalMovement', fn ($originalQuery) => $originalQuery->where('type', 'in'));
            });
        }

        return $query->whereRaw('1 = 0');
    }

    public function isVisibleTo(User $user): bool
    {
        $businessMovement = $this->originalMovement ?? $this;

        return $user->isAdmin()
            || $user->isVerifikator()
            || ($user->isPengelola() && $businessMovement->type === 'in')
            || ($user->isPengguna() && $businessMovement->user_id === $user->id);
    }

    public function transactionNumber(): string
    {
        return $this->ensureDocumentNumber();
    }

    public function ensureDocumentNumber(): string
    {
        if (filled($this->document_number)) {
            return $this->document_number;
        }

        $prefix = $this->type === 'in' ? 'M' : 'K';
        $year = ($this->created_at ?? now())->format('Y');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = $prefix.$year.$this->randomDocumentSuffix();

            try {
                $updated = static::query()
                    ->whereKey($this->getKey())
                    ->whereNull('document_number')
                    ->update(['document_number' => $candidate]);

                if ($updated === 1) {
                    $this->document_number = $candidate;

                    if (filled($this->document_hash)) {
                        $this->issueDocumentSignature();
                    }

                    return $candidate;
                }

                $this->refresh();

                if (filled($this->document_number)) {
                    return $this->document_number;
                }
            } catch (QueryException $exception) {
                if (! in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Nomor transaksi unik gagal dibuat. Silakan coba kembali.');
    }

    protected static function booted(): void
    {
        static::created(function (StockMovement $movement): void {
            $movement->ensureDocumentNumber();
        });

        // Temporary lazy backfill: old rows receive a number when the app reads them.
        static::retrieved(function (StockMovement $movement): void {
            // Aggregate dashboard/report queries also hydrate this model, but those
            // result rows are not real movements and do not contain a primary key.
            if ($movement->getKey() !== null
                && array_key_exists('document_number', $movement->getAttributes())
                && blank($movement->document_number)) {
                $movement->ensureDocumentNumber();
            }
        });
    }

    private function randomDocumentSuffix(): string
    {
        $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
        $suffix = '';

        for ($index = 0; $index < 5; $index++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $suffix;
    }

    public function issueDocumentSignature(): void
    {
        $this->refresh();

        $this->forceFill([
            'document_hash' => $this->calculateDocumentHash(),
            'document_issued_at' => now(),
        ])->saveQuietly();
    }

    public function hasValidDocumentSignature(): bool
    {
        return filled($this->document_hash)
            && hash_equals($this->document_hash, $this->calculateDocumentHash());
    }

    public function documentFingerprint(): string
    {
        if (blank($this->document_hash)) {
            return '-';
        }

        return implode('-', str_split(strtoupper(substr($this->document_hash, 0, 24)), 6));
    }

    private function calculateDocumentHash(): string
    {
        $payload = [
            'id' => $this->getKey(),
            'token' => $this->verification_token,
            'item_id' => $this->item_id,
            'location_id' => $this->location_id,
            'user_id' => $this->user_id,
            'type' => $this->type,
            'status' => $this->status,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at?->toISOString(),
            'quantity' => $this->quantity,
            'input_quantity' => $this->input_quantity,
            'input_unit' => $this->input_unit,
            'unit_conversion' => $this->unit_conversion,
            'stock_before' => $this->stock_before,
            'stock_after' => $this->stock_after,
            'movement_date' => $this->movement_date?->format('Y-m-d'),
            'reference' => $this->reference,
            'notes' => $this->notes,
            'document_number' => $this->document_number,
        ];

        return hash_hmac(
            'sha256',
            json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            (string) config('documents.signing_key')
        );
    }
}
