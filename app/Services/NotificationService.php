<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemRequest;
use App\Models\NotificationRead;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class NotificationService
{
    public function items(User $user, ?int $limitPerType = null): Collection
    {
        $items = collect();

        if ($user->isAdmin()) {
            User::where('is_active', true)->where('status', 'pending')->latest()->when($limitPerType, fn ($query) => $query->limit($limitPerType))->get()->each(
                fn (User $pendingUser) => $items->push($this->entry(
                    'user', 'Pengguna baru perlu persetujuan',
                    $pendingUser->name.' mendaftar dan menunggu persetujuan admin.',
                    $pendingUser->created_at, route('users.edit', $pendingUser), 'Tinjau Pengguna', 'pending'
                ))
            );

            StockMovement::with(['item', 'user'])->where('status', 'pending')->latest()->when($limitPerType, fn ($query) => $query->limit($limitPerType))->get()->each(
                fn (StockMovement $movement) => $items->push($this->entry(
                    'movement', 'Transaksi perlu persetujuan',
                    ($movement->user?->name ?? 'Pengguna').' mengajukan '.$this->movementLabel($movement).'.',
                    $movement->created_at, route('movements.receipt', $movement), 'Review Transaksi', 'pending'
                ))
            );
        }

        if ($user->isAdmin() || $user->isPengelola()) {
            ItemRequest::with('user')->where('status', 'pending')->latest()->when($limitPerType, fn ($query) => $query->limit($limitPerType))->get()->each(
                fn (ItemRequest $request) => $items->push($this->entry(
                    'request', 'Pengajuan barang perlu ditinjau',
                    ($request->user?->name ?? 'Pengguna').' meminta '.$request->quantity.' '.$request->unit.' '.$request->requested_name.'.',
                    $request->created_at, route('item-requests.show', $request), 'Tinjau Pengajuan', 'pending'
                ))
            );

            Item::withMax('stockMovements', 'created_at')->where('is_active', true)->whereColumn('stock', '<=', 'minimum_stock')->latest('updated_at')->when($limitPerType, fn ($query) => $query->limit($limitPerType))->get()->each(
                fn (Item $item) => $items->push($this->entry(
                    'stock', 'Stok '.$item->name.' rendah',
                    'Stok tersisa '.$item->stock.' '.$item->unit.' dan telah mencapai batas minimum '.$item->minimum_stock.' '.$item->unit.'.',
                    Carbon::parse($item->stock_movements_max_created_at ?? $item->created_at), route('stock.show', $item), 'Detail Stok', 'low'
                ))
            );
        }

        if ($user->canVerifyStockActivity()) {
            StockMovement::with('item')->where('status', 'approved')->whereDoesntHave('correctionMovement')->whereNotNull('verification_token')->whereNull('verified_at')->latest()->when($limitPerType, fn ($query) => $query->limit($limitPerType))->get()->each(
                fn (StockMovement $movement) => $items->push($this->entry(
                    'verification-movement', 'Transaksi siap diverifikasi',
                    $this->movementLabel($movement).' telah disetujui dan menunggu verifikasi.',
                    $movement->approved_at ?? $movement->updated_at, route('movements.receipt', $movement), 'Verifikasi Transaksi', 'verification'
                ))
            );

            StockOpname::with('item')->whereNotNull('verification_token')->whereNull('verified_at')->latest()->when($limitPerType, fn ($query) => $query->limit($limitPerType))->get()->each(
                fn (StockOpname $opname) => $items->push($this->entry(
                    'verification-opname', 'Stock opname siap diverifikasi',
                    'Stock opname '.($opname->item?->name ?? '-').' menunggu verifikasi.',
                    $opname->created_at, route('stock-opnames.receipt', $opname), 'Verifikasi Opname', 'verification'
                ))
            );
        }

        if ($user->isPengguna()) {
            StockMovement::with(['item', 'correctionMovement'])->where('user_id', $user->id)->latest('updated_at')->limit($limitPerType ?? 20)->get()->each(
                fn (StockMovement $movement) => $items->push($this->entry(
                    'my-movement', 'Status transaksi: '.$this->movementStatusLabel($movement),
                    $this->movementLabel($movement).' berstatus '.$this->movementStatusLabel($movement).'.',
                    $movement->updated_at, route('movements.receipt', $movement), 'Detail Transaksi', $movement->correctionMovement ? 'corrected' : $movement->status
                ))
            );

            ItemRequest::where('user_id', $user->id)->latest('updated_at')->limit($limitPerType ?? 20)->get()->each(
                fn (ItemRequest $request) => $items->push($this->entry(
                    'my-request', 'Status pengajuan: '.$this->statusLabel($request->status),
                    'Pengajuan '.$request->requested_name.' berstatus '.$this->statusLabel($request->status).'.',
                    $request->updated_at, route('item-requests.show', $request), 'Detail Pengajuan', $request->status
                ))
            );
        }

        return $items->sortByDesc('occurred_at')->values();
    }

    public function withReadState(User $user, Collection $items): Collection
    {
        $keys = $items->flatMap(fn (array $item) => [$item['key'], $item['legacy_key']])->unique();
        $readKeys = NotificationRead::where('user_id', $user->id)
            ->whereIn('notification_key', $keys)
            ->pluck('read_at', 'notification_key');

        return $items->map(function (array $item) use ($readKeys) {
            $item['read_at'] = $readKeys->get($item['key']) ?? $readKeys->get($item['legacy_key']);
            $item['is_read'] = $readKeys->has($item['key']) || $readKeys->has($item['legacy_key']);

            return $item;
        });
    }

    public function markRead(User $user, string $key): array
    {
        $item = $this->items($user)->firstWhere('key', $key);
        abort_unless($item, 404);

        NotificationRead::updateOrCreate(
            ['user_id' => $user->id, 'notification_key' => $key],
            ['read_at' => now()]
        );

        return $item;
    }

    public function markAllRead(User $user): void
    {
        $now = now();
        $rows = $this->items($user)->map(fn (array $item) => [
            'user_id' => $user->id,
            'notification_key' => $item['key'],
            'read_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        if ($rows !== []) {
            NotificationRead::upsert($rows, ['user_id', 'notification_key'], ['read_at', 'updated_at']);
        }
    }

    public function counts(User $user): array
    {
        return [
            'user' => $user->isAdmin() ? User::where('is_active', true)->where('status', 'pending')->count() : 0,
            'movement' => $user->isAdmin() ? StockMovement::where('status', 'pending')->count() : 0,
            'request' => $user->isAdmin() || $user->isPengelola() ? ItemRequest::where('status', 'pending')->count() : 0,
            'stock' => $user->isAdmin() || $user->isPengelola() ? Item::where('is_active', true)->whereColumn('stock', '<=', 'minimum_stock')->count() : 0,
            'verification-movement' => $user->canVerifyStockActivity() ? StockMovement::where('status', 'approved')->whereDoesntHave('correctionMovement')->whereNotNull('verification_token')->whereNull('verified_at')->count() : 0,
            'verification-opname' => $user->canVerifyStockActivity() ? StockOpname::whereNotNull('verification_token')->whereNull('verified_at')->count() : 0,
            'my-movement' => $user->isPengguna() ? min(20, StockMovement::where('user_id', $user->id)->count()) : 0,
            'my-request' => $user->isPengguna() ? min(20, ItemRequest::where('user_id', $user->id)->count()) : 0,
        ];
    }

    public function summary(User $user, Collection $items, ?array $counts = null): array
    {
        $definitions = match (true) {
            $user->isAdmin() => [
                ['types' => ['user'], 'label' => 'Pengguna Menunggu', 'url' => route('users.index', ['status' => 'pending'])],
                ['types' => ['movement'], 'label' => 'Transaksi Menunggu', 'url' => route('movements.index', ['status' => 'pending'])],
                ['types' => ['request'], 'label' => 'Pengajuan Menunggu', 'url' => route('item-requests.index', ['status' => 'pending'])],
                ['types' => ['stock'], 'label' => 'Stok Rendah', 'url' => route('stock.index', ['status' => 'low'])],
                ['types' => ['verification-movement', 'verification-opname'], 'label' => 'Perlu Verifikasi', 'url' => route('verify.scan')],
            ],
            $user->isPengelola() => [
                ['types' => ['request'], 'label' => 'Pengajuan Menunggu', 'url' => route('item-requests.index', ['status' => 'pending'])],
                ['types' => ['stock'], 'label' => 'Stok Rendah', 'url' => route('stock.index', ['status' => 'low'])],
            ],
            $user->isVerifikator() => [
                ['types' => ['verification-movement', 'verification-opname'], 'label' => 'Perlu Verifikasi', 'url' => route('verify.scan')],
            ],
            default => [
                ['types' => ['my-movement'], 'label' => 'Transaksi Saya', 'url' => route('movements.index')],
                ['types' => ['my-request'], 'label' => 'Pengajuan Saya', 'url' => route('item-requests.index')],
            ],
        };

        return collect($definitions)->map(function (array $definition) use ($items, $counts) {
            $definition['count'] = $counts === null
                ? $items->whereIn('type', $definition['types'])->count()
                : collect($definition['types'])->sum(fn ($type) => $counts[$type] ?? 0);

            return $definition;
        })->all();
    }

    private function entry(string $type, string $title, string $message, mixed $occurredAt, string $url, string $actionLabel, string $status): array
    {
        $occurredAtKey = $occurredAt?->format('Y-m-d H:i:s.u') ?? (string) $occurredAt;
        $legacyKey = hash('sha256', implode('|', [
            $type,
            $url,
            $status,
            $occurredAtKey,
        ]));
        $destination = parse_url($url, PHP_URL_PATH) ?: $url;
        $query = parse_url($url, PHP_URL_QUERY);
        if (filled($query)) {
            $destination .= '?'.$query;
        }
        $key = hash('sha256', implode('|', [
            $type,
            $destination,
            $status,
            $occurredAtKey,
        ]));

        return [
            'key' => $key,
            'legacy_key' => $legacyKey,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'occurred_at' => $occurredAt,
            'url' => $url,
            'action_label' => $actionLabel,
            'status' => $status,
        ];
    }

    private function movementLabel(StockMovement $movement): string
    {
        return ($movement->type === 'in' ? 'barang masuk ' : 'barang keluar ').($movement->item?->name ?? '-');
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'fulfilled' => 'Terpenuhi',
            'cancelled' => 'Dibatalkan',
            default => 'Menunggu',
        };
    }

    private function movementStatusLabel(StockMovement $movement): string
    {
        return $movement->correctionMovement ? 'Dikoreksi' : $this->statusLabel($movement->status);
    }
}
