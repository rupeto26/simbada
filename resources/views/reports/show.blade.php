@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $report['title'] }}</h2>
            <p class="muted" style="margin: 6px 0 0;">{{ $report['description'] }}</p>
        </div>
        <div class="actions">
            <a class="button secondary" href="{{ route('reports.index', $report['query']) }}">Kembali</a>
            <a class="button" href="{{ route($report['excelRoute'], $report['query']) }}"><x-button-icon icon="download" />Download Excel</a>
            <a class="button secondary" href="{{ route($report['pdfRoute'], $report['query']) }}"><x-button-icon icon="download" />Download PDF</a>
        </div>
    </div>

    @include('reports.partials.simple-table', [
        'headers' => $headers,
        'rows' => $rows,
    ])
@endsection
