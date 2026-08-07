<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Unit;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            ['name' => 'Admin Sekretariat', 'email' => 'admin@simba.local', 'role' => 'admin', 'password' => 'Admin@12345'],
            ['name' => 'Pengelola Gudang', 'email' => 'pengelola@simba.local', 'role' => 'pengelola', 'password' => 'Pengelola@12345'],
            ['name' => 'Staf Subbagian Umum', 'email' => 'umum@simba.local', 'role' => 'pengguna', 'password' => 'Pengguna@12345'],
            ['name' => 'Staf Tata Usaha', 'email' => 'tu@simba.local', 'role' => 'pengguna', 'password' => 'Pengguna@12345'],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(['email' => $user['email']], [
                ...$user,
                'status' => 'approved',
                'is_active' => true,
                'password' => $user['password'],
            ]);
        }

        foreach (['ATK', 'Peralatan Kerja', 'Elektronik', 'Arsip & Dokumen', 'Kebersihan'] as $category) {
            Category::updateOrCreate(['name' => $category], ['is_active' => true]);
        }

        foreach (['Rak ATK', 'Lemari Elektronik', 'Ruang Arsip', 'Gudang Utama', 'Area Distribusi'] as $location) {
            Location::updateOrCreate(['name' => $location], ['is_active' => true]);
        }

        User::firstOrCreate(['email' => 'pending@simba.local'], [
            'name' => 'Calon Pengguna',
            'role' => 'pengguna',
            'status' => 'pending',
            'is_active' => true,
            'password' => 'Pengguna@12345',
        ]);

        $admin = User::where('email', 'admin@simba.local')->first();
        $pengelola = User::where('email', 'pengelola@simba.local')->first();
        $umum = User::where('email', 'umum@simba.local')->first();
        $tu = User::where('email', 'tu@simba.local')->first();

        $items = [
            ['code' => 'ATK-001', 'name' => 'Kertas A4 80 gsm', 'category' => 'ATK', 'location' => 'Rak ATK', 'unit' => 'rim', 'stock' => 26, 'minimum_stock' => 10, 'approval_threshold' => 10],
            ['code' => 'ATK-002', 'name' => 'Pulpen Hitam', 'category' => 'ATK', 'location' => 'Rak ATK', 'unit' => 'box', 'stock' => 11, 'minimum_stock' => 8, 'approval_threshold' => 10],
            ['code' => 'ATK-003', 'name' => 'Map Arsip', 'category' => 'Arsip & Dokumen', 'location' => 'Ruang Arsip', 'unit' => 'box', 'stock' => 11, 'minimum_stock' => 6, 'approval_threshold' => 10],
            ['code' => 'ELK-001', 'name' => 'Tinta Printer Hitam', 'category' => 'Elektronik', 'location' => 'Lemari Elektronik', 'unit' => 'unit', 'stock' => 9, 'minimum_stock' => 4, 'approval_threshold' => 1],
            ['code' => 'ELK-002', 'name' => 'Kabel HDMI', 'category' => 'Elektronik', 'location' => 'Lemari Elektronik', 'unit' => 'pcs', 'stock' => 7, 'minimum_stock' => 5, 'approval_threshold' => 2],
            ['code' => 'PRL-001', 'name' => 'Sarung Tangan Kerja', 'category' => 'Peralatan Kerja', 'location' => 'Area Distribusi', 'unit' => 'pasang', 'stock' => 18, 'minimum_stock' => 10, 'approval_threshold' => 10],
            ['code' => 'KBR-001', 'name' => 'Cairan Pembersih Lantai', 'category' => 'Kebersihan', 'location' => 'Gudang Utama', 'unit' => 'liter', 'stock' => 6, 'minimum_stock' => 8, 'approval_threshold' => 10],
            ['code' => 'ARS-001', 'name' => 'Ordner Arsip', 'category' => 'Arsip & Dokumen', 'location' => 'Ruang Arsip', 'unit' => 'pcs', 'stock' => 10, 'minimum_stock' => 12, 'approval_threshold' => 10],
        ];

        foreach ($items as $item) {
            $stockUnit = Unit::findOrCreateBySymbol($item['unit']);
            Item::updateOrCreate(['code' => $item['code']], [
                'name' => $item['name'],
                'category_id' => Category::where('name', $item['category'])->first()->id,
                'location_id' => Location::where('name', $item['location'])->first()->id,
                'unit' => $item['unit'],
                'stock_unit_id' => $stockUnit->id,
                'purchase_unit' => $item['unit'],
                'purchase_unit_id' => $stockUnit->id,
                'stock' => $item['stock'],
                'minimum_stock' => $item['minimum_stock'],
                'approval_threshold' => $item['approval_threshold'],
                'description' => 'Data awal operasional sekretariat',
                'is_active' => true,
            ]);
        }

        StockMovement::where('reference', 'like', 'DEMO-%')->delete();

        $transactions = [
            ['ATK-001', 'in', 40, $pengelola?->id, '2026-05-01', 'DEMO-PO-001', 'Pengadaan kertas untuk kebutuhan surat menyurat.'],
            ['ATK-001', 'out', 8, $umum?->id, '2026-05-04', 'DEMO-OUT-001', 'Distribusi ke Subbagian Umum.'],
            ['ATK-001', 'out', 6, $tu?->id, '2026-05-10', 'DEMO-OUT-002', 'Kebutuhan tata usaha.'],
            ['ATK-002', 'in', 20, $pengelola?->id, '2026-05-02', 'DEMO-PO-002', 'Pengadaan alat tulis bulanan.'],
            ['ATK-002', 'out', 5, $umum?->id, '2026-05-08', 'DEMO-OUT-003', 'Distribusi alat tulis rapat.'],
            ['ATK-002', 'out', 4, $tu?->id, '2026-05-16', 'DEMO-OUT-004', 'Distribusi alat tulis tata usaha.'],
            ['ATK-003', 'in', 18, $pengelola?->id, '2026-05-03', 'DEMO-PO-003', 'Pengadaan map arsip perkara.'],
            ['ATK-003', 'out', 7, $tu?->id, '2026-05-18', 'DEMO-OUT-005', 'Kebutuhan pemberkasan arsip.'],
            ['ELK-001', 'in', 12, $pengelola?->id, '2026-05-05', 'DEMO-PO-004', 'Pengadaan tinta printer.'],
            ['ELK-001', 'out', 3, $umum?->id, '2026-05-20', 'DEMO-OUT-006', 'Penggantian tinta printer layanan.'],
            ['ELK-002', 'in', 10, $pengelola?->id, '2026-05-06', 'DEMO-PO-005', 'Pengadaan kabel display ruang rapat.'],
            ['ELK-002', 'out', 3, $umum?->id, '2026-05-22', 'DEMO-OUT-007', 'Kebutuhan perangkat presentasi.'],
            ['PRL-001', 'in', 30, $pengelola?->id, '2026-05-07', 'DEMO-PO-006', 'Pengadaan perlengkapan kerja lapangan.'],
            ['PRL-001', 'out', 12, $umum?->id, '2026-05-21', 'DEMO-OUT-008', 'Distribusi untuk kegiatan lapangan.'],
            ['KBR-001', 'in', 16, $pengelola?->id, '2026-05-09', 'DEMO-PO-007', 'Pengadaan bahan kebersihan.'],
            ['KBR-001', 'out', 10, $tu?->id, '2026-05-23', 'DEMO-OUT-009', 'Pemakaian kebersihan area kerja.'],
            ['ARS-001', 'in', 25, $pengelola?->id, '2026-05-11', 'DEMO-PO-008', 'Pengadaan ordner arsip.'],
            ['ARS-001', 'out', 15, $tu?->id, '2026-05-24', 'DEMO-OUT-010', 'Penyusunan arsip sengketa.'],
            ['ATK-002', 'out', 10, $umum?->id, '2026-05-25', 'DEMO-PENDING-001', 'Permintaan besar menunggu approval admin.', 'pending'],
        ];

        $runningStock = [];

        foreach ($transactions as $transaction) {
            [$code, $type, $quantity, $userId, $date, $reference, $notes] = $transaction;
            $status = $transaction[7] ?? 'approved';
            $item = Item::where('code', $code)->first();
            $runningStock[$code] ??= 0;
            $stockBefore = $runningStock[$code];
            $isPending = $status === 'pending';
            $stockAfter = $isPending
                ? $stockBefore
                : ($type === 'in' ? $stockBefore + $quantity : $stockBefore - $quantity);
            $runningStock[$code] = $stockAfter;

            StockMovement::create([
                'item_id' => $item->id,
                'user_id' => $userId,
                'type' => $type,
                'status' => $status,
                'approved_by' => $isPending ? null : $admin?->id,
                'approved_at' => $isPending ? null : $date.' 10:00:00',
                'quantity' => $quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'movement_date' => $date,
                'reference' => $reference,
                'notes' => $notes,
            ]);

            $item->update(['stock' => $stockAfter]);
        }
    }
}
