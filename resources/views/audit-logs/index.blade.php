@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Audit Log</h2>
            <p class="muted page-subtitle">Jejak aktivitas penting di aplikasi.</p>
        </div>
        <div class="actions">
            <a class="button secondary" href="{{ route('audit-logs.excel', request()->query()) }}"><x-button-icon icon="download" />Download Excel</a>
            <a class="button secondary" href="{{ route('audit-logs.pdf', request()->query()) }}"><x-button-icon icon="download" />Download PDF</a>
        </div>
    </div>
    <form method="get" class="filter-form">
        <details class="filter-panel" open>
            <summary>Filter Audit Log</summary>
            <div class="filter-panel-body">
                <div class="row">
                    <div>
                        <label for="search">Pencarian</label>
                        <input id="search" name="search" value="{{ request('search') }}" placeholder="Aksi, deskripsi, pengguna, email, atau IP">
                    </div>
                    <div>
                        <label for="user_id">Pengguna</label>
                        <select id="user_id" name="user_id">
                            <option value="">Semua pengguna</option>
                            @foreach ($users as $filterUser)
                                <option value="{{ $filterUser->id }}" @selected(request('user_id') == $filterUser->id)>{{ $filterUser->name }} - {{ $filterUser->email }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="action">Jenis Aksi</label>
                        <select id="action" name="action">
                            <option value="">Semua aksi</option>
                            @foreach ($actions as $action)
                                <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                            @endforeach
                        </select>
                    </div>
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
                    <a class="button secondary" href="{{ route('audit-logs.index') }}">Reset</a>
                </div>
            </div>
        </details>
    </form>
    <div class="table-wrap">
        <table class="readable-table audit-table">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Deskripsi</th><th>IP</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                        <td>{{ $log->user?->name ?? 'System' }}</td>
                        <td><span class="badge role">{{ $log->action }}</span></td>
                        <td>{{ $log->description }}</td>
                        <td>{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><svg viewBox="0 0 24 24" fill="none"><path d="M5 4h14v16H5V4Zm4 5h6m-6 4h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><strong>Belum ada audit log</strong><p>Aktivitas penting akan tercatat otomatis.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endsection
