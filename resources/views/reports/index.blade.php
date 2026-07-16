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
            <section class="card report-card">
                <div class="card-head">
                    <h3>{{ $report['title'] }} <span class="help-dot" tabindex="0" data-tooltip="{{ $report['description'] }}">?</span></h3>
                    <div class="actions">
                        <a class="button secondary compact" href="{{ route('reports.show', $report['key']) }}">Detail</a>
                        <a class="button compact" href="{{ route($report['excelRoute']) }}">Excel</a>
                        <a class="button secondary compact" href="{{ route($report['pdfRoute']) }}">PDF</a>
                    </div>
                </div>
                @include('reports.partials.simple-table', [
                    'headers' => $report['headers'],
                    'rows' => array_slice($report['rows'], 0, 5),
                ])
            </section>
        @endforeach
    </div>
@endsection
