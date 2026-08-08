@extends('layouts.app')
@section('content')
<div class="page-head"><div><h2>Master Satuan</h2><p class="muted">Standarkan satuan stok dan pembelian. Nilai konversi tetap diatur per barang.</p></div><a class="button" href="{{ route('units.create') }}">Tambah Satuan</a></div>
<form method="get" class="filter-form"><div class="row"><div><label for="search">Cari Satuan</label><input id="search" name="search" value="{{ request('search') }}" placeholder="Nama atau singkatan"></div></div><div class="actions" style="margin-top: 12px;"><button class="button">Cari</button><a class="button secondary" href="{{ route('units.index') }}">Reset</a></div></form>
<div class="table-wrap"><table class="action-table"><thead><tr><th>Nama</th><th>Singkatan</th><th>Digunakan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($units as $unit)<tr><td><strong>{{ $unit->name }}</strong><div class="muted">{{ $unit->description ?? '-' }}</div></td><td>{{ $unit->symbol }}</td><td>{{ $unit->stock_items_count }} stok · {{ $unit->purchase_items_count }} pembelian</td><td><span class="badge {{ $unit->is_active ? 'ok' : 'rejected' }}">{{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td class="actions"><x-icon-action :href="route('units.edit', $unit)" label="Edit satuan" icon="edit" variant="edit" />@if($unit->is_active)<form action="{{ route('units.destroy', $unit) }}" method="post" class="logout-form" onsubmit="return confirm('Nonaktifkan satuan ini?')">@csrf @method('DELETE')<x-icon-action label="Nonaktifkan satuan" icon="disable" variant="danger" type="submit" /></form>@endif</td></tr>
@empty<tr><td colspan="5" class="muted">Belum ada satuan.</td></tr>@endforelse
</tbody></table></div>{{ $units->links() }}
@endsection
