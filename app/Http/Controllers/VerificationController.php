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
        return view('verification.movement', [
            'movement' => StockMovement::with(['item.category', 'item.location', 'user', 'approver', 'verifier'])
                ->where('verification_token', $token)
                ->firstOrFail(),
        ]);
    }

    public function verifyMovement(StockMovement $movement)
    {
        abort_unless(request()->user()->canVerifyStockActivity(), 403);

        $this->markMovementVerified($movement);

        return back()->with('success', 'Transaksi berhasil diverifikasi.');
    }

    public function opname(string $token)
    {
        return view('verification.opname', [
            'opname' => StockOpname::with(['item.category', 'item.location', 'user', 'verifier'])
                ->where('verification_token', $token)
                ->firstOrFail(),
        ]);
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

        abort(422, 'QR tidak valid untuk verifikasi SIMBADA-SEKOPER.');
    }

    private function markMovementVerified(StockMovement $movement): void
    {
        if ($movement->isVerified()) {
            return;
        }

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

        $opname->update([
            'verified_by' => request()->user()->id,
            'verified_at' => now(),
        ]);

        AuditLog::record('stock_opname.verify', 'Stock opname diverifikasi dari QR bukti.', $opname);
    }
}
