@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Laporan</h2>
            <p class="muted page-subtitle">Laporan tematik gudang dalam format Excel atau PDF.</p>
        </div>
    </div>

    <div class="report-filter-grid">
        <form class="filter-form report-filter-card" method="get" action="{{ route('reports.index') }}">
            <div class="section-head">
                <div><h3>Urutan Top Barang</h3><p class="muted">Berlaku untuk laporan barang masuk dan keluar teratas.</p></div>
            </div>
            <input type="hidden" name="date_from" value="{{ $trendFilters['date_from'] }}">
            <input type="hidden" name="date_to" value="{{ $trendFilters['date_to'] }}">
            <input type="hidden" name="trend_group" value="{{ $trendFilters['group'] }}">
            @if ($trendFilters['category_id'])<input type="hidden" name="trend_category_id" value="{{ $trendFilters['category_id'] }}">@endif
            @if ($trendFilters['item_id'])<input type="hidden" name="trend_item_id" value="{{ $trendFilters['item_id'] }}">@endif
            <div>
                <label for="analysis">Urutkan Berdasarkan</label>
                <select id="analysis" name="analysis">
                    <option value="quantity" @selected($selectedAnalysis === 'quantity')>Jumlah Barang</option>
                    <option value="frequency" @selected($selectedAnalysis === 'frequency')>Frekuensi Transaksi</option>
                </select>
            </div>
            <div class="actions form-actions">
                <button class="button compact" type="submit">Terapkan Urutan</button>
            </div>
        </form>

        <form class="filter-form report-filter-card report-trend-filter" method="get" action="{{ route('reports.index') }}">
            <div class="section-head">
                <div><h3>Filter Laporan Tren</h3><p class="muted">Hanya berlaku untuk rekap tren transaksi per periode.</p></div>
            </div>
            <input type="hidden" name="analysis" value="{{ $selectedAnalysis }}">
            <div class="report-trend-fields">
                <div>
                    <label for="date_from">Tanggal Mulai</label>
                    <input id="date_from" name="date_from" type="date" value="{{ $trendFilters['date_from'] }}">
                </div>
                <div>
                    <label for="date_to">Tanggal Akhir</label>
                    <input id="date_to" name="date_to" type="date" value="{{ $trendFilters['date_to'] }}">
                </div>
                <div>
                    <label for="trend_group">Kelompok Periode</label>
                    <select id="trend_group" name="trend_group">
                        <option value="daily" @selected($trendFilters['group'] === 'daily')>Harian</option>
                        <option value="monthly" @selected($trendFilters['group'] === 'monthly')>Bulanan</option>
                        <option value="yearly" @selected($trendFilters['group'] === 'yearly')>Tahunan</option>
                    </select>
                </div>
                <div>
                    <label for="trend_category_id">Kategori Barang</label>
                    <select id="trend_category_id" name="trend_category_id">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) $trendFilters['category_id'] === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="trend_item_id">Barang</label>
                    <select id="trend_item_id" name="trend_item_id">
                        <option value="">Semua barang</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected((int) $trendFilters['item_id'] === $item->id)>{{ $item->name }} — {{ $item->unit }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="report-filter-note">
                <strong>Catatan jumlah</strong>
                <span>Pilih satu barang untuk membandingkan jumlah secara akurat. Jika semua barang dipilih, utamakan kolom frekuensi karena satuan setiap barang dapat berbeda.</span>
            </div>
            <div class="actions form-actions">
                <button class="button compact" type="submit">Terapkan Filter Tren</button>
                <a class="button secondary compact" href="{{ route('reports.index', ['analysis' => $selectedAnalysis]) }}">Reset Tren</a>
            </div>
        </form>
    </div>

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
                        <a class="button compact" href="{{ route($report['excelRoute'], $report['query']) }}"><x-button-icon icon="download" />Excel</a>
                        <a class="button secondary compact" href="{{ route($report['pdfRoute'], $report['query']) }}"><x-button-icon icon="download" />PDF</a>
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
