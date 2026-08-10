@extends('layouts.app')

@section('content')
    <div class="page-head">
        <div>
            <h2>Dashboard Gudang</h2>
            <p class="muted" style="margin: 6px 0 0;">
                @if ($user->isPengguna())
                    Ringkasan penggunaan barang dan aktivitas Anda.
                @elseif ($user->isVerifikator())
                    Ringkasan bukti transaksi yang perlu diverifikasi.
                @else
                    Ringkasan analitik untuk membaca pola penggunaan, kondisi stok, dan kebutuhan tindak lanjut.
                @endif
            </p>
        </div>
        <div class="actions">
            @if ($user->isAdmin() || $user->isVerifikator())
                <a class="button secondary" href="{{ route('verify.scan') }}"><x-button-icon icon="scan" />Scan Verifikasi</a>
            @endif
            @if ($user->canReceiveStock() || $user->canUseStock())
                <a class="button" href="{{ route('movements.create') }}">Catat Transaksi</a>
            @endif
        </div>
    </div>

    <div class="grid dashboard-metrics">
        @if ($user->isPengguna())
            <a class="card metric metric-link" href="{{ route('catalog.index') }}"><p class="muted">Barang Tersedia</p><h3>{{ $totalItems }}</h3><span>Lihat detail →</span></a>
            <a class="card metric metric-link" href="{{ route('movements.index', ['type' => 'out']) }}"><p class="muted">Penggunaan Saya</p><h3>{{ $myUsageCount }}</h3><span>Lihat detail →</span></a>
            <a class="card metric metric-link" href="{{ route('movements.index') }}"><p class="muted">Transaksi Terakhir</p><h3>{{ $recentMovements->count() }}</h3><span>Lihat detail →</span></a>
        @elseif ($user->isVerifikator())
            <a class="card metric metric-link" href="{{ route('movements.index', ['verified' => 'no']) }}"><p class="muted">Bukti Belum Verifikasi</p><h3>{{ $unverifiedMovementCount }}</h3><span>Lihat detail →</span></a>
            <a class="card metric metric-link" href="{{ route('movements.index') }}"><p class="muted">Transaksi Terakhir</p><h3>{{ $recentMovements->count() }}</h3><span>Lihat detail →</span></a>
            <a class="card metric metric-link" href="{{ route('verify.scan') }}"><p class="muted">Akses Utama</p><h3>QR</h3><span>Buka scanner →</span></a>
        @else
            <a class="card metric metric-link" href="{{ route($user->isAdmin() ? 'items.index' : 'stock.index') }}"><p class="muted">Jenis Barang Aktif</p><h3>{{ $totalItems }}</h3><span>Lihat detail →</span></a>
            <a class="card metric metric-link" href="{{ route('reports.show', 'stock') }}"><p class="muted">Total Stok</p><h3>{{ $totalStock }}</h3><span>Lihat detail →</span></a>
            <a class="card metric metric-link" href="{{ route($user->isAdmin() ? 'items.index' : 'stock.index', ['status' => 'low']) }}"><p class="muted">Barang Stok Rendah</p><h3>{{ $lowStockItems->count() }}</h3><span>Lihat detail →</span></a>
            <a class="card metric metric-link" href="{{ route($user->isAdmin() ? 'items.index' : 'stock.index', ['flag' => 'priority']) }}"><p class="muted">Barang Prioritas</p><h3>{{ $priorityItemCount }}</h3><span>Lihat detail →</span></a>
            @if ($user->isAdmin())
                <a class="card metric metric-link" href="{{ route('movements.index', ['status' => 'pending']) }}"><p class="muted">Transaksi Menunggu</p><h3>{{ $pendingMovementCount }}</h3><span>Lihat detail →</span></a>
            @endif
        @endif
    </div>

    @if (! $user->isPengguna() && ! $user->isVerifikator())
        <form class="filter-form dashboard-filter" method="get" action="{{ route('dashboard') }}">
            <div class="row">
                <div>
                    <label for="category_id">Kategori Barang</label>
                    <select id="category_id" name="category_id">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $selectedCategoryId === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="type">Tipe Transaksi <small class="muted">(grafik)</small></label>
                    <select id="type" name="type">
                        <option value="">Masuk dan keluar</option>
                        <option value="out" @selected($selectedType === 'out')>Barang keluar</option>
                        <option value="in" @selected($selectedType === 'in')>Barang masuk</option>
                    </select>
                </div>
                <div>
                    <label for="item_id">Barang</label>
                    <select id="item_id" name="item_id">
                        <option value="">Semua barang</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected((string) $selectedItemId === (string) $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="period">Periode Tren <small class="muted">(grafik)</small></label>
                    <select id="period" name="period">
                        <option value="weekly" @selected($selectedPeriod === 'weekly')>7 hari</option>
                        <option value="monthly" @selected($selectedPeriod === 'monthly')>30 hari</option>
                        <option value="yearly" @selected($selectedPeriod === 'yearly')>12 bulan</option>
                        <option value="all" @selected($selectedPeriod === 'all')>Per tahun</option>
                    </select>
                </div>
                <div>
                    <label for="analysis">Urutkan</label>
                    <select id="analysis" name="analysis">
                        <option value="quantity" @selected($selectedAnalysis === 'quantity')>Jumlah Barang</option>
                        <option value="frequency" @selected($selectedAnalysis === 'frequency')>Frekuensi</option>
                    </select>
                </div>
            </div>
            <div class="actions" style="margin-top: 14px;">
                <button class="button" type="submit">Terapkan Filter</button>
                <a class="button secondary" href="{{ route('dashboard') }}">Reset</a>
                <a class="button secondary" href="{{ route('reports.index') }}">Lihat Laporan Detail</a>
            </div>
        </form>

        <section class="card dashboard-chart-card">
            <div class="card-head">
                <div>
                    <h3>Tren Transaksi dari Waktu ke Waktu</h3>
                    <p class="muted">Gunakan filter untuk membaca pola berdasarkan kategori dan tipe transaksi.</p>
                </div>
                <div class="actions">
                    <x-icon-action :href="route('reports.show', array_merge(['report' => 'trend'], $trendReportQuery))" label="Lihat detail tren transaksi" icon="detail" />
                    @if (! $selectedType || $selectedType === 'in')
                        <span class="badge in">Masuk</span>
                    @endif
                    @if (! $selectedType || $selectedType === 'out')
                        <span class="badge out">Keluar</span>
                    @endif
                </div>
            </div>
            @php
                $trend = $trendSets[$selectedPeriod];
                $maxValue = max(1, $trend->max(fn ($row) => max($row['in'], $row['out'])));
            @endphp
            <div class="mini-bars {{ count($trend) > 12 ? 'wide-bars' : '' }}">
                @foreach ($trend as $row)
                    <div>
                        <div class="bar-pair">
                            @if (! $selectedType || $selectedType === 'in')
                                <div class="bar in" title="Masuk {{ $row['in'] }}" style="height: {{ max(8, ($row['in'] / $maxValue) * 130) }}px"></div>
                            @endif
                            @if (! $selectedType || $selectedType === 'out')
                                <div class="bar out" title="Keluar {{ $row['out'] }}" style="height: {{ max(8, ($row['out'] / $maxValue) * 130) }}px"></div>
                            @endif
                        </div>
                        <div class="bar-label">{{ $row['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="dashboard-analytics">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>{{ $selectedAnalysis === 'frequency' ? 'Barang Paling Sering Digunakan' : 'Barang Paling Banyak Digunakan' }}</h3>
                        <p class="muted">Diurutkan berdasarkan {{ $selectedAnalysis === 'frequency' ? 'frekuensi transaksi' : 'jumlah barang keluar' }}.</p>
                    </div>
                    <x-icon-action :href="route('reports.show', ['report' => 'top-items-out', 'analysis' => $selectedAnalysis])" label="Lihat detail barang keluar" icon="detail" />
                </div>
                <div class="dashboard-table-scroll">
                    <table class="compact-table">
                        <thead><tr><th>Barang</th><th><a class="sortable-heading {{ $selectedAnalysis === 'quantity' ? 'active' : '' }}" href="{{ route('dashboard', array_merge(request()->query(), ['analysis' => 'quantity'])) }}">Jumlah @if ($selectedAnalysis === 'quantity')<span aria-hidden="true">↓</span>@endif</a></th><th><a class="sortable-heading {{ $selectedAnalysis === 'frequency' ? 'active' : '' }}" href="{{ route('dashboard', array_merge(request()->query(), ['analysis' => 'frequency'])) }}">Frekuensi @if ($selectedAnalysis === 'frequency')<span aria-hidden="true">↓</span>@endif</a></th></tr></thead>
                        <tbody>
                            @forelse ($topUsedItems as $row)
                                <tr>
                                    <td><strong title="{{ $row->item?->name ?? '-' }}">{{ $row->item?->name ?? '-' }}</strong><span title="{{ $row->item?->category?->name ?? '-' }}">{{ $row->item?->category?->name ?? '-' }}</span></td>
                                    <td>{{ $row->total_quantity }}</td>
                                    <td>{{ $row->total_transactions }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="muted">Belum ada data barang keluar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>{{ $selectedAnalysis === 'frequency' ? 'Barang Paling Sering Masuk' : 'Barang Masuk Terbesar' }}</h3>
                        <p class="muted">Diurutkan berdasarkan {{ $selectedAnalysis === 'frequency' ? 'frekuensi transaksi' : 'jumlah barang masuk' }}.</p>
                    </div>
                    <x-icon-action :href="route('reports.show', ['report' => 'top-items-in', 'analysis' => $selectedAnalysis])" label="Lihat detail barang masuk" icon="detail" />
                </div>
                <div class="dashboard-table-scroll">
                <table class="compact-table">
                    <thead><tr><th>Barang</th><th><a class="sortable-heading {{ $selectedAnalysis === 'quantity' ? 'active' : '' }}" href="{{ route('dashboard', array_merge(request()->query(), ['analysis' => 'quantity'])) }}">Jumlah @if ($selectedAnalysis === 'quantity')<span aria-hidden="true">↓</span>@endif</a></th><th><a class="sortable-heading {{ $selectedAnalysis === 'frequency' ? 'active' : '' }}" href="{{ route('dashboard', array_merge(request()->query(), ['analysis' => 'frequency'])) }}">Frekuensi @if ($selectedAnalysis === 'frequency')<span aria-hidden="true">↓</span>@endif</a></th></tr></thead>
                    <tbody>
                        @forelse ($topIncomingItems as $row)
                            <tr>
                                <td><strong title="{{ $row->item?->name ?? '-' }}">{{ $row->item?->name ?? '-' }}</strong><span title="{{ $row->item?->category?->name ?? '-' }}">{{ $row->item?->category?->name ?? '-' }}</span></td>
                                <td>{{ $row->total_quantity }}</td>
                                <td>{{ $row->total_transactions }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">Belum ada data barang masuk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </section>

            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>Barang Dengan Stok Paling Sedikit</h3>
                        <p class="muted">Membantu menentukan prioritas restok.</p>
                    </div>
                    <div class="actions">
                        <x-icon-action :href="route('reports.show', 'low-stock')" label="Lihat detail stok rendah" icon="detail" />
                        <a class="button secondary compact" href="{{ route($user->isAdmin() ? 'items.index' : 'stock.index', ['status' => 'low']) }}">Tambah Stok</a>
                    </div>
                </div>
                <div class="dashboard-table-scroll">
                <table class="compact-table">
                    <thead><tr><th>Barang</th><th>Stok</th><th>Minimum</th></tr></thead>
                    <tbody>
                        @forelse ($lowestStockItems as $item)
                            <tr>
                                <td>
                                    <strong title="{{ $item->name }}">{{ $item->name }}</strong>
                                    <span title="{{ $item->category?->name ?? '-' }}">{{ $item->category?->name ?? '-' }}</span>
                                    @if ($item->is_priority)<span class="badge pending">Prioritas</span>@endif
                                </td>
                                <td><span class="badge {{ $item->is_low_stock ? 'low' : 'ok' }}">{{ $item->stock }} {{ $item->unit }}</span></td>
                                <td>{{ $item->minimum_stock }} {{ $item->unit }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">Belum ada data stok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </section>
        </div>
    @elseif ($user->isVerifikator())
        <div class="dashboard-split">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>Verifikasi Cepat</h3>
                        <p class="muted">Scan QR bukti transaksi atau opname untuk validasi pengambilan barang.</p>
                    </div>
                    <a class="button compact" href="{{ route('verify.scan') }}"><x-button-icon icon="scan" />Buka Scanner</a>
                </div>
            </section>
            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>Daftar Validasi</h3>
                        <p class="muted">Bukti transaksi yang masih perlu dicek.</p>
                    </div>
                    <a class="button secondary compact" href="{{ route('movements.index', ['verified' => 'no']) }}">Lihat Daftar</a>
                </div>
                <h3 style="margin-top: 12px;">{{ $unverifiedMovementCount }}</h3>
                <p class="muted">Bukti transaksi belum terverifikasi.</p>
            </section>
        </div>
    @endif

    <section class="card dashboard-recent-card">
        <div class="card-head">
            <div>
                <h3>{{ $user->isPengguna() ? 'Aktivitas Saya' : 'Transaksi Terbaru' }}</h3>
                <p class="muted">{{ $user->isPengguna() ? 'Riwayat transaksi yang terakhir Anda lakukan.' : 'Ringkasan transaksi masuk dan keluar paling baru.' }}</p>
            </div>
            @if ($user->isAdmin() || $user->isPengelola())
                <x-icon-action :href="route('reports.show', 'movements')" label="Lihat detail transaksi terbaru" icon="detail" />
            @else
                <x-icon-action :href="route('movements.index')" label="Lihat detail aktivitas" icon="detail" />
            @endif
        </div>
        <div class="dashboard-table-scroll">
            <table class="readable-table dashboard-history-table">
                <thead><tr><th>Tanggal</th><th>Barang</th><th>Tipe</th><th>Status</th><th>Jumlah</th><th>Stok Akhir</th><th>Pengguna</th></tr></thead>
                <tbody>
                    @forelse ($recentMovements as $movement)
                        <tr>
                            <td>{{ $movement->movement_date->format('d M Y') }}</td>
                            <td><strong title="{{ $movement->item?->name ?? '-' }}">{{ $movement->item?->name ?? '-' }}</strong></td>
                            <td><span class="badge {{ $movement->type }}">{{ $movement->type === 'in' ? 'Masuk' : 'Keluar' }}</span></td>
                            <td>
                                @if ($movement->isCorrection())
                                    <span class="badge corrected">Koreksi</span>
                                @elseif ($movement->correctionMovement)
                                    <span class="badge corrected">Dikoreksi</span>
                                @else
                                    <span class="badge {{ $movement->status }}"><x-status-text :status="$movement->status" /></span>
                                @endif
                            </td>
                            <td>{{ $movement->quantity }} {{ $movement->item?->unit }}</td>
                            <td>{{ $movement->stock_after }} {{ $movement->item?->unit }}</td>
                            <td><span class="dashboard-history-user" title="{{ $movement->user?->name ?? '-' }}">{{ $movement->user?->name ?? '-' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><svg viewBox="0 0 24 24" fill="none"><path d="M4 7h16v10H4V7Zm4-3h8l4 3H4l4-3Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg><strong>Belum ada aktivitas</strong><p>Transaksi barang akan muncul di sini.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
