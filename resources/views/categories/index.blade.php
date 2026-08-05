@extends('layouts.app')

@section('content')
    <div class="page-head">
        <h2>Kategori Barang</h2>
        <a class="button" href="{{ route('categories.create') }}">Tambah Kategori</a>
    </div>
    <div class="table-wrap">
        <table class="action-table">
            <thead><tr><th>Kode</th><th>Nama</th><th>Induk</th><th>Deskripsi</th><th>Jumlah Barang</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $category->code ?? '-' }}</td>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->parent?->display_name ?? '-' }}</td>
                        <td>{{ $category->description ?? '-' }}</td>
                        <td>{{ $category->items_count }}</td>
                        <td><span class="badge {{ $category->is_active ? 'ok' : 'rejected' }}">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="actions">
                            <a class="button secondary" href="{{ route('categories.edit', $category) }}">Edit</a>
                            @if ($category->is_active)
                                <form action="{{ route('categories.destroy', $category) }}" method="post" class="logout-form" onsubmit="return confirm('Nonaktifkan kategori ini? Barang lama tetap menyimpan kategori tersebut.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button danger" type="submit">Nonaktifkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $categories->links() }}
@endsection
