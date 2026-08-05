@extends('layouts.app')

@section('content')
    <div class="page-head">
        <h2>Keluar Masuk Barang</h2>
        <a class="button" href="{{ route('movements.create') }}">Catat Transaksi</a>
    </div>
    <form method="get" class="filter-form">
        <details class="filter-panel" open>
            <summary>Filter Transaksi</summary>
            <div class="filter-panel-body">
                <div class="row">
                    <div>
                        <label for="search">Cari Barang</label>
                        <input id="search" name="search" value="{{ request('search') }}" placeholder="Kode atau nama barang">
                    </div>
                    <div>
                        <label for="item_id">Barang</label>
                        <select id="item_id" name="item_id">
                            <option value="">Semua barang</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}" @selected((string) request('item_id') === (string) $item->id)>{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if (auth()->user()->isAdmin())
                        <div>
                            <label for="user_id">User</label>
                            <select id="user_id" name="user_id">
                                <option value="">Semua user</option>
                                @foreach ($users as $filterUser)
                                    <option value="{{ $filterUser->id }}" @selected((string) request('user_id') === (string) $filterUser->id)>{{ $filterUser->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label for="location_id">Lokasi/Unit Kerja</label>
                        <select id="location_id" name="location_id">
                            <option value="">Semua lokasi</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @selected((string) request('location_id') === (string) $location->id)>{{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="type">Tipe</label>
                        <select id="type" name="type">
                            <option value="">Semua tipe</option>
                            <option value="in" @selected(request('type') === 'in')>Masuk</option>
                            <option value="out" @selected(request('type') === 'out')>Keluar</option>
                        </select>
                    </div>
                    <div>
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">Semua status</option>
                            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                            <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                            <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                        </select>
                    </div>
                    @if (auth()->user()->canVerifyStockActivity())
                        <div>
                            <label for="verified">Verifikasi</label>
                            <select id="verified" name="verified">
                                <option value="">Semua</option>
                                <option value="no" @selected(request('verified') === 'no')>Belum diverifikasi</option>
                                <option value="yes" @selected(request('verified') === 'yes')>Terverifikasi</option>
                            </select>
                        </div>
                    @endif
                    <div>
                        <label for="date_from">Dari Tanggal</label>
                        <input id="date_from" name="date_from" type="date" value="{{ request('date_from') }}">
                    </div>
                    <div>
                        <label for="date_to">Sampai Tanggal</label>
                        <input id="date_to" name="date_to" type="date" value="{{ request('date_to') }}">
                    </div>
                </div>
                <div class="actions" style="margin-top: 14px;">
                    <button class="button" type="submit">Terapkan Filter</button>
                    <a class="button secondary" href="{{ route('movements.index') }}">Reset</a>
                </div>
            </div>
        </details>
    </form>
    <div class="table-wrap">
        <table class="action-table movement-table">
            <thead><tr><th>Tanggal</th><th>Barang</th><th>Lokasi</th><th>Tipe</th><th>Status</th><th>Verifikasi</th><th>Jumlah</th><th>User</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($movements as $movement)
                    <tr>
                        <td>{{ $movement->movement_date->format('d M Y') }}</td>
                        <td class="truncate-cell" title="{{ $movement->item->name }}">{{ $movement->item->name }}</td>
                        <td class="truncate-cell" title="{{ $movement->location?->name ?? $movement->item?->location?->name ?? '-' }}">{{ $movement->location?->name ?? $movement->item?->location?->name ?? '-' }}</td>
                        <td><span class="badge {{ $movement->type }}">{{ $movement->type === 'in' ? 'Masuk' : 'Keluar' }}</span></td>
                        <td><span class="badge {{ $movement->status }}">{{ ucfirst($movement->status) }}</span></td>
                        <td><span class="badge {{ $movement->isVerified() ? 'ok' : 'pending' }}">{{ $movement->isVerified() ? 'Terverifikasi' : 'Belum' }}</span></td>
                        <td>
                            {{ $movement->input_quantity ?? $movement->quantity }} {{ $movement->input_unit ?? $movement->item?->unit }}
                            @if (($movement->unit_conversion ?? 1) > 1)
                                <div class="muted">= {{ $movement->quantity }} {{ $movement->item?->unit }}</div>
                            @endif
                        </td>
                        <td class="truncate-cell" title="{{ $movement->user?->name ?? '-' }}">{{ $movement->user?->name ?? '-' }}</td>
                        <td class="actions">
                            <a class="button secondary" href="{{ route('movements.receipt', $movement) }}">Bukti</a>
                            @if (auth()->user()->isAdmin() && $movement->isPending())
                                <form action="{{ route('movements.approve', $movement) }}" method="post" class="logout-form">
                                    @csrf
                                    <button class="button" type="submit">Approve</button>
                                </form>
                                <form action="{{ route('movements.reject', $movement) }}" method="post" class="logout-form">
                                    @csrf
                                    <button class="button danger" type="submit">Reject</button>
                                </form>
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                    </tr>
            @empty
                <tr><td colspan="9"><div class="empty-state"><svg viewBox="0 0 24 24" fill="none"><path d="M7 7h13m0 0-4-4m4 4-4 4M17 17H4m0 0 4 4m-4-4 4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><strong>Belum ada transaksi</strong><p>Catat barang masuk atau keluar untuk melihat riwayat di sini.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $movements->links() }}
@endsection
