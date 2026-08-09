<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\Unit;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemImportController extends Controller
{
    public function create()
    {
        return redirect()->route('data-exchange.index', ['focus' => 'items']);
    }

    public function export(): StreamedResponse
    {
        AuditLog::record('item.export', 'Master barang diekspor ke CSV.');

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['code', 'name', 'category_code', 'category', 'location', 'unit', 'purchase_unit', 'purchase_unit_conversion', 'stock', 'minimum_stock', 'approval_threshold', 'is_priority', 'is_special_order', 'description', 'is_active']);
            Item::with(['category', 'location'])->orderBy('code')->chunk(200, function ($items) use ($handle) {
                foreach ($items as $item) {
                    fputcsv($handle, [
                        $item->code,
                        $item->name,
                        $item->category?->code,
                        $item->category?->name,
                        $item->location?->name,
                        $item->unit,
                        $item->purchase_unit,
                        $item->purchase_unit_conversion,
                        $item->stock,
                        $item->minimum_stock,
                        $item->approval_threshold,
                        $item->is_priority ? 1 : 0,
                        $item->is_special_order ? 1 : 0,
                        $item->description,
                        $item->is_active ? 1 : 0,
                    ]);
                }
            });
            fclose($handle);
        }, 'master-barang.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(): StreamedResponse
    {
        AuditLog::record('item.import_template_download', 'Template import barang diunduh.');

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['code', 'name', 'category_code', 'category', 'location', 'unit', 'purchase_unit', 'purchase_unit_conversion', 'stock', 'minimum_stock', 'approval_threshold', 'is_priority', 'is_special_order', 'description', 'is_active']);
            fputcsv($handle, ['', 'Contoh Barang', '1.01.03.01.001', 'Alat Tulis', '', 'pcs', 'lusin', '12', '10', '3', '10', '0', '0', 'Contoh deskripsi', '1']);
            fclose($handle);
        }, 'template-import-barang.csv');
    }

    public function preview(Request $request)
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        [$rows, $importErrors] = $this->readRows($request);
        $request->session()->put('item_import_rows', $rows);

        return view('items.import.preview', [
            'rows' => array_slice($rows, 0, 20),
            'importErrors' => $importErrors,
            'totalRows' => count($rows),
        ]);
    }

    public function store(Request $request)
    {
        $rows = $request->session()->pull('item_import_rows', []);
        $imported = 0;
        $skipped = 0;

        foreach ($rows as $data) {
            if (blank($data['name'] ?? null)) {
                $skipped++;
                continue;
            }

            $category = $this->resolveCategory($data);
            if (! $this->isItemCategory($category)) {
                $skipped++;
                continue;
            }

            $code = blank($data['code'] ?? null)
                ? $this->generateItemCode($category)
                : trim($data['code']);
            $locationId = $this->resolveLocationId($data);
            if (filled($data['location'] ?? null) && ! $locationId) {
                $skipped++;
                continue;
            }
            $stockSymbol = mb_strtolower(trim((string) ($data['unit'] ?? 'pcs')));
            $purchaseSymbol = mb_strtolower(trim((string) ($data['purchase_unit'] ?? $stockSymbol)));
            $stockUnit = Unit::where('symbol', $stockSymbol)->where('is_active', true)->first();
            $purchaseUnit = Unit::where('symbol', $purchaseSymbol)->where('is_active', true)->first();

            if (! $stockUnit || ! $purchaseUnit) {
                $skipped++;
                continue;
            }

            $item = Item::updateOrCreate(['code' => $code], [
                'name' => trim($data['name']),
                'category_id' => $category?->id,
                'location_id' => $locationId,
                'unit' => $stockUnit->symbol,
                'stock_unit_id' => $stockUnit->id,
                'purchase_unit' => $purchaseUnit->symbol,
                'purchase_unit_id' => $purchaseUnit->id,
                'purchase_unit_conversion' => max(1, (int) ($data['purchase_unit_conversion'] ?? 1)),
                'stock' => max(0, (int) ($data['stock'] ?? 0)),
                'minimum_stock' => max(0, (int) ($data['minimum_stock'] ?? 5)),
                'approval_threshold' => max(1, (int) ($data['approval_threshold'] ?? 10)),
                'is_priority' => $this->truthy($data['is_priority'] ?? false),
                'is_special_order' => $this->truthy($data['is_special_order'] ?? false),
                'description' => $data['description'] ?? null,
                'is_active' => ! array_key_exists('is_active', $data) || $this->truthy($data['is_active']),
            ]);

            if ($locationId) {
                $item->locationStocks()->updateOrCreate(
                    ['location_id' => $locationId],
                    ['stock' => max(0, (int) ($data['stock'] ?? 0))]
                );
                $item->syncTotalStock();
            }

            $imported++;
        }

        AuditLog::record('item.import', 'Import CSV barang selesai.', null, [
            'imported' => $imported,
            'skipped' => $skipped,
        ]);

        return redirect()->route('items.index')->with('success', "Import selesai. {$imported} barang diproses, {$skipped} baris dilewati.");
    }

    private function readRows(Request $request): array
    {
        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        $rows = [];
        $errors = [];
        $line = 1;
        $activeUnits = Unit::where('is_active', true)->pluck('symbol')
            ->map(fn ($symbol) => mb_strtolower(trim((string) $symbol)))
            ->all();

        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            $data = $this->mapRow($header, $row);
            $rows[] = $data;

            if (blank($data['name'] ?? null)) {
                $errors[] = "Baris {$line}: name wajib diisi.";
            }

            if (blank($data['code'] ?? null) && blank($data['category_code'] ?? null)) {
                $errors[] = "Baris {$line}: isi code barang atau category_code untuk generate otomatis.";
            }

            $category = $this->resolveCategory($data);
            if (! $this->isItemCategory($category)) {
                $categoryReference = trim((string) ($data['category_code'] ?? $data['category'] ?? '-'));
                $errors[] = "Baris {$line}: kategori '{$categoryReference}' tidak tersedia, nonaktif, atau bukan kategori barang pada Master Kategori.";
            }

            if (filled($data['location'] ?? null) && ! $this->resolveLocationId($data)) {
                $errors[] = "Baris {$line}: lokasi '".trim((string) $data['location'])."' tidak tersedia atau nonaktif pada Master Lokasi.";
            }

            $stockSymbol = mb_strtolower(trim((string) ($data['unit'] ?? 'pcs')));
            $purchaseSymbol = mb_strtolower(trim((string) ($data['purchase_unit'] ?? $stockSymbol)));
            if (! in_array($stockSymbol, $activeUnits, true)) {
                $errors[] = "Baris {$line}: satuan stok '{$stockSymbol}' tidak tersedia atau nonaktif pada Master Satuan.";
            }
            if (! in_array($purchaseSymbol, $activeUnits, true)) {
                $errors[] = "Baris {$line}: satuan pembelian '{$purchaseSymbol}' tidak tersedia atau nonaktif pada Master Satuan.";
            }
        }

        fclose($handle);

        return [$rows, $errors];
    }

    private function mapRow(?array $header, array $row): array
    {
        if (! $header) {
            return [];
        }

        $keys = array_map(fn ($key) => strtolower(trim((string) $key)), $header);
        $values = array_pad($row, count($keys), null);

        return array_combine($keys, $values) ?: [];
    }

    private function truthy(mixed $value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'ya', 'yes', 'y'], true);
    }

    private function resolveCategory(array $data): ?Category
    {
        if (! blank($data['category_code'] ?? null)) {
            $category = Category::where('code', trim($data['category_code']))
                ->where('is_active', true)
                ->first();
            if ($category) {
                return $category;
            }
        }

        if (blank($data['category'] ?? null)) {
            return null;
        }

        return Category::where('name', trim($data['category']))
            ->where('is_active', true)
            ->first();
    }

    private function resolveLocationId(array $data): ?int
    {
        if (blank($data['location'] ?? null)) {
            return null;
        }

        return Location::where('name', trim($data['location']))
            ->where('is_active', true)
            ->value('id');
    }

    private function generateItemCode(Category $category): string
    {
        $prefix = $category->code.'.';
        $lastCode = Item::where('code', 'like', $prefix.'%')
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
}
