<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Location;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReferenceImportController extends Controller
{
    private const TYPES = ['categories', 'locations', 'units'];

    public function index()
    {
        return view('data-exchange.index', [
            'references' => collect(self::TYPES)->mapWithKeys(fn ($type) => [$type => $this->definition($type)]),
        ]);
    }

    public function create(string $type)
    {
        $this->definition($type);

        return redirect()->route('data-exchange.index', ['focus' => $type]);
    }

    public function template(string $type): StreamedResponse
    {
        $definition = $this->definition($type);
        AuditLog::record("{$definition['audit']}.import_template_download", "Template impor {$definition['label_lower']} diunduh.");

        return response()->streamDownload(function () use ($definition) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $definition['headers']);
            fputcsv($handle, $definition['example']);
            fclose($handle);
        }, "template-impor-{$definition['file']}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function export(string $type): StreamedResponse
    {
        $definition = $this->definition($type);
        AuditLog::record("{$definition['audit']}.export", "Master {$definition['label_lower']} diekspor ke CSV.");

        return response()->streamDownload(function () use ($type, $definition) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $definition['headers']);

            match ($type) {
                'categories' => Category::with('parent')->orderBy('code')->each(fn (Category $category) => fputcsv($handle, [
                    $category->code, $category->name, $category->parent?->code, $category->description, $category->is_active ? 1 : 0,
                ])),
                'locations' => Location::orderBy('name')->each(fn (Location $location) => fputcsv($handle, [
                    $location->name, $location->description, $location->is_active ? 1 : 0,
                ])),
                'units' => Unit::orderBy('name')->each(fn (Unit $unit) => fputcsv($handle, [
                    $unit->symbol, $unit->name, $unit->description, $unit->is_active ? 1 : 0,
                ])),
            };

            fclose($handle);
        }, "master-{$definition['file']}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request, string $type)
    {
        $definition = $this->definition($type);
        $request->validate(['csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $rows = $this->readCsv($request->file('csv_file')->getRealPath(), $definition);

        $processed = DB::transaction(fn () => match ($type) {
            'categories' => $this->importCategories($rows),
            'locations' => $this->importLocations($rows),
            'units' => $this->importUnits($rows),
        });

        AuditLog::record("{$definition['audit']}.import", "Impor {$definition['label_lower']} selesai.", null, ['processed' => $processed]);

        return redirect()->route("{$type}.index")
            ->with('success', "Impor selesai. {$processed} {$definition['label_lower']} ditambahkan atau diperbarui.");
    }

    private function readCsv(string $path, array $definition): array
    {
        $handle = fopen($path, 'r');
        $headers = fgetcsv($handle) ?: [];
        $headers = array_map(fn ($header) => mb_strtolower(trim((string) $header, "\xEF\xBB\xBF \t\n\r\0\x0B")), $headers);
        $headers = array_map(fn ($header) => $definition['aliases'][$header] ?? $header, $headers);
        $missing = array_diff($definition['required'], $headers);

        if ($missing) {
            fclose($handle);
            throw ValidationException::withMessages([
                'csv_file' => 'Kolom wajib tidak ditemukan: '.implode(', ', $missing).'. Gunakan template yang tersedia.',
            ]);
        }

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($values, fn ($value) => filled(trim((string) $value)))) === 0) {
                continue;
            }
            $values = array_pad($values, count($headers), null);
            $rows[] = ['line' => $line, 'data' => array_combine($headers, array_slice($values, 0, count($headers)))];
        }
        fclose($handle);

        if ($rows === []) {
            throw ValidationException::withMessages(['csv_file' => 'File CSV tidak memiliki baris data.']);
        }

        return $rows;
    }

    private function importCategories(array $rows): int
    {
        usort($rows, fn ($a, $b) => substr_count(trim((string) $a['data']['code']), '.') <=> substr_count(trim((string) $b['data']['code']), '.'));

        foreach ($rows as $row) {
            $data = $row['data'];
            $code = trim((string) ($data['code'] ?? ''));
            $name = trim((string) ($data['name'] ?? ''));
            $parentCode = trim((string) ($data['parent_code'] ?? ''));
            $this->requireValues($row['line'], compact('code', 'name'));
            $this->maximum($row['line'], 'code', $code, 255);
            $this->maximum($row['line'], 'name', $name, 100);
            $this->maximum($row['line'], 'description', (string) ($data['description'] ?? ''), 255);

            if (! preg_match('/^\d+(?:\.\d+)*$/', $code)) {
                $this->rowError($row['line'], 'kode kategori hanya boleh berupa angka yang dipisahkan titik.');
            }
            $expectedParent = str_contains($code, '.') ? substr($code, 0, strrpos($code, '.')) : '';
            if ($parentCode !== $expectedParent) {
                $this->rowError($row['line'], "parent_code harus '{$expectedParent}' sesuai struktur kode.");
            }
            $parent = $parentCode === '' ? null : Category::where('code', $parentCode)->first();
            if ($parentCode !== '' && ! $parent) {
                $this->rowError($row['line'], "kategori induk '{$parentCode}' belum tersedia.");
            }
            $duplicateName = Category::where('name', $name)->where('code', '!=', $code)->exists();
            if ($duplicateName) {
                $this->rowError($row['line'], "nama kategori '{$name}' sudah digunakan kode lain.");
            }

            Category::updateOrCreate(['code' => $code], [
                'parent_id' => $parent?->id,
                'name' => $name,
                'description' => $this->nullable($data['description'] ?? null),
                'is_active' => $this->active($data['is_active'] ?? '1', $row['line']),
            ]);
        }

        return count($rows);
    }

    private function importLocations(array $rows): int
    {
        foreach ($rows as $row) {
            $data = $row['data'];
            $name = trim((string) ($data['name'] ?? ''));
            $this->requireValues($row['line'], compact('name'));
            $this->maximum($row['line'], 'name', $name, 100);
            $this->maximum($row['line'], 'description', (string) ($data['description'] ?? ''), 255);
            Location::updateOrCreate(['name' => $name], [
                'description' => $this->nullable($data['description'] ?? null),
                'is_active' => $this->active($data['is_active'] ?? '1', $row['line']),
            ]);
        }

        return count($rows);
    }

    private function importUnits(array $rows): int
    {
        foreach ($rows as $row) {
            $data = $row['data'];
            $symbol = mb_strtolower(trim((string) ($data['symbol'] ?? '')));
            $name = trim((string) ($data['name'] ?? ''));
            $this->requireValues($row['line'], compact('symbol', 'name'));
            $this->maximum($row['line'], 'symbol', $symbol, 20);
            $this->maximum($row['line'], 'name', $name, 60);
            $this->maximum($row['line'], 'description', (string) ($data['description'] ?? ''), 255);
            if (! preg_match('/^[\pL\pN.\/-]+$/u', $symbol)) {
                $this->rowError($row['line'], 'singkatan satuan mengandung karakter yang tidak diperbolehkan.');
            }
            Unit::updateOrCreate(['symbol' => $symbol], [
                'name' => $name,
                'description' => $this->nullable($data['description'] ?? null),
                'is_active' => $this->active($data['is_active'] ?? '1', $row['line']),
            ]);
        }

        return count($rows);
    }

    private function requireValues(int $line, array $values): void
    {
        foreach ($values as $field => $value) {
            if (blank($value)) {
                $this->rowError($line, "kolom {$field} wajib diisi.");
            }
        }
    }

    private function maximum(int $line, string $field, string $value, int $length): void
    {
        if (mb_strlen(trim($value)) > $length) {
            $this->rowError($line, "kolom {$field} maksimal {$length} karakter.");
        }
    }

    private function active(mixed $value, int $line): bool
    {
        $value = mb_strtolower(trim((string) $value));
        if (in_array($value, ['1', 'ya', 'yes', 'true', 'aktif'], true)) {
            return true;
        }
        if (in_array($value, ['0', 'tidak', 'no', 'false', 'nonaktif'], true)) {
            return false;
        }
        $this->rowError($line, "nilai is_active '{$value}' tidak valid. Gunakan 1 atau 0.");
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function rowError(int $line, string $message): never
    {
        throw ValidationException::withMessages(['csv_file' => "Baris {$line}: {$message}"]);
    }

    private function definition(string $type): array
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        return match ($type) {
            'categories' => [
                'label' => 'Kategori', 'label_lower' => 'kategori', 'file' => 'kategori', 'audit' => 'category',
                'headers' => ['code', 'name', 'parent_code', 'description', 'is_active'],
                'required' => ['code', 'name', 'parent_code'],
                'aliases' => ['category_code' => 'code', 'category' => 'name'],
                'example' => ['1', 'Persediaan', '', 'Kelompok utama persediaan', '1'],
                'notes' => ['Urutkan kategori dari level induk ke anak.', 'parent_code harus sama dengan bagian kode sebelum titik terakhir.', 'Gunakan is_active 1 untuk aktif atau 0 untuk nonaktif.'],
            ],
            'locations' => [
                'label' => 'Lokasi', 'label_lower' => 'lokasi', 'file' => 'lokasi', 'audit' => 'location',
                'headers' => ['name', 'description', 'is_active'],
                'required' => ['name'],
                'aliases' => ['location' => 'name'],
                'example' => ['Gudang Utama', 'Penyimpanan persediaan utama', '1'],
                'notes' => ['Nama menjadi kunci pembaruan dan harus konsisten dengan impor barang.', 'Gunakan is_active 1 untuk aktif atau 0 untuk nonaktif.'],
            ],
            'units' => [
                'label' => 'Satuan', 'label_lower' => 'satuan', 'file' => 'satuan', 'audit' => 'unit',
                'headers' => ['symbol', 'name', 'description', 'is_active'],
                'required' => ['symbol', 'name'],
                'aliases' => ['unit' => 'symbol'],
                'example' => ['pcs', 'Pieces', 'Satuan per buah', '1'],
                'notes' => ['Singkatan menjadi kunci pembaruan dan otomatis disimpan dalam huruf kecil.', 'Singkatan tidak boleh mengandung spasi.', 'Gunakan is_active 1 untuk aktif atau 0 untuk nonaktif.'],
            ],
        };
    }
}
