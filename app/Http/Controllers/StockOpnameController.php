<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Item;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\StockMovement;
use App\Models\StockOpname;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockOpnameController extends Controller
{
    public function index()
    {
        return view('stock-opnames.index', [
            'opnames' => StockOpname::with(['item', 'location', 'user'])->latest('opname_date')->latest()->paginate(12),
        ]);
    }

    public function create()
    {
        return view('stock-opnames.create', [
            'items' => Item::with('locationStocks')->where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'location_id' => ['nullable', 'exists:locations,id,is_active,1'],
            'opname_date' => ['required', 'date', 'before_or_equal:today'],
            'actual_stock' => ['required', 'integer', 'min:0'],
            'apply_adjustment' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $opname = DB::transaction(function () use ($data) {
            $item = Item::whereKey($data['item_id'])->lockForUpdate()->firstOrFail();
            $data['location_id'] ??= $item->location_id ?: $this->defaultLocationId();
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

            $systemStock = $itemStock->stock;
            $difference = $data['actual_stock'] - $systemStock;
            $applyAdjustment = (bool) ($data['apply_adjustment'] ?? false);

            $opname = StockOpname::create([
                ...$data,
                'user_id' => request()->user()->id,
                'system_stock' => $systemStock,
                'difference' => $difference,
                'apply_adjustment' => $applyAdjustment,
                'verification_token' => (string) Str::uuid(),
            ]);

            if ($applyAdjustment && $difference !== 0) {
                $itemStock->update(['stock' => $data['actual_stock']]);
                $item->syncTotalStock();

                StockMovement::create([
                    'item_id' => $item->id,
                    'location_id' => $data['location_id'],
                    'user_id' => request()->user()->id,
                    'type' => $difference > 0 ? 'in' : 'out',
                    'status' => 'approved',
                    'approved_by' => request()->user()->id,
                    'approved_at' => now(),
                    'quantity' => abs($difference),
                    'stock_before' => $systemStock,
                    'stock_after' => $data['actual_stock'],
                    'movement_date' => $data['opname_date'],
                    'reference' => 'OPNAME-'.$opname->id,
                    'notes' => 'Penyesuaian stock opname',
                ]);
            }

            AuditLog::record('stock_opname.create', 'Stock opname dicatat: '.$item->name, $opname, [
                'difference' => $difference,
                'apply_adjustment' => $applyAdjustment,
            ]);

            return $opname;
        });

        return redirect()->route('stock-opnames.receipt', $opname)->with('success', 'Stock opname berhasil dicatat. Bukti opname siap dicetak atau dipindai.');
    }

    public function receipt(StockOpname $stockOpname)
    {
        if (! $stockOpname->verification_token) {
            $stockOpname->update(['verification_token' => (string) Str::uuid()]);
        }

        return view('stock-opnames.receipt', [
            'opname' => $stockOpname->load(['item.category', 'item.location', 'location', 'user', 'verifier']),
            'verificationUrl' => route('verify.opname', $stockOpname->verification_token),
            'qrSvg' => $this->qrSvg(route('verify.opname', $stockOpname->verification_token)),
        ]);
    }

    private function qrSvg(string $value): string
    {
        $builder = new Builder(
            writer: new SvgWriter(),
            data: $value,
            size: 180,
            margin: 10
        );

        return $builder->build()->getString();
    }

    private function defaultLocationId(): int
    {
        return (int) Location::firstOrCreate(
            ['name' => 'Gudang Pusat'],
            ['description' => 'Lokasi default pengadaan sentral', 'is_active' => true]
        )->id;
    }
}
