@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Laporan</h2>
            <p class="muted" style="margin: 6px 0 0;">Laporan tematik gudang dalam format Excel atau PDF.</p>
        </div>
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
                    default => array_keys($report['headers']),
                };
            @endphp
            <section class="card report-card">
                <div class="card-head">
                    <h3>{{ $report['title'] }} <span class="help-dot" tabindex="0" data-tooltip="{{ $report['description'] }}">?</span></h3>
                    <div class="actions">
                        <x-icon-action :href="route('reports.show', $report['key'])" label="Detail laporan" icon="detail" />
                        <a class="button compact" href="{{ route($report['excelRoute']) }}">Excel</a>
                        <a class="button secondary compact" href="{{ route($report['pdfRoute']) }}">PDF</a>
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
