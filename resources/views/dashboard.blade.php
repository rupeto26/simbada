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
                <a class="button secondary" href="{{ route('verify.scan') }}">Scan Verifikasi</a>
            @endif
            @unless ($user->isVerifikator())
                <a class="button" href="{{ route('movements.create') }}">Catat Transaksi</a>
            @endunless
        </div>
    </div>

    <div class="grid dashboard-metrics">
        @if ($user->isPengguna())
            <div class="card metric"><p class="muted">Barang Tersedia</p><h3>{{ $totalItems }}</h3></div>
            <div class="card metric"><p class="muted">Penggunaan Saya</p><h3>{{ $myUsageCount }}</h3></div>
            <div class="card metric"><p class="muted">Transaksi Terakhir</p><h3>{{ $recentMovements->count() }}</h3></div>
        @elseif ($user->isVerifikator())
            <div class="card metric"><p class="muted">Bukti Belum Verifikasi</p><h3>{{ $unverifiedMovementCount }}</h3></div>
            <div class="card metric"><p class="muted">Transaksi Terakhir</p><h3>{{ $recentMovements->count() }}</h3></div>
            <div class="card metric"><p class="muted">Akses Utama</p><h3>QR</h3></div>
        @else
            <div class="card metric"><p class="muted">Jenis Barang Aktif</p><h3>{{ $totalItems }}</h3></div>
            <div class="card metric"><p class="muted">Total Stok</p><h3>{{ $totalStock }}</h3></div>
            <div class="card metric"><p class="muted">Barang Stok Rendah</p><h3>{{ $lowStockItems->count() }}</h3></div>
            <div class="card metric"><p class="muted">Barang Prioritas</p><h3>{{ $priorityItemCount }}</h3></div>
            @if ($user->isAdmin())
                <div class="card metric"><p class="muted">Transaksi Menunggu</p><h3>{{ $pendingMovementCount }}</h3></div>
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
                    <label for="type">Tipe Transaksi</label>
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
                    <label for="period">Periode Tren</label>
                    <select id="period" name="period">
                        <option value="weekly" @selected($selectedPeriod === 'weekly')>7 hari</option>
                        <option value="monthly" @selected($selectedPeriod === 'monthly')>30 hari</option>
                        <option value="yearly" @selected($selectedPeriod === 'yearly')>12 bulan</option>
                        <option value="all" @selected($selectedPeriod === 'all')>Per tahun</option>
                    </select>
                </div>
                <div>
                    <label for="analysis">Mode Analisis</label>
                    <select id="analysis" name="analysis">
                        <option value="quantity" @selected($selectedAnalysis === 'quantity')>Total Qty</option>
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
                    <span class="badge in">Masuk</span>
                    <span class="badge out">Keluar</span>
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
                        <p class="muted">Diurutkan berdasarkan {{ $selectedAnalysis === 'frequency' ? 'frekuensi transaksi' : 'total qty keluar' }}.</p>
                    </div>
                    @if ($user->isAdmin())
                        <a class="button secondary compact" href="{{ route('reports.top-items-out.excel') }}">Excel</a>
                    @endif
                </div>
                <div class="dashboard-table-scroll">
                    <table class="compact-table">
                        <thead><tr><th>Barang</th><th>Total Qty</th><th>Frekuensi</th></tr></thead>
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
                        <h3>Barang Masuk Terbesar</h3>
                        <p class="muted">Diurutkan berdasarkan {{ $selectedAnalysis === 'frequency' ? 'frekuensi transaksi' : 'total qty masuk' }}.</p>
                    </div>
                    <a class="button secondary compact" href="{{ route('reports.top-items-in.excel') }}">Excel</a>
                </div>
                <div class="dashboard-table-scroll">
                <table class="compact-table">
                    <thead><tr><th>Barang</th><th>Total Qty</th><th>Frekuensi</th></tr></thead>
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
                    <a class="button secondary compact" href="{{ route($user->isAdmin() ? 'items.index' : 'stock.index', ['status' => 'low']) }}">Tambah Stok</a>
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
                                <td>{{ $item->minimum_stock }}</td>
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
                    <a class="button compact" href="{{ route('verify.scan') }}">Buka Scanner</a>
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

    <h2>{{ $user->isPengguna() ? 'Aktivitas Saya' : 'Transaksi Terbaru' }}</h2>
    <div class="table-wrap">
        <table class="readable-table dashboard-history-table">
            <thead><tr><th>Tanggal</th><th>Barang</th><th>Tipe</th><th>Status</th><th>Jumlah</th><th>Stok Akhir</th><th>User</th></tr></thead>
            <tbody>
                @forelse ($recentMovements as $movement)
                    <tr><td>{{ $movement->movement_date->format('d M Y') }}</td><td>{{ $movement->item?->name ?? '-' }}</td><td><span class="badge {{ $movement->type }}">{{ $movement->type === 'in' ? 'Masuk' : 'Keluar' }}</span></td><td><span class="badge {{ $movement->status }}"><x-status-text :status="$movement->status" /></span></td><td>{{ $movement->quantity }}</td><td>{{ $movement->stock_after }}</td><td>{{ $movement->user?->name ?? '-' }}</td></tr>
                @empty
                    <tr><td colspan="7"><div class="empty-state"><svg viewBox="0 0 24 24" fill="none"><path d="M4 7h16v10H4V7Zm4-3h8l4 3H4l4-3Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg><strong>Belum ada aktivitas</strong><p>Transaksi barang akan muncul di sini.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
