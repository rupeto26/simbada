@extends('layouts.app')

@section('content')
    <div class="page-head no-print">
        <h2>Label Barang</h2>
        <button class="button" type="button" onclick="window.print()"><x-button-icon icon="print" />Cetak Label</button>
    </div>
    <div class="card" style="max-width: 420px; margin: 30px auto; text-align: center;">
        <div style="display: flex; justify-content: center; margin-bottom: 18px;">
            <div aria-label="QR Code barang">
                {!! $qrSvg !!}
            </div>
        </div>
        <h2 style="margin-bottom: 6px;">{{ $item->name }}</h2>
        <p class="muted">{{ $item->code }}</p>
        <p>{{ $item->category?->name ?? '-' }} / {{ $item->location?->name ?? '-' }}</p>
        <p style="word-break: break-all;">{{ $detailUrl }}</p>
    </div>
@endsection
