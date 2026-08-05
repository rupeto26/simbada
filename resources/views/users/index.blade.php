@extends('layouts.app')

@section('content')
    <div class="page-head">
        <h2>Manajemen User</h2>
        <div class="actions">
            <a class="button" href="{{ route('users.create') }}">Tambah User</a>
        </div>
    </div>
    <div class="table-wrap">
        <table class="action-table">
            <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Aktif</th><th>Dibuat</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge role">{{ $roles[$user->role] ?? $user->role }}</span></td>
                        <td><span class="badge {{ $user->status }}">{{ ucfirst($user->status) }}</span></td>
                        <td><span class="badge {{ $user->is_active ? 'ok' : 'rejected' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>{{ $user->created_at->format('d M Y') }}</td>
                        <td class="actions">
                            @if ($user->status === 'pending')
                                <form action="{{ route('users.approve', $user) }}" method="post" class="logout-form">
                                    @csrf
                                    <button class="button" type="submit">Approve</button>
                                </form>
                                <form action="{{ route('users.reject', $user) }}" method="post" class="logout-form">
                                    @csrf
                                    <button class="button danger" type="submit">Reject</button>
                                </form>
                            @endif
                            <a class="button secondary" href="{{ route('users.edit', $user) }}">Edit</a>
                            @if ($user->is_active)
                                <form action="{{ route('users.destroy', $user) }}" method="post" class="logout-form" onsubmit="return confirm('Nonaktifkan user ini? Histori transaksi tetap tersimpan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button danger" type="submit">Nonaktifkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><svg viewBox="0 0 24 24" fill="none"><path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M9.5 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><strong>Belum ada user</strong><p>User baru akan tampil setelah registrasi atau ditambahkan admin.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
@endsection
