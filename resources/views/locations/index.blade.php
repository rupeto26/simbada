@extends('layouts.app')

@section('content')
    <div class="page-head">
        <h2>Lokasi Gudang</h2>
        <a class="button" href="{{ route('locations.create') }}">Tambah Lokasi</a>
    </div>
    <div class="table-wrap">
        <table class="action-table">
            <thead><tr><th>Nama</th><th>Deskripsi</th><th>Jumlah Barang</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($locations as $location)
                    <tr>
                        <td>{{ $location->name }}</td>
                        <td>{{ $location->description ?? '-' }}</td>
                        <td>{{ $location->items_count }}</td>
                        <td><span class="badge {{ $location->is_active ? 'ok' : 'rejected' }}">{{ $location->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="actions">
                            <a class="button secondary" href="{{ route('locations.edit', $location) }}">Edit</a>
                            @if ($location->is_active)
                                <form action="{{ route('locations.destroy', $location) }}" method="post" class="logout-form" onsubmit="return confirm('Nonaktifkan lokasi ini? Barang lama tetap menyimpan lokasi tersebut.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button danger" type="submit">Nonaktifkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada lokasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $locations->links() }}
@endsection
