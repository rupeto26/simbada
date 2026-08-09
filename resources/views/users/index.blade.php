@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div><h2>Manajemen Pengguna</h2><p class="muted page-subtitle">Kelola akun, peran, status persetujuan, dan akses aplikasi.</p></div>
        <div class="actions">
            <a class="button" href="{{ route('users.create') }}">Tambah Pengguna</a>
        </div>
    </div>
    <form method="get" class="filter-form">
        <details class="filter-panel" open>
            <summary>Filter Pengguna</summary>
            <div class="filter-panel-body">
                <div class="row">
                    <div>
                        <label for="search">Cari Pengguna</label>
                        <input id="search" name="search" value="{{ request('search') }}" placeholder="Nama atau email">
                    </div>
                    <div>
                        <label for="role">Role</label>
                        <select id="role" name="role">
                            <option value="">Semua role</option>
                            @foreach ($roles as $roleValue => $roleLabel)
                                <option value="{{ $roleValue }}" @selected(request('role') === $roleValue)>{{ $roleLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="status">Status Persetujuan</label>
                        <select id="status" name="status">
                            <option value="">Semua status</option>
                            <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
                            <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
                            <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                        </select>
                    </div>
                </div>
                <div class="filter-visibility">
                    <label for="visibility">Status Data</label>
                    <select id="visibility" name="visibility">
                        <option value="active" @selected(request('visibility', 'active') === 'active')>Aktif</option>
                        <option value="inactive" @selected(request('visibility') === 'inactive')>Nonaktif</option>
                        <option value="all" @selected(request('visibility') === 'all')>Semua</option>
                    </select>
                </div>
                <div class="actions" style="margin-top: 14px;">
                    <button class="button" type="submit">Terapkan Filter</button>
                    <a class="button secondary" href="{{ route('users.index') }}">Reset</a>
                </div>
            </div>
        </details>
    </form>
    <div class="table-wrap">
        <table class="action-table">
            <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Aktif</th><th>Dibuat</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge role">{{ $roles[$user->role] ?? $user->role }}</span></td>
                        <td><span class="badge {{ $user->status }}"><x-status-text :status="$user->status" /></span></td>
                        <td><span class="badge {{ $user->is_active ? 'ok' : 'rejected' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>{{ $user->created_at->timezone('Asia/Jakarta')->format('d M Y') }}</td>
                        <td class="actions">
                            @if ($user->status === 'pending')
                                <form action="{{ route('users.approve', $user) }}" method="post" class="logout-form" data-confirm="Setujui akun pengguna ini?">
                                    @csrf
                                    <x-icon-action label="Setujui pengguna" icon="approve" variant="incoming" type="submit" />
                                </form>
                                <form action="{{ route('users.reject', $user) }}" method="post" class="logout-form" data-confirm="Tolak akun pengguna ini? Pengguna tidak dapat masuk ke aplikasi." data-confirm-danger>
                                    @csrf
                                    <x-icon-action label="Tolak pengguna" icon="reject" variant="danger" type="submit" />
                                </form>
                            @endif
                            <x-icon-action :href="route('users.edit', $user)" label="Edit pengguna" icon="edit" variant="edit" />
                            @if ($user->is_active)
                                <form action="{{ route('users.destroy', $user) }}" method="post" class="logout-form" data-confirm="Nonaktifkan pengguna ini? Histori transaksi tetap tersimpan." data-confirm-danger>
                                    @csrf
                                    @method('DELETE')
                                    <x-icon-action label="Nonaktifkan pengguna" icon="disable" variant="danger" type="submit" />
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><svg viewBox="0 0 24 24" fill="none"><path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M9.5 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><strong>Belum ada pengguna</strong><p>Pengguna baru akan tampil setelah registrasi atau ditambahkan admin.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
@endsection
