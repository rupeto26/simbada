@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Laporan</h2>
            <p class="muted" style="margin: 6px 0 0;">Laporan tematik gudang dalam format Excel atau PDF.</p>
        </div>
    </div>

    <form class="filter-form" method="get" action="{{ route('reports.index') }}">
        <div class="row">
            <div>
                <label for="analysis">Urutkan Top Barang Berdasarkan</label>
                <select id="analysis" name="analysis">
                    <option value="quantity" @selected($selectedAnalysis === 'quantity')>Jumlah Barang</option>
                    <option value="frequency" @selected($selectedAnalysis === 'frequency')>Frekuensi</option>
                </select>
            </div>
            <div>
                <label for="date_from">Tren Mulai</label>
                <input id="date_from" name="date_from" type="date" value="{{ $trendFilters['date_from'] }}">
            </div>
            <div>
                <label for="date_to">Tren Sampai</label>
                <input id="date_to" name="date_to" type="date" value="{{ $trendFilters['date_to'] }}">
            </div>
            <div>
                <label for="trend_group">Kelompok Tren</label>
                <select id="trend_group" name="trend_group">
                    <option value="daily" @selected($trendFilters['group'] === 'daily')>Harian</option>
                    <option value="monthly" @selected($trendFilters['group'] === 'monthly')>Bulanan</option>
                    <option value="yearly" @selected($trendFilters['group'] === 'yearly')>Tahunan</option>
                </select>
            </div>
            <div>
                <label for="trend_category_id">Kategori Tren</label>
                <select id="trend_category_id" name="trend_category_id">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) $trendFilters['category_id'] === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="trend_item_id">Barang Tren</label>
                <select id="trend_item_id" name="trend_item_id">
                    <option value="">Semua barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((int) $trendFilters['item_id'] === $item->id)>{{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="actions" style="margin-top: 14px;">
            <button class="button" type="submit">Terapkan Filter</button>
            <a class="button secondary" href="{{ route('reports.index') }}">Reset</a>
        </div>
    </form>

    <div class="report-list">
        @foreach ($reports as $report)
            @php
                $previewColumns = match ($report['key']) {
                    'top-users-out', 'top-users-in' => [1, 3, 4],
                    'top-items-out', 'top-items-in' => [2, 3, 4],
                    'low-stock' => [1, 2, 3, 5],
                    'stock' => [0, 1, 3, 4, 5],
                    'movements' => [0, 2, 4, 5, 6, 10],
                    'trend' => [0, 1, 2, 3, 4, 5],
                    'stock-opnames' => [0, 2, 3, 5, 6, 9],
                    'item-requests' => [0, 1, 2, 4, 7, 8],
                    default => array_keys($report['headers']),
                };
            @endphp
            <section class="card report-card">
                <div class="card-head">
                    <h3>{{ $report['title'] }} <span class="help-dot" tabindex="0" role="button" aria-label="Keterangan laporan: {{ $report['description'] }}" data-tooltip="{{ $report['description'] }}">?</span></h3>
                    <div class="actions">
                        <x-icon-action :href="route('reports.show', array_merge(['report' => $report['key']], $report['query']))" label="Detail laporan" icon="detail" />
                        <a class="button compact" href="{{ route($report['excelRoute'], $report['query']) }}">Excel</a>
                        <a class="button secondary compact" href="{{ route($report['pdfRoute'], $report['query']) }}">PDF</a>
                    </div>
                </div>
                @include('reports.partials.simple-table', [
                    'compact' => true,
                    'headers' => array_values(array_intersect_key($report['headers'], array_flip($previewColumns))),
                    'rows' => array_map(
                        fn ($row) => array_values(array_intersect_key($row, array_flip($previewColumns))),
                        array_slice($report['rows'], 0, 5)
                    ),
                ])
            </section>
        @endforeach
    </div>
@endsection
