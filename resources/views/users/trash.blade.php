@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div><h2>Pengguna Terhapus</h2><p class="muted page-subtitle">Pulihkan atau hapus permanen akun lama.</p></div>
        <a class="button secondary" href="{{ route('users.index') }}">Kembali</a>
    </div>
    <div class="table-wrap">
        <table class="action-table">
            <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Dihapus</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge role">{{ $user->role }}</span></td>
                        <td>{{ $user->deleted_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</td>
                        <td class="actions">
                            <form action="{{ route('users.restore', $user->id) }}" method="post" class="logout-form">
                                @csrf
                                <x-icon-action label="Pulihkan pengguna" icon="restore" variant="incoming" type="submit" />
                            </form>
                            <form action="{{ route('users.force-delete', $user->id) }}" method="post" class="logout-form" data-confirm="Hapus permanen pengguna ini?" data-confirm-danger>
                                @csrf
                                @method('DELETE')
                                <x-icon-action label="Hapus pengguna permanen" icon="delete" variant="danger" type="submit" />
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><strong>Tidak ada pengguna terhapus</strong><p>Akun yang dihapus akan tampil di sini.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
@endsection
