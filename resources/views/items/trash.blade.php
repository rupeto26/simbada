@extends('layouts.app')

@section('content')
    <div class="page-head">
        <h2>Trash Barang</h2>
        <a class="button secondary" href="{{ route('items.index') }}">Kembali</a>
    </div>
    <div class="table-wrap">
        <table class="action-table">
            <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Lokasi</th><th>Dihapus</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>{{ $item->code }}</td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->category?->name ?? '-' }}</td>
                        <td>{{ $item->location?->name ?? '-' }}</td>
                        <td>{{ $item->deleted_at->format('d M Y H:i') }}</td>
                        <td class="actions">
                            <form action="{{ route('items.restore', $item->id) }}" method="post" class="logout-form">
                                @csrf
                                <x-icon-action label="Pulihkan barang" icon="restore" variant="incoming" type="submit" />
                            </form>
                            <form action="{{ route('items.force-delete', $item->id) }}" method="post" class="logout-form" data-confirm="Hapus permanen barang ini?" data-confirm-danger>
                                @csrf
                                @method('DELETE')
                                <x-icon-action label="Hapus barang permanen" icon="delete" variant="danger" type="submit" />
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-state"><strong>Trash kosong</strong><p>Tidak ada barang yang terhapus.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
@endsection
