<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

class StockOpname extends Model
{
    protected $fillable = [
        'document_number',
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
        'document_hash',
        'document_issued_at',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'opname_date' => 'date',
            'apply_adjustment' => 'boolean',
            'verified_at' => 'datetime',
            'document_issued_at' => 'datetime',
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

    public function opnameNumber(): string
    {
        return $this->ensureDocumentNumber();
    }

    public function ensureDocumentNumber(): string
    {
        if (filled($this->document_number)) {
            return $this->document_number;
        }

        $year = ($this->created_at ?? now())->format('Y');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = 'O'.$year.$this->randomDocumentSuffix();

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

        throw new \RuntimeException('Nomor stock opname unik gagal dibuat. Silakan coba kembali.');
    }

    protected static function booted(): void
    {
        static::created(function (StockOpname $opname): void {
            $opname->ensureDocumentNumber();
        });

        // Temporary lazy backfill for stock opname recorded before this column existed.
        static::retrieved(function (StockOpname $opname): void {
            if ($opname->getKey() !== null
                && array_key_exists('document_number', $opname->getAttributes())
                && blank($opname->document_number)) {
                $opname->ensureDocumentNumber();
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
            'document_number' => $this->document_number,
            'item_id' => $this->item_id,
            'location_id' => $this->location_id,
            'user_id' => $this->user_id,
            'opname_date' => $this->opname_date?->format('Y-m-d'),
            'system_stock' => $this->system_stock,
            'actual_stock' => $this->actual_stock,
            'difference' => $this->difference,
            'apply_adjustment' => $this->apply_adjustment,
            'notes' => $this->notes,
        ];

        return hash_hmac(
            'sha256',
            json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            (string) config('documents.signing_key')
        );
    }
}
