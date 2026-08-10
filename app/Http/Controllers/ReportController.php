<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemRequest;
use App\Models\StockMovement;
use App\Models\StockOpname;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index', [
            'reports' => $this->reportDefinitions(),
            'selectedAnalysis' => $this->analysisMode(),
            'trendFilters' => $this->trendFilters(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'items' => Item::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(string $report)
    {
        $definition = collect($this->reportDefinitions())->firstWhere('key', $report);
        abort_unless($definition, 404);

        return view('reports.show', [
            'report' => $definition,
            'headers' => $definition['headers'],
            'rows' => $definition['rows'],
        ]);
    }

    public function stockExcel(): BinaryFileResponse
    {
        return $this->downloadXlsx('laporan-stok.xlsx', 'Laporan Stok Barang', $this->stockRows());
    }

    public function movementExcel(): BinaryFileResponse
    {
        return $this->downloadXlsx('laporan-transaksi.xlsx', 'Laporan Transaksi Barang', $this->movementRows());
    }

    public function stockPdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-stok.pdf', 'Laporan Stok Barang', $this->stockRows());
    }

    public function movementPdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-transaksi.pdf', 'Laporan Transaksi Barang', $this->movementRows());
    }

    public function trendExcel(): BinaryFileResponse
    {
        return $this->downloadXlsx('laporan-tren-transaksi.xlsx', 'Tren Transaksi', $this->trendRows());
    }

    public function trendPdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-tren-transaksi.pdf', 'Tren Transaksi', $this->trendRows());
    }

    public function stockOpnameExcel(): BinaryFileResponse
    {
        return $this->downloadXlsx('laporan-stok-opname.xlsx', 'Stok Opname', $this->stockOpnameRows());
    }

    public function stockOpnamePdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-stok-opname.pdf', 'Stok Opname', $this->stockOpnameRows());
    }

    public function itemRequestExcel(): BinaryFileResponse
    {
        return $this->downloadXlsx('laporan-pengajuan-barang.xlsx', 'Pengajuan Barang', $this->itemRequestRows());
    }

    public function itemRequestPdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-pengajuan-barang.pdf', 'Pengajuan Barang', $this->itemRequestRows());
    }

    public function topUsersOutExcel(): BinaryFileResponse
    {
        return $this->downloadXlsx('laporan-top-user-barang-keluar.xlsx', 'Top User Barang Keluar', $this->topUserRows('out'));
    }

    public function topUsersOutPdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-top-user-barang-keluar.pdf', 'Top User Barang Keluar', $this->topUserRows('out'));
    }

    public function topUsersInExcel(): BinaryFileResponse
    {
        return $this->downloadXlsx('laporan-top-user-barang-masuk.xlsx', 'Top User Barang Masuk', $this->topUserRows('in'));
    }

    public function topUsersInPdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-top-user-barang-masuk.pdf', 'Top User Barang Masuk', $this->topUserRows('in'));
    }

    public function topItemsOutExcel(): BinaryFileResponse
    {
        return $this->downloadXlsx('laporan-top-barang-keluar.xlsx', $this->topItemTitle('out'), $this->topItemRows('out'));
    }

    public function topItemsOutPdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-top-barang-keluar.pdf', $this->topItemTitle('out'), $this->topItemRows('out'));
    }

    public function topItemsInExcel(): BinaryFileResponse
    {
        return $this->downloadXlsx('laporan-top-barang-masuk.xlsx', $this->topItemTitle('in'), $this->topItemRows('in'));
    }

    public function topItemsInPdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-top-barang-masuk.pdf', $this->topItemTitle('in'), $this->topItemRows('in'));
    }

    public function lowStockExcel(): BinaryFileResponse
    {
        return $this->downloadXlsx('laporan-stok-rendah.xlsx', 'Stok Rendah', $this->lowStockRows());
    }

    public function lowStockPdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-stok-rendah.pdf', 'Stok Rendah', $this->lowStockRows());
    }

    private function stockRows(): array
    {
        $rows = [['Kode', 'Nama', 'Kategori', 'Lokasi', 'Stok', 'Satuan Stok', 'Satuan Beli', 'Isi per Satuan Beli', 'Minimum', 'Batas Persetujuan Keluar', 'Prioritas', 'Status']];

        Item::with(['category', 'location'])->orderByDesc('stock')->orderBy('name')->chunk(100, function (Collection $items) use (&$rows) {
            foreach ($items as $item) {
                $rows[] = [
                    $item->code,
                    $item->name,
                    $item->category?->name,
                    $item->location?->name,
                    $item->stock,
                    $item->unit,
                    $item->purchase_unit ?? $item->unit,
                    $item->purchase_unit_conversion ?? 1,
                    $item->minimum_stock,
                    $item->approval_threshold,
                    $item->is_priority ? 'Ya' : 'Tidak',
                    ($item->is_active ? 'Aktif' : 'Nonaktif').' - '.($item->is_low_stock ? 'Stok rendah' : 'Aman'),
                ];
            }
        });

        return $rows;
    }

    private function movementRows(): array
    {
        $rows = [['Tanggal', 'Kode', 'Barang', 'Lokasi', 'Tipe', 'Status', 'Jenis Dokumen', 'Dokumen Terkait', 'Alasan Koreksi/Pembatalan', 'Jumlah Input', 'Jumlah Stok', 'Stok Sebelum', 'Stok Sesudah', 'User', 'Approver', 'Referensi', 'Catatan', 'Verifikasi', 'Verifikator', 'Waktu Verifikasi']];

        StockMovement::with(['item', 'location', 'user', 'approver', 'verifier', 'correctionMovement', 'originalMovement'])->latest('movement_date')->chunk(100, function (Collection $movements) use (&$rows) {
            foreach ($movements as $movement) {
                $rows[] = [
                    $movement->movement_date->format('Y-m-d'),
                    $movement->item?->code,
                    $movement->item?->name,
                    $movement->location?->name ?? $movement->item?->location?->name,
                    $movement->type === 'in' ? 'Masuk' : 'Keluar',
                    match ($movement->status) {
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'cancelled' => 'Dibatalkan',
                        default => 'Menunggu',
                    },
                    $movement->isCorrection() ? 'Koreksi' : ($movement->correctionMovement ? 'Dikoreksi' : 'Transaksi'),
                    $movement->isCorrection()
                        ? $movement->originalMovement?->transactionNumber()
                        : $movement->correctionMovement?->transactionNumber(),
                    $movement->correction_reason ?? $movement->cancellation_reason,
                    ($movement->input_quantity ?? $movement->quantity).' '.($movement->input_unit ?? $movement->item?->unit),
                    $movement->quantity.' '.$movement->item?->unit,
                    $movement->stock_before,
                    $movement->stock_after,
                    $movement->user?->name,
                    $movement->approver?->name,
                    $movement->reference,
                    $movement->notes,
                    $movement->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi',
                    $movement->verifier?->name,
                    $movement->verified_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                ];
            }
        });

        return $rows;
    }

    private function stockOpnameRows(): array
    {
        $rows = [['Tanggal', 'Kode', 'Barang', 'Lokasi', 'Stok Sistem', 'Stok Aktual', 'Selisih', 'Penyesuaian', 'Petugas', 'Verifikasi', 'Verifikator', 'Waktu Verifikasi', 'Catatan']];

        StockOpname::with(['item', 'location', 'user', 'verifier'])
            ->latest('opname_date')
            ->latest()
            ->chunk(100, function (Collection $opnames) use (&$rows) {
                foreach ($opnames as $opname) {
                    $rows[] = [
                        $opname->opname_date?->format('Y-m-d'),
                        $opname->item?->code,
                        $opname->item?->name,
                        $opname->location?->name,
                        $opname->system_stock,
                        $opname->actual_stock,
                        $opname->difference,
                        $opname->apply_adjustment ? 'Diterapkan' : 'Tidak diterapkan',
                        $opname->user?->name,
                        $opname->isVerified() ? 'Terverifikasi' : 'Belum diverifikasi',
                        $opname->verifier?->name,
                        $opname->verified_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                        $opname->notes,
                    ];
                }
            });

        return $rows;
    }

    private function itemRequestRows(): array
    {
        $rows = [['Dibuat', 'Pemohon', 'Barang', 'Spesifikasi', 'Jumlah', 'Tanggal Dibutuhkan', 'Keperluan', 'Status', 'Reviewer', 'Waktu Review', 'Catatan Admin']];

        ItemRequest::with(['user', 'reviewer'])
            ->latest()
            ->chunk(100, function (Collection $requests) use (&$rows) {
                foreach ($requests as $itemRequest) {
                    $rows[] = [
                        $itemRequest->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                        $itemRequest->user?->name,
                        $itemRequest->requested_name,
                        $itemRequest->specification,
                        $itemRequest->quantity.' '.$itemRequest->unit,
                        $itemRequest->needed_date?->format('Y-m-d'),
                        $itemRequest->purpose,
                        match ($itemRequest->status) {
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            'fulfilled' => 'Terpenuhi',
                            default => 'Menunggu',
                        },
                        $itemRequest->reviewer?->name,
                        $itemRequest->reviewed_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                        $itemRequest->admin_notes,
                    ];
                }
            });

        return $rows;
    }

    private function trendRows(): array
    {
        $filters = $this->trendFilters();
        $driver = DB::connection()->getDriverName();
        $periodExpression = match ($filters['group']) {
            'monthly' => in_array($driver, ['mysql', 'mariadb'], true)
                ? "DATE_FORMAT(movement_date, '%Y-%m')"
                : "strftime('%Y-%m', movement_date)",
            'yearly' => in_array($driver, ['mysql', 'mariadb'], true)
                ? 'YEAR(movement_date)'
                : "strftime('%Y', movement_date)",
            default => in_array($driver, ['mysql', 'mariadb'], true)
                ? 'DATE(movement_date)'
                : 'date(movement_date)',
        };

        $rows = [['Periode', 'Jumlah Masuk', 'Frekuensi Masuk', 'Jumlah Keluar', 'Frekuensi Keluar', 'Perubahan Bersih']];

        StockMovement::query()
            ->selectRaw("{$periodExpression} as period")
            ->selectRaw("SUM(CASE WHEN type = 'in' THEN quantity ELSE 0 END) as quantity_in")
            ->selectRaw("SUM(CASE WHEN type = 'in' THEN 1 ELSE 0 END) as frequency_in")
            ->selectRaw("SUM(CASE WHEN type = 'out' THEN quantity ELSE 0 END) as quantity_out")
            ->selectRaw("SUM(CASE WHEN type = 'out' THEN 1 ELSE 0 END) as frequency_out")
            ->effectiveApproved()
            ->whereDate('movement_date', '>=', $filters['date_from'])
            ->whereDate('movement_date', '<=', $filters['date_to'])
            ->when($filters['item_id'], fn ($query, $itemId) => $query->where('item_id', $itemId))
            ->when(! $filters['item_id'] && $filters['category_id'], fn ($query) => $query->whereHas('item', fn ($itemQuery) => $itemQuery->where('category_id', $filters['category_id'])))
            ->groupBy(DB::raw($periodExpression))
            ->orderBy('period')
            ->get()
            ->each(function ($row) use (&$rows) {
                $quantityIn = (int) $row->quantity_in;
                $quantityOut = (int) $row->quantity_out;
                $rows[] = [
                    $row->period,
                    $quantityIn,
                    (int) $row->frequency_in,
                    $quantityOut,
                    (int) $row->frequency_out,
                    $quantityIn - $quantityOut,
                ];
            });

        return $rows;
    }

    private function trendFilters(): array
    {
        $dateTo = $this->validDate(request('date_to')) ?? now()->toDateString();
        $dateFrom = $this->validDate(request('date_from')) ?? now()->subDays(29)->toDateString();

        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'group' => in_array(request('trend_group'), ['daily', 'monthly', 'yearly'], true) ? request('trend_group') : 'daily',
            'category_id' => request()->integer('trend_category_id') ?: null,
            'item_id' => request()->integer('trend_item_id') ?: null,
        ];
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || blank($value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function topItemRows(string $type): array
    {
        $rows = [['Peringkat', 'Kode', 'Barang', 'Jumlah', 'Frekuensi', 'Satuan']];
        $rank = 1;
        $analysisMode = $this->analysisMode();

        StockMovement::selectRaw('item_id, SUM(quantity) as total_quantity, COUNT(*) as total_transactions')
            ->with('item')
            ->where('type', $type)
            ->effectiveApproved()
            ->groupBy('item_id')
            ->when(
                $analysisMode === 'frequency',
                fn ($query) => $query->orderByDesc('total_transactions')->orderByDesc('total_quantity'),
                fn ($query) => $query->orderByDesc('total_quantity')->orderByDesc('total_transactions')
            )
            ->get()
            ->each(function ($row) use (&$rows, &$rank) {
                $rows[] = [$rank++, $row->item?->code ?? '-', $row->item?->name ?? '-', $row->total_quantity, $row->total_transactions, $row->item?->unit ?? ''];
            });

        return $rows;
    }

    private function topUserRows(string $type): array
    {
        $rows = [['Peringkat', 'User', 'Email', 'Role', 'Total '.$this->typeLabel($type)]];
        $rank = 1;

        StockMovement::select('user_id', DB::raw('SUM(quantity) as total_quantity'))
            ->with('user')
            ->where('type', $type)
            ->effectiveApproved()
            ->groupBy('user_id')
            ->orderByDesc('total_quantity')
            ->get()
            ->each(function ($row) use (&$rows, &$rank) {
                $rows[] = [$rank++, $row->user?->name ?? '-', $row->user?->email ?? '-', $row->user?->role ?? '-', $row->total_quantity];
            });

        return $rows;
    }

    private function lowStockRows(): array
    {
        $rows = [['Kode', 'Barang', 'Stok', 'Minimum', 'Kekurangan', 'Satuan']];

        Item::where('is_active', true)
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->orderBy('stock')
            ->orderBy('name')
            ->get()
            ->each(function (Item $item) use (&$rows) {
                $rows[] = [$item->code, $item->name, $item->stock, $item->minimum_stock, max(0, $item->minimum_stock - $item->stock), $item->unit];
            });

        return $rows;
    }

    private function typeLabel(string $type): string
    {
        return $type === 'in' ? 'Barang Masuk' : 'Barang Keluar';
    }

    private function analysisMode(): string
    {
        return request('analysis') === 'frequency' ? 'frequency' : 'quantity';
    }

    private function topItemTitle(string $type): string
    {
        if ($this->analysisMode() === 'frequency') {
            return $type === 'in' ? 'Barang Paling Sering Masuk' : 'Barang Paling Sering Keluar';
        }

        return $type === 'in' ? 'Barang Masuk Terbesar' : 'Barang Paling Banyak Digunakan';
    }

    private function topItemDescription(string $type): string
    {
        $direction = $type === 'in' ? 'masuk' : 'keluar';

        if ($this->analysisMode() === 'frequency') {
            return "Diurutkan berdasarkan frekuensi transaksi barang {$direction} yang disetujui.";
        }

        return "Diurutkan berdasarkan jumlah barang {$direction} yang disetujui.";
    }

    private function reportDefinitions(): array
    {
        $reports = [];

        if (request()->user()->isAdmin()) {
            $reports[] = $this->reportDefinition(
                'top-users-out',
                'Pengguna Barang Keluar Teratas',
                'Mengurutkan seluruh pengguna berdasarkan jumlah barang keluar yang disetujui. Cocok untuk melihat penggunaan barang per pengguna.',
                ['#', 'Pengguna', 'Email', 'Peran', 'Jumlah'],
                array_slice($this->topUserRows('out'), 1),
                'reports.top-users-out.excel',
                'reports.top-users-out.pdf',
            );
        }

        $reports[] = $this->reportDefinition(
            'top-items-out',
            $this->topItemTitle('out'),
            $this->topItemDescription('out'),
            ['#', 'Kode', 'Barang', 'Jumlah', 'Frekuensi', 'Satuan'],
            array_slice($this->topItemRows('out'), 1),
            'reports.top-items-out.excel',
            'reports.top-items-out.pdf',
            ['analysis' => $this->analysisMode()],
        );

        $reports[] = $this->reportDefinition(
            'top-users-in',
            'Pengguna Barang Masuk Teratas',
            'Mengurutkan pengguna berdasarkan jumlah barang masuk yang disetujui. Cocok untuk memantau kontribusi penambahan stok.',
            ['#', 'Pengguna', 'Email', 'Peran', 'Jumlah'],
            array_slice($this->topUserRows('in'), 1),
            'reports.top-users-in.excel',
            'reports.top-users-in.pdf',
        );
        $reports[] = $this->reportDefinition(
            'top-items-in',
            $this->topItemTitle('in'),
            $this->topItemDescription('in'),
            ['#', 'Kode', 'Barang', 'Jumlah', 'Frekuensi', 'Satuan'],
            array_slice($this->topItemRows('in'), 1),
            'reports.top-items-in.excel',
            'reports.top-items-in.pdf',
            ['analysis' => $this->analysisMode()],
        );
        $reports[] = $this->reportDefinition(
            'low-stock',
            'Stok Rendah',
            'Daftar barang yang stoknya sama dengan atau di bawah minimum, diurutkan dari stok paling sedikit.',
            ['Kode', 'Barang', 'Stok', 'Minimum', 'Kurang', 'Satuan'],
            array_slice($this->lowStockRows(), 1),
            'reports.low-stock.excel',
            'reports.low-stock.pdf',
        );
        $reports[] = $this->reportDefinition(
            'stock',
            'Stok Barang',
            'Daftar master barang lengkap, diurutkan dari stok paling banyak.',
            ['Kode', 'Nama', 'Kategori', 'Lokasi', 'Stok', 'Satuan Stok', 'Satuan Beli', 'Isi/Beli', 'Minimum', 'Batas Persetujuan', 'Prioritas', 'Status'],
            array_slice($this->stockRows(), 1),
            'reports.stock.excel',
            'reports.stock.pdf',
        );
        $reports[] = $this->reportDefinition(
            'stock-opnames',
            'Stok Opname',
            'Riwayat perbandingan stok sistem dan stok aktual beserta status verifikasinya.',
            ['Tanggal', 'Kode', 'Barang', 'Lokasi', 'Stok Sistem', 'Stok Aktual', 'Selisih', 'Penyesuaian', 'Petugas', 'Verifikasi', 'Verifikator', 'Waktu Verifikasi', 'Catatan'],
            array_slice($this->stockOpnameRows(), 1),
            'reports.stock-opnames.excel',
            'reports.stock-opnames.pdf',
        );
        if (request()->user()->isAdmin()) {
            $reports[] = $this->reportDefinition(
                'item-requests',
                'Pengajuan Barang',
                'Daftar lengkap pengajuan barang beserta keputusan, reviewer, dan catatan tindak lanjut.',
                ['Dibuat', 'Pemohon', 'Barang', 'Spesifikasi', 'Jumlah', 'Tanggal Dibutuhkan', 'Keperluan', 'Status', 'Peninjau', 'Waktu Peninjauan', 'Catatan Admin'],
                array_slice($this->itemRequestRows(), 1),
                'reports.item-requests.excel',
                'reports.item-requests.pdf',
            );
        }
        $trendFilters = $this->trendFilters();
        $reports[] = $this->reportDefinition(
            'trend',
            'Tren Transaksi',
            'Rekap jumlah dan frekuensi barang masuk/keluar yang disetujui. Gunakan filter barang saat membandingkan jumlah agar satuannya seragam.',
            ['Periode', 'Jumlah Masuk', 'Frekuensi Masuk', 'Jumlah Keluar', 'Frekuensi Keluar', 'Perubahan Bersih'],
            array_slice($this->trendRows(), 1),
            'reports.trend.excel',
            'reports.trend.pdf',
            [
                'date_from' => $trendFilters['date_from'],
                'date_to' => $trendFilters['date_to'],
                'trend_group' => $trendFilters['group'],
                'trend_category_id' => $trendFilters['category_id'],
                'trend_item_id' => $trendFilters['item_id'],
            ],
        );
        $reports[] = $this->reportDefinition(
            'movements',
            'Transaksi Barang',
            'Riwayat barang masuk dan keluar lengkap, diurutkan dari waktu transaksi paling baru.',
            ['Tanggal', 'Kode', 'Barang', 'Lokasi', 'Tipe', 'Status', 'Jenis Dokumen', 'Dokumen Terkait', 'Alasan Koreksi/Pembatalan', 'Jumlah Input', 'Jumlah Stok', 'Stok Sebelum', 'Stok Sesudah', 'User', 'Approver', 'Referensi', 'Catatan', 'Verifikasi', 'Verifikator', 'Waktu Verifikasi'],
            array_slice($this->movementRows(), 1),
            'reports.movements.excel',
            'reports.movements.pdf',
        );

        return $reports;
    }

    private function reportDefinition(string $key, string $title, string $description, array $headers, array $rows, string $excelRoute, string $pdfRoute, array $query = []): array
    {
        $query = array_filter($query, fn ($value) => filled($value));

        return compact('key', 'title', 'description', 'headers', 'rows', 'excelRoute', 'pdfRoute', 'query');
    }

    private function downloadXlsx(string $filename, string $sheetName, array $rows): BinaryFileResponse
    {
        $path = storage_path('app/'.$filename);
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $this->xlsxContentTypes());
        $zip->addFromString('_rels/.rels', $this->xlsxRels());
        $zip->addFromString('xl/workbook.xml', $this->xlsxWorkbook($sheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->xlsxWorkbookRels());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->xlsxSheet($rows));
        $zip->close();

        AuditLog::record('report.download', 'Laporan Excel diunduh: '.$sheetName, null, [
            'format' => 'xlsx',
            'filename' => $filename,
            'report' => $sheetName,
        ]);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function downloadPdf(string $filename, string $title, array $rows): BinaryFileResponse
    {
        $path = storage_path('app/'.$filename);
        file_put_contents($path, $this->simplePdf($title, $rows));

        AuditLog::record('report.download', 'Laporan PDF diunduh: '.$title, null, [
            'format' => 'pdf',
            'filename' => $filename,
            'report' => $title,
        ]);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/pdf',
        ])->deleteFileAfterSend(true);
    }

    private function xlsxSheet(array $rows): string
    {
        $xmlRows = '';

        foreach ($rows as $rowIndex => $row) {
            $cells = '';

            foreach (array_values($row) as $columnIndex => $value) {
                $cell = $this->columnName($columnIndex + 1).($rowIndex + 1);
                $escaped = htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
                $cells .= '<c r="'.$cell.'" t="inlineStr"><is><t>'.$escaped.'</t></is></c>';
            }

            $xmlRows .= '<row r="'.($rowIndex + 1).'">'.$cells.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.$xmlRows.'</sheetData></worksheet>';
    }

    private function xlsxContentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private function xlsxRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function xlsxWorkbook(string $sheetName): string
    {
        $escaped = htmlspecialchars($sheetName, ENT_QUOTES | ENT_XML1, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$escaped.'" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private function xlsxWorkbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';
    }

    private function columnName(int $number): string
    {
        $name = '';

        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)).$name;
            $number = intdiv($number, 26);
        }

        return $name;
    }

    private function simplePdf(string $title, array $rows): string
    {
        $header = array_values($rows[0] ?? []);
        $bodyRows = array_slice($rows, 1);
        $columnWidths = $this->pdfColumnWidths($header, $bodyRows);
        $headerHeight = $this->pdfRowHeight($header, $columnWidths, true);
        $availableHeight = 462;
        $pageChunks = [[]];
        $usedHeight = $headerHeight;

        foreach ($bodyRows as $row) {
            $rowHeight = $this->pdfRowHeight($row, $columnWidths, false);
            if ($pageChunks[count($pageChunks) - 1] !== [] && ($usedHeight + $rowHeight) > $availableHeight) {
                $pageChunks[] = [];
                $usedHeight = $headerHeight;
            }

            $pageChunks[count($pageChunks) - 1][] = $row;
            $usedHeight += $rowHeight;
        }

        $objects = [
            '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj',
            '2 0 obj << /Type /Pages /Kids ['.collect(range(0, count($pageChunks) - 1))->map(fn ($index) => (3 + ($index * 2)).' 0 R')->implode(' ').'] /Count '.count($pageChunks).' >> endobj',
        ];

        foreach ($pageChunks as $index => $chunk) {
            $pageObject = 3 + ($index * 2);
            $contentObject = $pageObject + 1;
            $content = $this->pdfTablePage($title, $header, $chunk, $index + 1, count($pageChunks), $columnWidths);
            $objects[] = $pageObject.' 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 '.(3 + (count($pageChunks) * 2)).' 0 R >> >> /Contents '.$contentObject.' 0 R >> endobj';
            $objects[] = $contentObject.' 0 obj << /Length '.strlen($content).' >> stream'."\n".$content."\nendstream endobj";
        }

        $objects[] = (3 + (count($pageChunks) * 2)).' 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj';

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object."\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\nstartxref\n".$xref."\n%%EOF";
    }

    private function pdfTablePage(string $title, array $header, array $rows, int $page, int $totalPages, array $columnWidths): string
    {
        $left = 34;
        $top = 500;
        $tableWidth = 774;
        $columns = max(1, count($header));
        $content = "BT\n/F1 15 Tf\n".$left." 552 Td\n(".$this->pdfText($title).") Tj\nET\n";
        $content .= "BT\n/F1 8 Tf\n".$left." 532 Td\n(Tanggal cetak: ".now()->format('Y-m-d H:i')." - Halaman {$page}/{$totalPages}) Tj\nET\n";

        $allRows = [$header, ...$rows];
        $y = $top;

        foreach ($allRows as $rowIndex => $row) {
            $isHeader = $rowIndex === 0;
            $rowHeight = $this->pdfRowHeight($row, $columnWidths, $isHeader);
            $content .= $this->pdfRect($left, $y - $rowHeight + 3, $tableWidth, $rowHeight);

            $x = $left;
            $content .= $this->pdfLine($x, $y + 3, $x, $y - $rowHeight + 3);
            foreach ($columnWidths as $width) {
                $x += $width;
                $content .= $this->pdfLine($x, $y + 3, $x, $y - $rowHeight + 3);
            }

            $x = $left;
            foreach (array_pad(array_values($row), $columns, '') as $column => $value) {
                $width = $columnWidths[$column] ?? ($tableWidth / $columns);
                $fontSize = $isHeader ? 7.5 : 7;
                $maxChars = max(6, (int) floor(($width - 8) / ($fontSize * .54)));
                $lines = $this->pdfWrapText((string) $value, $maxChars);
                $lineY = $y - 11;

                foreach ($lines as $line) {
                    $content .= "BT\n/F1 {$fontSize} Tf\n".($x + 4)." {$lineY} Td\n(".$this->pdfText($line).") Tj\nET\n";
                    $lineY -= 9;
                }

                $x += $width;
            }

            $y -= $rowHeight;
        }

        return $content;
    }

    private function pdfColumnWidths(array $header, array $rows): array
    {
        $columns = max(1, count($header));
        $scores = array_fill(0, $columns, 12);

        foreach ([$header, ...array_slice($rows, 0, 80)] as $row) {
            foreach (array_pad(array_values($row), $columns, '') as $index => $value) {
                $scores[$index] = max($scores[$index], $this->pdfTextScore((string) $value));
            }
        }

        $minimums = array_fill(0, $columns, 44);
        $available = 774 - array_sum($minimums);
        $totalScore = max(1, array_sum($scores));

        return array_map(
            fn (int $minimum, float $score) => $minimum + ($available * ($score / $totalScore)),
            $minimums,
            $scores
        );
    }

    private function pdfRowHeight(array $row, array $columnWidths, bool $isHeader): float
    {
        $fontSize = $isHeader ? 7.5 : 7;
        $maxLines = 1;

        foreach (array_pad(array_values($row), count($columnWidths), '') as $index => $value) {
            $width = $columnWidths[$index] ?? 80;
            $maxChars = max(6, (int) floor(($width - 8) / ($fontSize * .54)));
            $maxLines = max($maxLines, count($this->pdfWrapText((string) $value, $maxChars)));
        }

        return max(22, 13 + ($maxLines * 9));
    }

    private function pdfWrapText(string $text, int $maxChars): array
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if ($text === '') {
            return [''];
        }

        $lines = [];
        $line = '';

        foreach (explode(' ', $text) as $word) {
            while (strlen($word) > $maxChars) {
                if ($line !== '') {
                    $lines[] = $line;
                    $line = '';
                }

                $lines[] = substr($word, 0, $maxChars);
                $word = substr($word, $maxChars);
            }

            $candidate = $line === '' ? $word : $line.' '.$word;
            if (strlen($candidate) <= $maxChars) {
                $line = $candidate;

                continue;
            }

            if ($line !== '') {
                $lines[] = $line;
            }
            $line = $word;
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines ?: [''];
    }

    private function pdfTextScore(string $text): int
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if ($text === '') {
            return 4;
        }

        $longestWord = max(array_map('strlen', explode(' ', $text)));

        return min(42, max($longestWord, (int) ceil(strlen($text) / 3)));
    }

    private function pdfLine(float $x1, float $y1, float $x2, float $y2): string
    {
        return sprintf("%.2F %.2F m %.2F %.2F l S\n", $x1, $y1, $x2, $y2);
    }

    private function pdfRect(float $x, float $y, float $width, float $height): string
    {
        return sprintf("%.2F %.2F %.2F %.2F re S\n", $x, $y, $width, $height);
    }

    private function pdfText(string $text): string
    {
        return str_replace(["\r", "\n", '\\', '(', ')'], ['', ' ', '\\\\', '\\(', '\\)'], $text);
    }
}
