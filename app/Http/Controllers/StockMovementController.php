<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\StockMovement;
use App\Models\User;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    public function index()
    {
        $user = request()->user();

        return view('movements.index', [
            'movements' => StockMovement::with(['item', 'location', 'user', 'approver', 'correctionMovement', 'originalMovement'])
                ->visibleTo($user)
                ->when(request('item_id'), fn ($query, $itemId) => $query->where('item_id', $itemId))
                ->when(request('location_id'), fn ($query, $locationId) => $query->where('location_id', $locationId))
                ->when(request('user_id') && $user->isAdmin(), fn ($query) => $query->where('user_id', request('user_id')))
                ->when(request('search'), function ($query, $search) {
                    $query->whereHas('item', function ($itemQuery) use ($search) {
                        $itemQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
                })
                ->when(request('type'), fn ($query, $type) => $query->where('type', $type))
                ->when(request('status'), fn ($query, $status) => $query->where('status', $status))
                ->when(request('verified') === 'no' && $user->canVerifyStockActivity(), fn ($query) => $query->whereNull('verified_at'))
                ->when(request('verified') === 'yes' && $user->canVerifyStockActivity(), fn ($query) => $query->whereNotNull('verified_at'))
                ->when(request('date_from'), fn ($query, $date) => $query->whereDate('movement_date', '>=', $date))
                ->when(request('date_to'), fn ($query, $date) => $query->whereDate('movement_date', '<=', $date))
                ->latest('movement_date')
                ->latest()
                ->paginate(12)
                ->withQueryString(),
            'items' => Item::with('locationStocks')->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'users' => $user->isAdmin() ? User::where('is_active', true)->orderBy('name')->get() : collect(),
        ]);
    }

    public function create()
    {
        $allowedTypes = $this->allowedTypes();
        abort_if($allowedTypes === [], 403, 'Role Anda tidak diizinkan mencatat transaksi stok.');

        return view('movements.create', [
            'items' => Item::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'allowedTypes' => $allowedTypes,
        ]);
    }

    public function receipt(StockMovement $movement)
    {
        $movement->load(['originalMovement', 'correctionMovement']);
        $this->authorizeView($movement);

        $generatedDocumentNumber = blank($movement->document_number);
        $movement->ensureDocumentNumber();

        if (! $movement->verification_token) {
            $movement->update(['verification_token' => (string) Str::uuid()]);
        }

        if ($generatedDocumentNumber || blank($movement->document_hash)) {
            $movement->issueDocumentSignature();
        }

        return view('movements.receipt', [
            'movement' => $movement->load(['item.category', 'item.location', 'location', 'user', 'approver', 'verifier', 'canceller', 'correctionMovement', 'originalMovement']),
            'verificationUrl' => route('verify.movement', $movement->verification_token),
            'qrSvg' => $this->qrSvg(route('verify.movement', $movement->verification_token)),
        ]);
    }

    public function store(Request $request)
    {
        if (! $request->user()->isAdmin()) {
            $request->merge(['movement_date' => now()->toDateString()]);
        }

        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id,is_active,1'],
            'location_id' => ['required', 'exists:locations,id,is_active,1'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'movement_date' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! in_array($data['type'], $this->allowedTypes(), true)) {
            abort(403, 'Role Anda tidak diizinkan mencatat tipe transaksi ini.');
        }

        $movement = DB::transaction(function () use ($data) {
            $item = Item::whereKey($data['item_id'])->lockForUpdate()->firstOrFail();
            $inputQuantity = (int) $data['quantity'];
            $unitConversion = $data['type'] === 'in' ? max(1, (int) ($item->purchase_unit_conversion ?? 1)) : 1;
            $inputUnit = $data['type'] === 'in'
                ? ($item->purchase_unit ?: $item->unit)
                : $item->unit;
            $convertedQuantity = $inputQuantity * $unitConversion;
            $data['quantity'] = $convertedQuantity;
            $itemStock = ItemStock::where('item_id', $item->id)
                ->where('location_id', $data['location_id'])
                ->lockForUpdate()
                ->first();

            if (! $itemStock) {
                $initialStock = ItemStock::where('item_id', $item->id)->exists() ? 0 : (int) $item->stock;
                $itemStock = ItemStock::create([
                    'item_id' => $item->id,
                    'location_id' => $data['location_id'],
                    'stock' => $initialStock,
                ]);
            }

            $stockBefore = $itemStock->stock;
            if ($data['type'] === 'out' && $convertedQuantity > $stockBefore) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok di lokasi yang dipilih tidak mencukupi.',
                ]);
            }

            $needsApproval = $data['type'] === 'out'
                && $item->needsApprovalForOut($convertedQuantity, request()->user()->isAdmin());
            $stockAfter = match (true) {
                $needsApproval => $stockBefore,
                $data['type'] === 'in' => $stockBefore + $data['quantity'],
                default => $stockBefore - $data['quantity'],
            };

            if ($stockAfter < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok tidak cukup untuk transaksi keluar.',
                ]);
            }

            $itemStock->update(['stock' => $stockAfter]);
            $item->syncTotalStock();

            $movement = StockMovement::create([
                ...$data,
                'user_id' => request()->user()->id,
                'input_quantity' => $inputQuantity,
                'input_unit' => $inputUnit,
                'unit_conversion' => $unitConversion,
                'status' => $needsApproval ? 'pending' : 'approved',
                'approved_by' => $needsApproval ? null : request()->user()->id,
                'approved_at' => $needsApproval ? null : now(),
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'verification_token' => (string) Str::uuid(),
            ]);

            $movement->issueDocumentSignature();

            AuditLog::record('movement.create', 'Transaksi stok dicatat: '.$movement->item->name, $movement, [
                'type' => $movement->type,
                'status' => $movement->status,
                'quantity' => $movement->quantity,
                'input_quantity' => $movement->input_quantity,
                'input_unit' => $movement->input_unit,
            ]);

            return $movement;
        });

        return redirect()->route('movements.receipt', $movement)->with('success', 'Transaksi stok berhasil dicatat. Bukti transaksi siap dicetak atau dipindai.');
    }

    public function approve(StockMovement $movement)
    {
        abort_unless(request()->user()->isAdmin(), 403);

        if (! $movement->isPending()) {
            return back()->withErrors(['movement' => 'Transaksi ini sudah diproses.']);
        }

        DB::transaction(function () use ($movement) {
            $lockedMovement = StockMovement::whereKey($movement->id)->lockForUpdate()->firstOrFail();

            if (! $lockedMovement->isPending()) {
                throw ValidationException::withMessages(['movement' => 'Transaksi ini sudah diproses.']);
            }

            $item = Item::whereKey($lockedMovement->item_id)->lockForUpdate()->firstOrFail();
            $locationId = $lockedMovement->location_id ?: $item->location_id;
            if (! $locationId || ! Location::whereKey($locationId)->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([
                    'movement' => 'Lokasi transaksi tidak tersedia atau sudah nonaktif.',
                ]);
            }
            $itemStock = ItemStock::where('item_id', $lockedMovement->item_id)
                ->where('location_id', $locationId)
                ->lockForUpdate()
                ->first();
            if (! $itemStock) {
                $initialStock = ItemStock::where('item_id', $item->id)->exists() ? 0 : (int) $item->stock;
                $itemStock = ItemStock::create([
                    'item_id' => $item->id,
                    'location_id' => $locationId,
                    'stock' => $initialStock,
                ]);
            }
            $stockAfter = $itemStock->stock - $lockedMovement->quantity;

            if ($stockAfter < 0) {
                throw ValidationException::withMessages([
                    'movement' => 'Stok tidak cukup untuk menyetujui transaksi ini.',
                ]);
            }

            $itemStock->update(['stock' => $stockAfter]);
            $item->syncTotalStock();
            $lockedMovement->update([
                'status' => 'approved',
                'approved_by' => request()->user()->id,
                'approved_at' => now(),
                'location_id' => $locationId,
                'stock_before' => $itemStock->stock + $lockedMovement->quantity,
                'stock_after' => $stockAfter,
            ]);
            $lockedMovement->issueDocumentSignature();

            AuditLog::record('movement.approve', 'Transaksi barang keluar disetujui.', $lockedMovement);
        });

        return back()->with('success', 'Transaksi barang keluar disetujui.');
    }

    public function reject(StockMovement $movement)
    {
        abort_unless(request()->user()->isAdmin(), 403);

        $validated = request()->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        if (! $movement->isPending()) {
            return back()->withErrors(['movement' => 'Transaksi ini sudah diproses.']);
        }

        DB::transaction(function () use ($movement, $validated) {
            $lockedMovement = StockMovement::whereKey($movement->id)->lockForUpdate()->firstOrFail();

            if (! $lockedMovement->isPending()) {
                throw ValidationException::withMessages(['movement' => 'Transaksi ini sudah diproses.']);
            }

            $existingNotes = filled($lockedMovement->notes) ? rtrim($lockedMovement->notes)."\n\n" : '';
            $lockedMovement->update([
                'status' => 'rejected',
                'approved_by' => request()->user()->id,
                'approved_at' => now(),
                'notes' => $existingNotes.'Alasan penolakan: '.$validated['rejection_reason'],
            ]);
            $lockedMovement->issueDocumentSignature();

            AuditLog::record('movement.reject', 'Transaksi barang keluar ditolak.', $lockedMovement, [
                'reason' => $validated['rejection_reason'],
            ]);
        });

        return back()->with('success', 'Transaksi barang keluar ditolak.');
    }

    public function cancel(StockMovement $movement)
    {
        abort_unless($movement->user_id === request()->user()->id, 403);

        $validated = request()->validate([
            'cancellation_reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($movement, $validated) {
            $lockedMovement = StockMovement::whereKey($movement->id)->lockForUpdate()->firstOrFail();

            if (! $lockedMovement->isPending()) {
                throw ValidationException::withMessages([
                    'movement' => 'Hanya transaksi yang masih menunggu yang dapat dibatalkan.',
                ]);
            }

            $lockedMovement->update([
                'status' => 'cancelled',
                'cancelled_by' => request()->user()->id,
                'cancelled_at' => now(),
                'cancellation_reason' => $validated['cancellation_reason'],
            ]);
            $lockedMovement->issueDocumentSignature();

            AuditLog::record('movement.cancel', 'Pengajuan transaksi dibatalkan oleh pembuat.', $lockedMovement, [
                'reason' => $validated['cancellation_reason'],
            ]);
        });

        return back()->with('success', 'Pengajuan transaksi berhasil dibatalkan. Stok tidak berubah.');
    }

    public function correct(StockMovement $movement)
    {
        abort_unless(request()->user()->isAdmin(), 403);

        $validated = request()->validate([
            'correction_reason' => ['required', 'string', 'max:500'],
        ]);

        $correction = DB::transaction(function () use ($movement, $validated) {
            $original = StockMovement::whereKey($movement->id)->lockForUpdate()->firstOrFail();

            if ($original->status !== 'approved') {
                throw ValidationException::withMessages([
                    'movement' => 'Hanya transaksi yang sudah disetujui yang dapat dikoreksi.',
                ]);
            }

            if ($original->isCorrection() || StockMovement::where('reversal_of_id', $original->id)->exists()) {
                throw ValidationException::withMessages([
                    'movement' => 'Transaksi ini merupakan koreksi atau sudah pernah dikoreksi.',
                ]);
            }

            $item = Item::whereKey($original->item_id)->lockForUpdate()->firstOrFail();
            $itemStock = ItemStock::where('item_id', $original->item_id)
                ->where('location_id', $original->location_id)
                ->lockForUpdate()
                ->firstOrFail();
            $correctionType = $original->type === 'in' ? 'out' : 'in';
            $stockBefore = (int) $itemStock->stock;

            if ($correctionType === 'out' && $original->quantity > $stockBefore) {
                throw ValidationException::withMessages([
                    'movement' => 'Stok saat ini tidak cukup untuk membalik transaksi barang masuk tersebut.',
                ]);
            }

            $stockAfter = $correctionType === 'in'
                ? $stockBefore + $original->quantity
                : $stockBefore - $original->quantity;

            $itemStock->update(['stock' => $stockAfter]);
            $item->syncTotalStock();

            $correction = StockMovement::create([
                'reversal_of_id' => $original->id,
                'item_id' => $original->item_id,
                'location_id' => $original->location_id,
                'user_id' => request()->user()->id,
                'type' => $correctionType,
                'status' => 'approved',
                'approved_by' => request()->user()->id,
                'approved_at' => now(),
                'quantity' => $original->quantity,
                'input_quantity' => $original->quantity,
                'input_unit' => $item->unit,
                'unit_conversion' => 1,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'movement_date' => now()->toDateString(),
                'reference' => 'KOREKSI-'.$original->transactionNumber(),
                'notes' => 'Koreksi transaksi #'.$original->transactionNumber(),
                'correction_reason' => $validated['correction_reason'],
                'verification_token' => (string) Str::uuid(),
            ]);
            $correction->issueDocumentSignature();

            AuditLog::record('movement.correct', 'Transaksi dikoreksi melalui transaksi pembalik.', $original, [
                'correction_id' => $correction->id,
                'correction_document_number' => $correction->transactionNumber(),
                'reason' => $validated['correction_reason'],
            ]);

            return $correction;
        });

        return redirect()->route('movements.receipt', $correction)
            ->with('success', 'Transaksi pembalik berhasil dibuat dan stok telah dikoreksi. Dokumen koreksi perlu diverifikasi.');
    }

    private function allowedTypes(): array
    {
        $user = request()->user();

        if ($user->isAdmin()) {
            return ['in', 'out'];
        }

        if ($user->isPengelola()) {
            return ['in'];
        }

        if ($user->isPengguna()) {
            return ['out'];
        }

        return [];
    }

    private function authorizeView(StockMovement $movement): void
    {
        $user = request()->user();
        abort_unless($movement->isVisibleTo($user), 403);
    }

    private function qrSvg(string $value): string
    {
        $builder = new Builder(
            writer: new SvgWriter,
            data: $value,
            size: 180,
            margin: 10
        );

        return $builder->build()->getString();
    }
}
