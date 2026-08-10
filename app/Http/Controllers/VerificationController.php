<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\StockMovement;
use App\Models\StockOpname;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VerificationController extends Controller
{
    public function scanner()
    {
        return view('verification.scanner');
    }

    public function scan(Request $request)
    {
        abort_unless($request->user()->canVerifyStockActivity(), 403);

        $data = $request->validate([
            'qr_payload' => ['required', 'string', 'max:1000'],
        ]);

        [$type, $token] = $this->parsePayload($data['qr_payload']);

        if ($type === 'movement') {
            $movement = StockMovement::where('verification_token', $token)->firstOrFail();
            $this->markMovementVerified($movement);

            return redirect()->route('verify.movement', $movement->verification_token)
                ->with('success', 'QR valid. Transaksi berhasil diverifikasi otomatis.');
        }

        $opname = StockOpname::where('verification_token', $token)->firstOrFail();
        $this->markOpnameVerified($opname);

        return redirect()->route('verify.opname', $opname->verification_token)
            ->with('success', 'QR valid. Stock opname berhasil diverifikasi otomatis.');
    }

    public function movement(string $token)
    {
        $movement = StockMovement::with(['item', 'correctionMovement', 'originalMovement'])
            ->where('verification_token', $token)
            ->firstOrFail();

        $generatedDocumentNumber = blank($movement->document_number);
        $movement->ensureDocumentNumber();

        if ($generatedDocumentNumber || blank($movement->document_hash)) {
            $movement->issueDocumentSignature();
            $movement->refresh();
        }

        $integrityValid = $movement->hasValidDocumentSignature();
        $validationState = match (true) {
            ! $integrityValid => ['label' => 'Data Berubah', 'class' => 'rejected', 'description' => 'Isi transaksi tidak lagi cocok dengan fingerprint saat dokumen diterbitkan.'],
            $movement->isCancelled() => ['label' => 'Pengajuan Dibatalkan', 'class' => 'rejected', 'description' => 'Pengajuan transaksi dibatalkan oleh pembuat sebelum stok berubah. Dokumen ini tidak berlaku sebagai bukti transaksi stok.'],
            $movement->status === 'rejected' => ['label' => 'Pengajuan Ditolak', 'class' => 'rejected', 'description' => 'Transaksi telah ditolak dan tidak dapat diverifikasi atau digunakan sebagai bukti yang berlaku.'],
            $movement->status === 'pending' => ['label' => 'Menunggu Persetujuan', 'class' => 'pending', 'description' => 'Dokumen tercatat, tetapi transaksi belum mendapatkan persetujuan.'],
            $movement->correctionMovement !== null => ['label' => 'Dokumen Telah Dikoreksi', 'class' => 'pending', 'description' => 'Transaksi asli tetap tercatat, tetapi perubahan stoknya telah dibalik melalui dokumen koreksi #'.$movement->correctionMovement->transactionNumber().'.'],
            $movement->isCorrection() => ['label' => 'Dokumen Koreksi Valid', 'class' => 'ok', 'description' => 'Dokumen ini membalik transaksi #'.$movement->originalMovement?->transactionNumber().' dan fingerprint cocok dengan data SIMBADA-SKP.'],
            default => ['label' => 'Dokumen Valid & Disetujui', 'class' => 'ok', 'description' => 'Transaksi telah disetujui dan fingerprint cocok dengan data yang diterbitkan SIMBADA-SKP.'],
        };

        return response()
            ->view('verification.movement', compact('movement', 'integrityValid', 'validationState'))
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function verifyMovement(StockMovement $movement)
    {
        abort_unless(request()->user()->canVerifyStockActivity(), 403);

        $this->markMovementVerified($movement);

        return back()->with('success', 'Transaksi berhasil diverifikasi.');
    }

    public function opname(string $token)
    {
        $opname = StockOpname::with(['item.category', 'item.location', 'location', 'user', 'verifier'])
            ->where('verification_token', $token)
            ->firstOrFail();

        $generatedDocumentNumber = blank($opname->document_number);
        $opname->ensureDocumentNumber();

        if ($generatedDocumentNumber || blank($opname->document_hash)) {
            $opname->issueDocumentSignature();
            $opname->refresh();
        }

        $integrityValid = $opname->hasValidDocumentSignature();
        $validationState = $integrityValid
            ? ['label' => 'Dokumen Valid', 'class' => 'ok', 'description' => 'Fingerprint cocok dengan data stok opname yang diterbitkan SIMBADA-SKP.']
            : ['label' => 'Data Berubah', 'class' => 'rejected', 'description' => 'Isi stok opname tidak lagi cocok dengan fingerprint saat dokumen diterbitkan.'];

        return response()
            ->view('verification.opname', compact('opname', 'integrityValid', 'validationState'))
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function verifyOpname(StockOpname $opname)
    {
        abort_unless(request()->user()->canVerifyStockActivity(), 403);

        $this->markOpnameVerified($opname);

        return back()->with('success', 'Stock opname berhasil diverifikasi.');
    }

    private function parsePayload(string $payload): array
    {
        $payload = trim($payload);
        $path = parse_url($payload, PHP_URL_PATH) ?: $payload;
        $segments = array_values(array_filter(explode('/', trim($path, '/'))));

        if (count($segments) >= 3 && $segments[0] === 'verify' && in_array($segments[1], ['movement', 'opname'], true)) {
            return [$segments[1], $segments[2]];
        }

        if (Str::startsWith($payload, ['movement:', 'opname:'])) {
            [$type, $token] = explode(':', $payload, 2);

            return [$type, $token];
        }

        abort(422, 'QR tidak valid untuk verifikasi SIMBADA-SKP.');
    }

    private function markMovementVerified(StockMovement $movement): void
    {
        if ($movement->isVerified()) {
            return;
        }

        $generatedDocumentNumber = blank($movement->document_number);
        $movement->ensureDocumentNumber();

        if ($generatedDocumentNumber || blank($movement->document_hash)) {
            $movement->issueDocumentSignature();
            $movement->refresh();
        }

        abort_unless($movement->status === 'approved', 422, 'Transaksi belum disetujui atau sudah ditolak.');
        abort_if($movement->correctionMovement()->exists(), 422, 'Transaksi asli sudah dikoreksi. Verifikasikan dokumen koreksinya.');
        abort_unless($movement->hasValidDocumentSignature(), 422, 'Fingerprint dokumen tidak cocok. Verifikasi dibatalkan.');

        $movement->update([
            'verified_by' => request()->user()->id,
            'verified_at' => now(),
        ]);

        AuditLog::record('movement.verify', 'Transaksi diverifikasi dari QR bukti.', $movement);
    }

    private function markOpnameVerified(StockOpname $opname): void
    {
        if ($opname->isVerified()) {
            return;
        }

        $generatedDocumentNumber = blank($opname->document_number);
        $opname->ensureDocumentNumber();

        if ($generatedDocumentNumber || blank($opname->document_hash)) {
            $opname->issueDocumentSignature();
            $opname->refresh();
        }

        abort_unless($opname->hasValidDocumentSignature(), 422, 'Fingerprint dokumen tidak cocok. Verifikasi dibatalkan.');

        $opname->update([
            'verified_by' => request()->user()->id,
            'verified_at' => now(),
        ]);

        AuditLog::record('stock_opname.verify', 'Stock opname diverifikasi dari QR bukti.', $opname);
    }
}
