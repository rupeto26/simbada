<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        return view('audit-logs.index', [
            'logs' => $this->filteredQuery($request)->latest()->paginate(20)->withQueryString(),
            'users' => User::orderBy('name')->get(),
            'actions' => AuditLog::whereNotNull('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    public function excel(): BinaryFileResponse
    {
        $response = $this->downloadXlsx('laporan-audit-log.xlsx', 'Audit Log', $this->logRows());
        AuditLog::record('audit.export', 'Audit Log diekspor ke Excel.', null, ['format' => 'xlsx']);

        return $response;
    }

    public function pdf(): BinaryFileResponse
    {
        $response = $this->downloadPdf('laporan-audit-log.pdf', 'Audit Log', $this->logRows());
        AuditLog::record('audit.export', 'Audit Log diekspor ke PDF.', null, ['format' => 'pdf']);

        return $response;
    }

    private function logRows(): array
    {
        $rows = [['Waktu', 'User', 'Email', 'Aksi', 'Deskripsi', 'Subjek', 'IP']];

        $this->filteredQuery(request())->latest()->chunk(100, function (Collection $logs) use (&$rows) {
            foreach ($logs as $log) {
                $rows[] = [
                    $log->created_at->format('Y-m-d H:i:s'),
                    $log->user?->name ?? 'System',
                    $log->user?->email ?? '-',
                    $log->action,
                    $log->description,
                    $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '-',
                    $log->ip_address ?? '-',
                ];
            }
        });

        return $rows;
    }

    private function filteredQuery(Request $request): Builder
    {
        return AuditLog::with('user')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('action', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('user_id'), fn ($query) => $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->input('action')))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->input('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->input('date_to')));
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
        $pageChunks = array_chunk($bodyRows, 18) ?: [[]];
        $objects = [
            '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj',
            '2 0 obj << /Type /Pages /Kids ['.collect(range(0, count($pageChunks) - 1))->map(fn ($index) => (3 + ($index * 2)).' 0 R')->implode(' ').'] /Count '.count($pageChunks).' >> endobj',
        ];

        foreach ($pageChunks as $index => $chunk) {
            $pageObject = 3 + ($index * 2);
            $contentObject = $pageObject + 1;
            $content = $this->pdfTablePage($title, $header, $chunk, $index + 1, count($pageChunks));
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

    private function pdfTablePage(string $title, array $header, array $rows, int $page, int $totalPages): string
    {
        $left = 34;
        $top = 500;
        $tableWidth = 774;
        $columns = max(1, count($header));
        $columnWidth = $tableWidth / $columns;
        $rowHeight = 24;
        $content = "BT\n/F1 15 Tf\n{$left} 552 Td\n(".$this->pdfText($title).") Tj\nET\n";
        $content .= "BT\n/F1 8 Tf\n{$left} 532 Td\n(Tanggal cetak: ".now()->format('Y-m-d H:i')." - Halaman {$page}/{$totalPages}) Tj\nET\n";

        foreach ([$header, ...$rows] as $rowIndex => $row) {
            $y = $top - ($rowIndex * $rowHeight);
            $content .= sprintf("%.2F %.2F %.2F %.2F re S\n", $left, $y - $rowHeight + 3, $tableWidth, $rowHeight);
            for ($column = 0; $column <= $columns; $column++) {
                $x = $left + ($column * $columnWidth);
                $content .= sprintf("%.2F %.2F m %.2F %.2F l S\n", $x, $y + 3, $x, $y - $rowHeight + 3);
            }
            foreach (array_pad(array_values($row), $columns, '') as $column => $value) {
                $x = $left + ($column * $columnWidth) + 4;
                $fontSize = $rowIndex === 0 ? 7.5 : 6.8;
                $maxChars = max(8, (int) floor($columnWidth / 4.4));
                $text = $this->pdfText(mb_strimwidth((string) $value, 0, $maxChars, '...'));
                $content .= "BT\n/F1 {$fontSize} Tf\n{$x} ".($y - 13)." Td\n({$text}) Tj\nET\n";
            }
        }

        return $content;
    }

    private function pdfText(string $text): string
    {
        return str_replace(["\r", "\n", '\\', '(', ')'], ['', ' ', '\\\\', '\\(', '\\)'], $text);
    }
}
