<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ItemRequest;
use App\Models\StockMovement;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UnitController extends Controller
{
    public function index(Request $request)
    {
        return view('units.index', [
            'units' => Unit::withCount(['stockItems', 'purchaseItems'])
                ->when($request->input('visibility', 'active') !== 'all', fn ($query) => $query->where('is_active', $request->input('visibility', 'active') !== 'inactive'))
                ->when($request->filled('search'), fn ($query) => $query->where(fn ($subQuery) => $subQuery
                    ->where('name', 'like', "%{$request->search}%")
                    ->orWhere('symbol', 'like', "%{$request->search}%")))
                ->orderByDesc('is_active')->orderBy('name')->paginate(15)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('units.create');
    }

    public function reference(): StreamedResponse
    {
        AuditLog::record('unit.reference_download', 'Referensi satuan aktif diunduh.');

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['unit', 'name', 'description']);

            Unit::where('is_active', true)->orderBy('name')->each(function (Unit $unit) use ($handle) {
                fputcsv($handle, [$unit->symbol, $unit->name, $unit->description]);
            });

            fclose($handle);
        }, 'referensi-satuan-aktif.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request)
    {
        $unit = Unit::create($this->validatedData($request));
        AuditLog::record('unit.create', 'Satuan ditambahkan: '.$unit->name, $unit);

        return redirect()->route('units.index')->with('success', 'Satuan berhasil ditambahkan.');
    }

    public function edit(Unit $unit)
    {
        return view('units.edit', compact('unit'));
    }

    public function update(Request $request, Unit $unit)
    {
        $data = $this->validatedData($request, $unit);
        $previousSymbol = $unit->symbol;
        if (! $data['is_active'] && ($unit->stockItems()->exists() || $unit->purchaseItems()->exists())) {
            throw ValidationException::withMessages(['is_active' => 'Satuan yang masih digunakan barang tidak dapat dinonaktifkan.']);
        }
        $unit->update($data);
        $unit->stockItems()->update(['unit' => $unit->symbol]);
        $unit->purchaseItems()->update(['purchase_unit' => $unit->symbol]);
        if ($previousSymbol !== $unit->symbol) {
            ItemRequest::where('unit', $previousSymbol)->update(['unit' => $unit->symbol]);
            StockMovement::where('input_unit', $previousSymbol)->update(['input_unit' => $unit->symbol]);
        }
        AuditLog::record('unit.update', 'Satuan diperbarui: '.$unit->name, $unit);

        return redirect()->route('units.index')->with('success', 'Satuan berhasil diperbarui.');
    }

    public function destroy(Unit $unit)
    {
        if ($unit->stockItems()->exists() || $unit->purchaseItems()->exists()) {
            return back()->withErrors(['unit' => 'Satuan masih digunakan pada master barang.']);
        }
        $unit->update(['is_active' => false]);
        AuditLog::record('unit.deactivate', 'Satuan dinonaktifkan: '.$unit->name, $unit);

        return back()->with('success', 'Satuan berhasil dinonaktifkan.');
    }

    private function validatedData(Request $request, ?Unit $unit = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'symbol' => ['required', 'string', 'max:20', 'regex:/^[\pL\pN.\/-]+$/u', Rule::unique('units')->ignore($unit)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);
        $data['symbol'] = mb_strtolower($data['symbol']);

        return $data;
    }
}
