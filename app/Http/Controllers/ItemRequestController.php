<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ItemRequest;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ItemRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('item-requests.index', [
            'requests' => ItemRequest::with(['user', 'reviewer'])
                ->when($user->isPengguna(), fn ($query) => $query->where('user_id', $user->id))
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = $request->string('search');
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery->where('requested_name', 'like', "%{$search}%")
                            ->orWhere('specification', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(12)
                ->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('item-requests.create', [
            'units' => Unit::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'requested_name' => ['required', 'string', 'max:150'],
            'specification' => ['nullable', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit' => [
                'required',
                'string',
                'max:30',
                Rule::exists('units', 'symbol')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'needed_date' => ['nullable', 'date'],
            'purpose' => ['nullable', 'string', 'max:1000'],
        ], [
            'unit.exists' => 'Pilih satuan aktif yang tersedia pada Master Satuan.',
        ]);

        $itemRequest = ItemRequest::create($data + [
            'user_id' => $request->user()->id,
            'status' => 'pending',
        ]);

        AuditLog::record('item-request.create', 'Pengajuan barang dibuat: '.$itemRequest->requested_name, $itemRequest);

        return redirect()->route('item-requests.show', $itemRequest)->with('success', 'Pengajuan barang berhasil dikirim.');
    }

    public function show(ItemRequest $itemRequest)
    {
        $this->authorizeView($itemRequest);

        return view('item-requests.show', [
            'itemRequest' => $itemRequest->load(['user', 'reviewer']),
        ]);
    }

    public function review(Request $request, ItemRequest $itemRequest)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isPengelola(), 403);

        $allowedTransitions = [
            'pending' => ['pending', 'approved', 'rejected'],
            'approved' => ['approved', 'fulfilled'],
            'rejected' => ['rejected'],
            'fulfilled' => ['fulfilled'],
        ];

        $data = $request->validate([
            'status' => ['required', Rule::in($allowedTransitions[$itemRequest->status] ?? [])],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'status.in' => 'Status pengajuan tidak dapat diubah ke pilihan tersebut.',
        ]);

        $notesOnly = $data['status'] === $itemRequest->status;

        $itemRequest->update($data + [
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        AuditLog::record($notesOnly ? 'item-request.note' : 'item-request.review', $notesOnly
            ? 'Catatan pengajuan barang diperbarui: '.$itemRequest->requested_name
            : 'Status pengajuan barang diperbarui: '.$itemRequest->requested_name, $itemRequest, [
            'status' => $data['status'],
        ]);

        return back()->with('success', $notesOnly
            ? 'Catatan tindak lanjut berhasil disimpan.'
            : 'Status pengajuan barang berhasil diperbarui.');
    }

    private function authorizeView(ItemRequest $itemRequest): void
    {
        $user = request()->user();

        abort_unless($user->isAdmin() || $user->isPengelola() || $itemRequest->user_id === $user->id, 403);
    }
}
