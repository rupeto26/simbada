<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\Location;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $isStockView = $request->routeIs('stock.*');

        $items = Item::with(['category', 'location'])
            ->when($isStockView || $request->status !== 'inactive', fn ($query) => $query->where('is_active', true))
            ->when(! $isStockView && $request->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->category_id))
            ->when($request->filled('location_id'), fn ($query) => $query->where('location_id', $request->location_id))
            ->when($request->status === 'low', fn ($query) => $query->whereColumn('stock', '<=', 'minimum_stock'))
            ->when($request->flag === 'priority', fn ($query) => $query->where('is_priority', true))
            ->when($request->flag === 'special', fn ($query) => $query->where('is_special_order', true))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('items.index', [
            'items' => $items,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('items.create', $this->formOptions());
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $initialStock = (int) $data['stock'];
        $locationId = $data['location_id'] ?? null;
        $item = Item::create($data);
        if ($locationId) {
            $item->locationStocks()->updateOrCreate(
                ['location_id' => $locationId],
                ['stock' => $initialStock]
            );
            $item->syncTotalStock();
        }

        AuditLog::record('item.create', 'Barang ditambahkan: '.$item->name, $item);

        return redirect()->route('items.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function show(Item $item)
    {
        $detailUrl = route('stock.show', $item);

        return view('items.show', [
            'item' => $item->load([
                'category',
                'location',
                'locationStocks.location',
                'stockMovements.location',
                'stockMovements.user',
                'stockMovements' => fn ($query) => $query->latest('movement_date')->latest(),
            ]),
            'detailUrl' => $detailUrl,
            'qrSvg' => $this->qrSvg($detailUrl),
        ]);
    }

    public function label(Item $item)
    {
        $detailUrl = route('stock.show', $item);

        return view('items.label', [
            'item' => $item->load(['category', 'location']),
            'detailUrl' => $detailUrl,
            'qrSvg' => $this->qrSvg($detailUrl),
        ]);
    }

    public function trash()
    {
        return view('items.trash', [
            'items' => Item::onlyTrashed()->with(['category', 'location'])->latest('deleted_at')->paginate(10),
        ]);
    }

    public function restore(int $item)
    {
        $trashedItem = Item::onlyTrashed()->findOrFail($item);
        $trashedItem->restore();

        AuditLog::record('item.restore', 'Barang direstore: '.$trashedItem->name, $trashedItem);

        return redirect()->route('items.trash')->with('success', 'Barang berhasil direstore.');
    }

    public function forceDelete(int $item)
    {
        $trashedItem = Item::onlyTrashed()->findOrFail($item);
        AuditLog::record('item.force_delete', 'Barang dihapus permanen: '.$trashedItem->name, $trashedItem);
        $trashedItem->forceDelete();

        return redirect()->route('items.trash')->with('success', 'Barang berhasil dihapus permanen.');
    }

    public function edit(Item $item)
    {
        return view('items.edit', [
            'item' => $item,
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, Item $item)
    {
        $data = $this->validatedData($request, $item);
        $initialStock = (int) $data['stock'];
        $locationId = $data['location_id'] ?? null;
        $item->update($data);
        if ($locationId) {
            $item->locationStocks()->updateOrCreate(
                ['location_id' => $locationId],
                ['stock' => $initialStock]
            );
            $item->syncTotalStock();
        }

        AuditLog::record('item.update', 'Barang diperbarui: '.$item->name, $item);

        return redirect()->route('items.index')->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Item $item)
    {
        AuditLog::record('item.deactivate', 'Barang dinonaktifkan: '.$item->name, $item);

        $item->update(['is_active' => false]);

        return redirect()->route('items.index')->with('success', 'Barang berhasil dinonaktifkan.');
    }

    private function validatedData(Request $request, ?Item $item = null): array
    {
        $itemId = $item?->id ?? 'NULL';

        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'unique:items,code,'.$itemId],
            'item_sequence' => ['nullable', 'regex:/^[0-9]{1,6}$/'],
            'category_id' => ['required', 'exists:categories,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'item_name' => ['nullable', 'required_without:name', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:80'],
            'name' => ['nullable', 'required_without:item_name', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:30'],
            'purchase_unit' => ['required', 'string', 'max:30'],
            'purchase_unit_conversion' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'approval_threshold' => ['required', 'integer', 'min:1'],
            'is_priority' => ['required', 'boolean'],
            'is_special_order' => ['nullable', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['is_special_order'] = (bool) ($data['is_special_order'] ?? false);
        $baseName = trim((string) ($data['item_name'] ?? $data['name'] ?? ''));
        $brand = trim((string) ($data['brand'] ?? ''));
        $combinedName = trim($baseName.' '.$brand);

        if (mb_strlen($combinedName) > 150) {
            throw ValidationException::withMessages([
                'brand' => 'Gabungan nama barang dan merek maksimal 150 karakter.',
            ]);
        }

        $data['name'] = $combinedName;
        unset($data['item_name'], $data['brand']);
        $category = Category::find($data['category_id']);
        if (! $this->isItemCategory($category)) {
            throw ValidationException::withMessages([
                'category_id' => 'Pilih kelompok lengkap sampai level 5, misalnya 1.01.03.01.001.',
            ]);
        }

        if (blank($data['code'] ?? null)) {
            $data['code'] = $this->buildItemCode($category, $data['item_sequence'] ?? null, $item?->id);
        }
        unset($data['item_sequence']);

        return $data;
    }

    private function formOptions(): array
    {
        return [
            'categories' => Category::where('is_active', true)->with('children')->orderBy('code')->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function buildItemCode(Category $category, ?string $sequence = null, ?int $ignoreItemId = null): string
    {
        if (! $this->isItemCategory($category)) {
            throw ValidationException::withMessages([
                'code' => 'Kode barang otomatis membutuhkan kelompok lengkap 5 level.',
                'category_id' => 'Pilih kelompok lengkap sampai level 5, misalnya 1.01.03.01.001.',
            ]);
        }

        $prefix = $category->code.'.';
        if (filled($sequence)) {
            $code = $prefix.str_pad($sequence, 6, '0', STR_PAD_LEFT);
            if (Item::where('code', $code)->when($ignoreItemId, fn ($query) => $query->whereKeyNot($ignoreItemId))->exists()) {
                throw ValidationException::withMessages([
                    'item_sequence' => 'Nomor urut barang sudah digunakan pada kelompok ini.',
                ]);
            }

            return $code;
        }

        $lastCode = Item::where('code', 'like', $prefix.'%')
            ->when($ignoreItemId, fn ($query) => $query->whereKeyNot($ignoreItemId))
            ->orderByDesc('code')
            ->value('code');

        $nextNumber = 1;
        if ($lastCode && preg_match('/^'.preg_quote($prefix, '/').'(\d{6})$/', $lastCode, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
    }

    private function isItemCategory(?Category $category): bool
    {
        return $category && filled($category->code) && substr_count($category->code, '.') === 4;
    }

    private function qrSvg(string $value): string
    {
        $builder = new Builder(
            writer: new SvgWriter(),
            data: $value,
            size: 220,
            margin: 12
        );

        return $builder->build()->getString();
    }
}
