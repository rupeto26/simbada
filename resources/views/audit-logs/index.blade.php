@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Audit Log</h2>
            <p class="muted" style="margin: 6px 0 0;">Jejak aktivitas penting di aplikasi.</p>
        </div>
        <div class="actions">
            <a class="button secondary" href="{{ route('audit-logs.excel') }}">Download Excel</a>
            <a class="button secondary" href="{{ route('audit-logs.pdf') }}">Download PDF</a>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Deskripsi</th><th>IP</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d M Y H:i') }}</td>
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
