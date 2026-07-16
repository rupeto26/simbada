<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index', ['reports' => $this->reportDefinitions()]);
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
        return $this->downloadXlsx('laporan-top-barang-keluar.xlsx', 'Top Barang Keluar', $this->topItemRows('out'));
    }

    public function topItemsOutPdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-top-barang-keluar.pdf', 'Top Barang Keluar', $this->topItemRows('out'));
    }

    public function topItemsInExcel(): BinaryFileResponse
    {
        return $this->downloadXlsx('laporan-top-barang-masuk.xlsx', 'Top Barang Masuk', $this->topItemRows('in'));
    }

    public function topItemsInPdf(): BinaryFileResponse
    {
        return $this->downloadPdf('laporan-top-barang-masuk.pdf', 'Top Barang Masuk', $this->topItemRows('in'));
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
        $rows = [['Kode', 'Nama', 'Kategori', 'Lokasi', 'Stok', 'Satuan Stok', 'Satuan Beli', 'Isi per Satuan Beli', 'Minimum', 'Approval Keluar', 'Prioritas', 'Status']];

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
        $rows = [['Tanggal', 'Kode', 'Barang', 'Lokasi', 'Tipe', 'Status', 'Jumlah Input', 'Jumlah Stok', 'Stok Sebelum', 'Stok Sesudah', 'User', 'Approver', 'Referensi', 'Catatan']];

        StockMovement::with(['item', 'location', 'user', 'approver'])->latest('movement_date')->chunk(100, function (Collection $movements) use (&$rows) {
            foreach ($movements as $movement) {
                $rows[] = [
                    $movement->movement_date->format('Y-m-d'),
                    $movement->item?->code,
                    $movement->item?->name,
                    $movement->location?->name ?? $movement->item?->location?->name,
                    $movement->type === 'in' ? 'Masuk' : 'Keluar',
                    $movement->status,
                    ($movement->input_quantity ?? $movement->quantity).' '.($movement->input_unit ?? $movement->item?->unit),
                    $movement->quantity.' '.$movement->item?->unit,
                    $movement->stock_before,
                    $movement->stock_after,
                    $movement->user?->name,
                    $movement->approver?->name,
                    $movement->reference,
                    $movement->notes,
                ];
            }
        });

        return $rows;
    }

    private function topItemRows(string $type): array
    {
        $rows = [['Peringkat', 'Kode', 'Barang', 'Total '.$this->typeLabel($type), 'Satuan']];
        $rank = 1;

        StockMovement::select('item_id', DB::raw('SUM(quantity) as total_quantity'))
            ->with('item')
            ->where('type', $type)
            ->where('status', 'approved')
            ->groupBy('item_id')
            ->orderByDesc('total_quantity')
            ->get()
            ->each(function ($row) use (&$rows, &$rank) {
                $rows[] = [$rank++, $row->item?->code ?? '-', $row->item?->name ?? '-', $row->total_quantity, $row->item?->unit ?? ''];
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
            ->where('status', 'approved')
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

    private function reportDefinitions(): array
    {
        $reports = [];

        if (request()->user()->isAdmin()) {
            $reports[] = $this->reportDefinition(
                'top-users-out',
                'Top User Barang Keluar',
                'Mengurutkan seluruh user berdasarkan total quantity barang keluar approved. Cocok untuk melihat penggunaan barang per user.',
                ['#', 'User', 'Email', 'Role', 'Total'],
                array_slice($this->topUserRows('out'), 1),
                'reports.top-users-out.excel',
                'reports.top-users-out.pdf',
            );
            $reports[] = $this->reportDefinition(
                'top-items-out',
                'Top Barang Keluar',
                'Mengurutkan seluruh barang berdasarkan total quantity keluar approved. Cocok untuk mengetahui item yang paling sering digunakan.',
                ['#', 'Kode', 'Barang', 'Total', 'Satuan'],
                array_slice($this->topItemRows('out'), 1),
                'reports.top-items-out.excel',
                'reports.top-items-out.pdf',
            );
        }

        $reports[] = $this->reportDefinition(
            'top-users-in',
            'Top User Barang Masuk',
            'Mengurutkan user berdasarkan total quantity barang masuk approved. Cocok untuk memantau kontribusi input stok.',
            ['#', 'User', 'Email', 'Role', 'Total'],
            array_slice($this->topUserRows('in'), 1),
            'reports.top-users-in.excel',
            'reports.top-users-in.pdf',
        );
        $reports[] = $this->reportDefinition(
            'top-items-in',
            'Top Barang Masuk',
            'Mengurutkan barang berdasarkan total quantity masuk approved. Cocok untuk melihat item yang paling sering ditambahkan stoknya.',
            ['#', 'Kode', 'Barang', 'Total', 'Satuan'],
            array_slice($this->topItemRows('in'), 1),
            'reports.top-items-in.excel',
            'reports.top-items-in.pdf',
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
            ['Kode', 'Nama', 'Kategori', 'Lokasi', 'Stok', 'Satuan Stok', 'Satuan Beli', 'Isi/Beli', 'Minimum', 'Approval', 'Prioritas', 'Status'],
            array_slice($this->stockRows(), 1),
            'reports.stock.excel',
            'reports.stock.pdf',
        );
        $reports[] = $this->reportDefinition(
            'movements',
            'Transaksi Barang',
            'Riwayat barang masuk dan keluar lengkap, diurutkan dari waktu transaksi paling baru.',
            ['Tanggal', 'Kode', 'Barang', 'Lokasi', 'Tipe', 'Status', 'Jumlah Input', 'Jumlah Stok', 'Stok Sebelum', 'Stok Sesudah', 'User', 'Approver', 'Referensi', 'Catatan'],
            array_slice($this->movementRows(), 1),
            'reports.movements.excel',
            'reports.movements.pdf',
        );

        return $reports;
    }

    private function reportDefinition(string $key, string $title, string $description, array $headers, array $rows, string $excelRoute, string $pdfRoute): array
    {
        return compact('key', 'title', 'description', 'headers', 'rows', 'excelRoute', 'pdfRoute');
    }

    private function downloadXlsx(string $filename, string $sheetName, array $rows): BinaryFileResponse
    {
        $path = storage_path('app/'.$filename);
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $this->xlsxContentTypes());
        $zip->addFromString('_rels/.rels', $this->xlsxRels());
        $zip->addFromString('xl/workbook.xml', $this->xlsxWorkbook($sheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->xlsxWorkbookRels());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->xlsxSheet($rows));
        $zip->close();

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function downloadPdf(string $filename, string $title, array $rows): BinaryFileResponse
    {
        $path = storage_path('app/'.$filename);
        file_put_contents($path, $this->simplePdf($title, $rows));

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
