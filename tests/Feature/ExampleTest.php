<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportController;
use App\Models\Item;
use App\Models\ItemRequest;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use ReflectionMethod;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('SIMBADA-SKP');
    }

    public function test_public_can_validate_movement_without_seeing_internal_information(): void
    {
        $user = User::factory()->create([
            'name' => 'Petugas Rahasia',
            'email' => 'internal@example.test',
        ]);
        $item = Item::create([
            'code' => '1.01.03.01.001.000001',
            'name' => 'Kertas Validasi',
            'unit' => 'rim',
            'stock' => 10,
            'minimum_stock' => 2,
        ]);
        $movement = StockMovement::create([
            'item_id' => $item->id,
            'user_id' => $user->id,
            'type' => 'out',
            'status' => 'approved',
            'quantity' => 2,
            'stock_before' => 12,
            'stock_after' => 10,
            'movement_date' => now()->toDateString(),
            'reference' => 'REFERENSI-RAHASIA',
            'notes' => 'CATATAN-RAHASIA',
            'verification_token' => 'public-validation-token',
        ]);
        $movement->issueDocumentSignature();

        $this->get(route('verify.movement', $movement->verification_token))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('Dokumen Valid')
            ->assertSee('Kertas Validasi')
            ->assertDontSee('Petugas Rahasia')
            ->assertDontSee('internal@example.test')
            ->assertDontSee('REFERENSI-RAHASIA')
            ->assertDontSee('CATATAN-RAHASIA')
            ->assertDontSee('12 → 10');

        $movement->update(['notes' => 'DATA-DIUBAH-SETELAH-TERBIT']);

        $this->get(route('verify.movement', $movement->verification_token))
            ->assertOk()
            ->assertSee('Data Berubah')
            ->assertDontSee('DATA-DIUBAH-SETELAH-TERBIT');

        $this->post(route('verify.movement.store', $movement))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_daily_trend_contains_approved_transaction_quantity(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $item = Item::create([
            'code' => 'TREND-001',
            'name' => 'Barang Tren',
            'unit' => 'pcs',
            'stock' => 7,
            'minimum_stock' => 1,
        ]);

        StockMovement::create([
            'item_id' => $item->id,
            'user_id' => $admin->id,
            'type' => 'in',
            'status' => 'approved',
            'quantity' => 7,
            'stock_before' => 0,
            'stock_after' => 7,
            'movement_date' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', ['period' => 'weekly', 'type' => 'in']))
            ->assertOk()
            ->assertSee('Masuk 7');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_admin_can_open_notification_center_with_pending_item_requests(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        ItemRequest::create([
            'user_id' => $admin->id,
            'requested_name' => 'Kertas A4',
            'quantity' => 1,
            'unit' => 'rim',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get('/notifications')
            ->assertOk()
            ->assertSee('Pengajuan Menunggu');
    }

    public function test_approved_item_request_cannot_be_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $itemRequest = ItemRequest::create([
            'user_id' => $admin->id,
            'requested_name' => 'Kertas A4',
            'quantity' => 1,
            'unit' => 'rim',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->post(route('item-requests.review', $itemRequest), [
                'status' => 'rejected',
                'admin_notes' => 'Mencoba mengubah keputusan.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('approved', $itemRequest->fresh()->status);
    }

    public function test_admin_can_save_item_request_notes_without_changing_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $itemRequest = ItemRequest::create([
            'user_id' => $admin->id,
            'requested_name' => 'Kertas A4',
            'quantity' => 1,
            'unit' => 'rim',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('item-requests.review', $itemRequest), [
                'status' => 'pending',
                'admin_notes' => 'Dicarikan merek yang sesuai.',
            ])
            ->assertSessionHas('success', 'Catatan tindak lanjut berhasil disimpan.');

        $itemRequest->refresh();
        $this->assertSame('pending', $itemRequest->status);
        $this->assertSame('Dicarikan merek yang sesuai.', $itemRequest->admin_notes);
        $this->assertSame($admin->id, $itemRequest->reviewed_by);
    }

    public function test_admin_can_open_management_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/users')->assertOk()->assertSee('Manajemen Pengguna');
        $this->actingAs($admin)->get('/reports')->assertOk()->assertSee('Laporan');
        $this->actingAs($admin)->get('/items/create')->assertOk()->assertSee('Tambah Barang');
        $this->actingAs($admin)->get('/categories')->assertOk()->assertSee('Kategori Barang');
        $this->actingAs($admin)->get('/locations')->assertOk()->assertSee('Lokasi');
        $this->actingAs($admin)->get('/profile')->assertOk()->assertSee('Profil Saya');
        $this->actingAs($admin)->get('/audit-logs')->assertOk()->assertSee('Audit Log');
        $this->actingAs($admin)->get(route('audit-logs.excel'))->assertOk();
        $this->actingAs($admin)->get(route('audit-logs.pdf'))->assertOk();
        $this->actingAs($admin)->get('/data-exchange')->assertOk()->assertSee('Pusat Impor & Ekspor', false);
        $this->actingAs($admin)->get('/items/import')->assertRedirect(route('data-exchange.index', ['focus' => 'items']));
        $this->actingAs($admin)->get('/notifications')->assertOk()->assertSee('Pusat Notifikasi');
        $this->actingAs($admin)->get('/items/trash')->assertOk()->assertSee('Barang Terhapus');
        $this->actingAs($admin)->get('/users/trash')->assertOk()->assertSee('Pengguna Terhapus');
        $this->actingAs($admin)->get('/stock-opnames')->assertOk()->assertSee('Stok Opname');
        $this->actingAs($admin)->get('/stock-opnames/create')->assertOk()->assertSee('Catat Stok Opname');
    }

    public function test_admin_can_import_reference_master_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $csv = "name,description,is_active\nGudang Arsip,Penyimpanan arsip,1\n";

        $this->actingAs($admin)
            ->post(route('reference-imports.store', 'locations'), [
                'csv_file' => UploadedFile::fake()->createWithContent('lokasi.csv', $csv),
            ])
            ->assertRedirect(route('locations.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('locations', [
            'name' => 'Gudang Arsip',
            'description' => 'Penyimpanan arsip',
            'is_active' => true,
        ]);
    }

    public function test_reference_import_rejects_incomplete_csv_without_writing_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $csv = "description,is_active\nGudang Tidak Valid,1\n";

        $this->actingAs($admin)
            ->from(route('reference-imports.create', 'locations'))
            ->post(route('reference-imports.store', 'locations'), [
                'csv_file' => UploadedFile::fake()->createWithContent('lokasi.csv', $csv),
            ])
            ->assertSessionHasErrors('csv_file');

        $this->assertFalse(Location::where('name', 'Gudang Tidak Valid')->exists());
    }

    public function test_admin_can_open_label_receipt_and_import_template(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $item = Item::create([
            'code' => 'TEST-001',
            'name' => 'Barang Test',
            'unit' => 'pcs',
            'stock' => 10,
            'minimum_stock' => 2,
        ]);
        $movement = StockMovement::create([
            'item_id' => $item->id,
            'user_id' => $admin->id,
            'type' => 'in',
            'status' => 'approved',
            'quantity' => 5,
            'stock_before' => 5,
            'stock_after' => 10,
            'movement_date' => now()->toDateString(),
        ]);

        $this->actingAs($admin)->get(route('items.label', $item))->assertOk()->assertSee('Label Barang');
        $this->actingAs($admin)->get(route('items.label', $item))->assertSee('<svg', false);
        $this->actingAs($admin)->get(route('movements.receipt', $movement))->assertOk()->assertSee('Bukti Transaksi')->assertSee('Kembali');
        $this->actingAs($admin)->get(route('items.import.template'))->assertOk();
    }

    public function test_admin_can_preview_item_csv_import_without_layout_error(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $csv = UploadedFile::fake()->createWithContent(
            'items.csv',
            "code,name,category,location,unit,stock,minimum_stock,approval_threshold,description\nCSV-001,Barang CSV,ATK,Rak ATK,pcs,10,3,5,Import test\n"
        );

        $this->actingAs($admin)->post(route('items.import.preview'), [
            'csv_file' => $csv,
        ])->assertOk()->assertSee('Preview Import')->assertSee('CSV-001');
    }

    public function test_admin_can_download_reports_as_excel_and_pdf(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $item = Item::create([
            'code' => 'TEST-002',
            'name' => 'Barang Laporan',
            'unit' => 'pcs',
            'stock' => 12,
            'minimum_stock' => 3,
        ]);
        StockMovement::create([
            'item_id' => $item->id,
            'user_id' => $admin->id,
            'type' => 'out',
            'status' => 'approved',
            'quantity' => 2,
            'stock_before' => 14,
            'stock_after' => 12,
            'movement_date' => now()->toDateString(),
        ]);

        $this->actingAs($admin)->get(route('reports.stock.excel'))->assertOk();
        $this->actingAs($admin)->get(route('reports.stock.pdf'))->assertOk();
        $this->actingAs($admin)->get(route('reports.movements.excel'))->assertOk();
        $this->actingAs($admin)->get(route('reports.movements.pdf'))->assertOk();
        $this->actingAs($admin)->get(route('reports.top-users-out.excel'))->assertOk();
        $this->actingAs($admin)->get(route('reports.top-users-out.pdf'))->assertOk();
        $this->actingAs($admin)->get(route('reports.top-users-in.excel'))->assertOk();
        $this->actingAs($admin)->get(route('reports.top-items-out.excel'))->assertOk();
        $this->actingAs($admin)->get(route('reports.top-items-in.excel'))->assertOk();
        $this->actingAs($admin)->get(route('reports.low-stock.excel'))->assertOk();
        $this->actingAs($admin)->get(route('reports.show', 'top-users-out'))->assertOk()->assertSee('Download Excel');
        $this->actingAs($admin)->get(route('reports.show', 'movements'))
            ->assertOk()
            ->assertSee('Jenis Dokumen')
            ->assertSee('Alasan Koreksi/Pembatalan');

        $movementRowsMethod = new ReflectionMethod(ReportController::class, 'movementRows');
        $movementRows = $movementRowsMethod->invoke(new ReportController);
        $this->assertCount(count($movementRows[0]), $movementRows[1]);

        $pdfMethod = new ReflectionMethod(ReportController::class, 'simplePdf');
        $pdf = $pdfMethod->invoke(new ReportController, 'Laporan Stok Barang', [
            ['Kode', 'Nama', 'Catatan'],
            ['TEST-002', 'Barang Laporan', 'Catatan laporan dengan kalimat panjang agar teks tabel PDF turun ke baris berikutnya'],
        ]);

        $this->assertStringContainsString('Laporan Stok Barang', $pdf);
        $this->assertStringContainsString('kalimat panjang', $pdf);
        $this->assertStringContainsString('baris berikutnya', $pdf);
        $this->assertStringContainsString(' re S', $pdf);
        $this->assertStringNotContainsString('Kode | Nama | Catatan', $pdf);
    }

    public function test_report_previews_are_sorted_by_expected_point_of_view(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $highStock = Item::create(['code' => 'HIGH', 'name' => 'Barang Banyak Unik', 'unit' => 'pcs', 'stock' => 50, 'minimum_stock' => 5]);
        $lowStock = Item::create(['code' => 'LOW', 'name' => 'Barang Sedikit Unik', 'unit' => 'pcs', 'stock' => 1, 'minimum_stock' => 5]);
        $lowButMoreStock = Item::create(['code' => 'MIDLOW', 'name' => 'Barang Rendah Unik', 'unit' => 'pcs', 'stock' => 4, 'minimum_stock' => 5]);
        $older = StockMovement::create([
            'item_id' => $highStock->id,
            'user_id' => $admin->id,
            'type' => 'in',
            'status' => 'approved',
            'quantity' => 1,
            'stock_before' => 49,
            'stock_after' => 50,
            'movement_date' => now()->subDay()->toDateString(),
        ]);
        $newer = StockMovement::create([
            'item_id' => $lowStock->id,
            'user_id' => $admin->id,
            'type' => 'out',
            'status' => 'approved',
            'quantity' => 2,
            'stock_before' => 3,
            'stock_after' => 1,
            'movement_date' => now()->toDateString(),
        ]);

        $stockResponse = $this->actingAs($admin)->get(route('reports.show', 'stock'))->getContent();
        $this->assertLessThan(strpos($stockResponse, 'Barang Banyak Unik'), strpos($stockResponse, 'Barang Sedikit Unik'));

        $lowStockResponse = $this->actingAs($admin)->get(route('reports.show', 'low-stock'))->getContent();
        $this->assertLessThan(strpos($lowStockResponse, 'Barang Rendah Unik'), strpos($lowStockResponse, 'Barang Sedikit Unik'));

        $movementResponse = $this->actingAs($admin)->get(route('reports.show', 'movements'))->getContent();
        $this->assertLessThan(strpos($movementResponse, $older->item->name), strpos($movementResponse, $newer->item->name));
    }

    public function test_dashboard_and_movement_filters_follow_roles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pengelola = User::factory()->create(['role' => 'pengelola']);
        $pengguna = User::factory()->create(['role' => 'pengguna']);
        $item = Item::create([
            'code' => 'TEST-003',
            'name' => 'Barang Role',
            'unit' => 'pcs',
            'stock' => 2,
            'minimum_stock' => 5,
        ]);

        StockMovement::create([
            'item_id' => $item->id,
            'user_id' => $pengelola->id,
            'type' => 'in',
            'status' => 'approved',
            'quantity' => 8,
            'stock_before' => 12,
            'stock_after' => 20,
            'movement_date' => now()->toDateString(),
        ]);
        StockMovement::create([
            'item_id' => $item->id,
            'user_id' => $pengguna->id,
            'type' => 'out',
            'status' => 'approved',
            'quantity' => 3,
            'stock_before' => 20,
            'stock_after' => 17,
            'movement_date' => now()->toDateString(),
        ]);

        $this->actingAs($admin)->get('/')->assertRedirect(route('dashboard'));
        $this->actingAs($pengelola)->get('/')->assertRedirect(route('stock.index', ['sort' => 'lowest']));
        $this->actingAs($pengguna)->get('/')->assertRedirect(route('catalog.index'));

        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Tren Transaksi')->assertSee('Tambah Stok')->assertDontSee('Analitik Gudang');
        $this->actingAs($admin)->get('/reports')->assertOk()->assertSee('Pengguna Barang Keluar Teratas')->assertSee('Pengguna Barang Masuk Teratas');
        $this->actingAs($pengelola)->get(route('dashboard'))->assertOk()->assertDontSee('Top Barang Keluar')->assertSee('Tren Transaksi');
        $this->actingAs($pengguna)->get(route('dashboard'))->assertOk()->assertDontSee('Barang Stok Rendah')->assertSee('Aktivitas Saya');

        $this->actingAs($admin)->get(route('movements.index', ['item_id' => $item->id, 'type' => 'out']))->assertOk()->assertSee('Barang Role');
        $this->actingAs($pengelola)->get(route('movements.index', ['type' => 'out']))->assertOk()->assertDontSee('Keluar</span>', false);
    }

    public function test_pwa_manifest_is_available(): void
    {
        $this->get('/manifest.webmanifest')->assertOk();
    }

    public function test_registration_creates_pending_user(): void
    {
        $this->post('/register', [
            'name' => 'Calon Pengguna',
            'email' => 'calon@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'email' => 'calon@example.com',
            'role' => 'pengguna',
            'status' => 'pending',
        ]);
    }

    public function test_pending_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'pending@example.com',
            'password' => 'password123',
            'status' => 'pending',
        ]);

        $this->post('/login', [
            'email' => 'pending@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_item_delete_deactivates_without_breaking_movement_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $item = Item::create([
            'code' => 'KEEP-HISTORY',
            'name' => 'Barang Histori',
            'unit' => 'pcs',
            'stock' => 5,
            'minimum_stock' => 1,
        ]);
        $movement = StockMovement::create([
            'item_id' => $item->id,
            'user_id' => $admin->id,
            'type' => 'out',
            'status' => 'approved',
            'quantity' => 1,
            'stock_before' => 6,
            'stock_after' => 5,
            'movement_date' => now()->toDateString(),
        ]);

        $this->actingAs($admin)->delete(route('items.destroy', $item))->assertRedirect(route('items.index'));

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'is_active' => false,
            'deleted_at' => null,
        ]);
        $this->actingAs($admin)->get(route('movements.receipt', $movement))->assertOk()->assertSee('Barang Histori');
        $this->actingAs($admin)->get(route('movements.create'))->assertOk()->assertDontSee('KEEP-HISTORY');
    }

    public function test_item_approval_threshold_controls_pending_outgoing_stock(): void
    {
        $user = User::factory()->create(['role' => 'pengguna']);
        $location = Location::create(['name' => 'Lokasi Persetujuan', 'is_active' => true]);
        $item = Item::create([
            'code' => 'EXP-001',
            'name' => 'Printer Mahal',
            'unit' => 'unit',
            'stock' => 3,
            'minimum_stock' => 1,
            'approval_threshold' => 1,
        ]);
        ItemStock::create(['item_id' => $item->id, 'location_id' => $location->id, 'stock' => 3]);

        $this->actingAs($user)->post(route('movements.store'), [
            'item_id' => $item->id,
            'location_id' => $location->id,
            'type' => 'out',
            'quantity' => 1,
            'movement_date' => now()->toDateString(),
        ])->assertRedirect(route('movements.receipt', StockMovement::query()->latest('id')->value('id')));

        $this->assertDatabaseHas('stock_movements', [
            'item_id' => $item->id,
            'user_id' => $user->id,
            'type' => 'out',
            'quantity' => 1,
            'status' => 'pending',
            'stock_before' => 3,
            'stock_after' => 3,
        ]);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'stock' => 3,
        ]);
    }

    public function test_transaction_receipt_can_be_verified_by_verifikator(): void
    {
        $user = User::factory()->create(['role' => 'pengguna']);
        $verifikator = User::factory()->create(['role' => 'verifikator']);
        $location = Location::create(['name' => 'Lokasi Verifikasi', 'is_active' => true]);
        $item = Item::create([
            'code' => 'VERIFY-001',
            'name' => 'Barang Verifikasi',
            'unit' => 'pcs',
            'stock' => 4,
            'minimum_stock' => 1,
            'approval_threshold' => 10,
        ]);
        ItemStock::create(['item_id' => $item->id, 'location_id' => $location->id, 'stock' => 4]);

        $this->actingAs($user)->post(route('movements.store'), [
            'item_id' => $item->id,
            'location_id' => $location->id,
            'type' => 'out',
            'quantity' => 1,
            'movement_date' => now()->toDateString(),
        ])->assertRedirect();

        $movement = StockMovement::latest('id')->first();

        $this->actingAs($verifikator)->get(route('verify.movement', $movement->verification_token))
            ->assertOk()
            ->assertSee('Validasi Transaksi');

        $this->actingAs($verifikator)->post(route('verify.movement.store', $movement))->assertRedirect();

        $this->assertDatabaseHas('stock_movements', [
            'id' => $movement->id,
            'verified_by' => $verifikator->id,
        ]);
    }

    public function test_qr_scanner_payload_auto_verifies_valid_transaction(): void
    {
        $user = User::factory()->create(['role' => 'pengguna']);
        $verifikator = User::factory()->create(['role' => 'verifikator']);
        $location = Location::create(['name' => 'Lokasi Scan', 'is_active' => true]);
        $item = Item::create([
            'code' => 'SCAN-001',
            'name' => 'Barang Scan',
            'unit' => 'pcs',
            'stock' => 6,
            'minimum_stock' => 1,
            'approval_threshold' => 10,
        ]);
        ItemStock::create(['item_id' => $item->id, 'location_id' => $location->id, 'stock' => 6]);

        $this->actingAs($user)->post(route('movements.store'), [
            'item_id' => $item->id,
            'location_id' => $location->id,
            'type' => 'out',
            'quantity' => 1,
            'movement_date' => now()->toDateString(),
        ]);

        $movement = StockMovement::latest('id')->first();

        $this->actingAs($verifikator)->get(route('verify.scan'))->assertOk()->assertSee('Scan QR Verifikasi');
        $this->actingAs($verifikator)->post(route('verify.scan.store'), [
            'qr_payload' => route('verify.movement', $movement->verification_token),
        ])->assertRedirect(route('verify.movement', $movement->verification_token));

        $this->assertDatabaseHas('stock_movements', [
            'id' => $movement->id,
            'verified_by' => $verifikator->id,
        ]);
    }

    public function test_future_dates_are_rejected_for_stock_activity(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $item = Item::create([
            'code' => 'DATE-001',
            'name' => 'Barang Tanggal',
            'unit' => 'pcs',
            'stock' => 5,
            'minimum_stock' => 1,
        ]);

        $futureDate = now()->addDay()->toDateString();

        $this->actingAs($admin)->post(route('movements.store'), [
            'item_id' => $item->id,
            'type' => 'in',
            'quantity' => 1,
            'movement_date' => $futureDate,
        ])->assertSessionHasErrors('movement_date');

        $this->actingAs($admin)->post(route('stock-opnames.store'), [
            'item_id' => $item->id,
            'opname_date' => $futureDate,
            'actual_stock' => 5,
        ])->assertSessionHasErrors('opname_date');
    }

    public function test_only_admin_can_backdate_stock_movements(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pengelola = User::factory()->create(['role' => 'pengelola']);
        $location = Location::create(['name' => 'Lokasi Uji Tanggal', 'is_active' => true]);
        $item = Item::create([
            'code' => 'DATE-ROLE-001',
            'name' => 'Barang Uji Tanggal Peran',
            'unit' => 'pcs',
            'stock' => 0,
            'minimum_stock' => 1,
        ]);
        $pastDate = now()->subDays(9)->toDateString();

        $this->actingAs($pengelola)->post(route('movements.store'), [
            'item_id' => $item->id,
            'location_id' => $location->id,
            'type' => 'in',
            'quantity' => 1,
            'movement_date' => $pastDate,
        ])->assertRedirect();

        $this->assertSame(
            now()->toDateString(),
            StockMovement::query()->latest('id')->firstOrFail()->movement_date->toDateString()
        );

        $this->actingAs($admin)->post(route('movements.store'), [
            'item_id' => $item->id,
            'location_id' => $location->id,
            'type' => 'in',
            'quantity' => 1,
            'movement_date' => $pastDate,
        ])->assertRedirect();

        $this->assertSame(
            $pastDate,
            StockMovement::query()->latest('id')->firstOrFail()->movement_date->toDateString()
        );
    }

    public function test_creator_can_cancel_pending_movement_without_changing_stock(): void
    {
        $user = User::factory()->create(['role' => 'pengguna']);
        $otherUser = User::factory()->create(['role' => 'pengguna']);
        $location = Location::create(['name' => 'Lokasi Pembatalan', 'is_active' => true]);
        $item = Item::create([
            'code' => 'CANCEL-001',
            'name' => 'Barang Pembatalan',
            'unit' => 'pcs',
            'stock' => 10,
            'minimum_stock' => 1,
            'approval_threshold' => 1,
        ]);
        ItemStock::create(['item_id' => $item->id, 'location_id' => $location->id, 'stock' => 10]);

        $this->actingAs($user)->post(route('movements.store'), [
            'item_id' => $item->id,
            'location_id' => $location->id,
            'type' => 'out',
            'quantity' => 2,
            'movement_date' => now()->subWeek()->toDateString(),
        ])->assertRedirect();

        $movement = StockMovement::query()->latest('id')->firstOrFail();
        $this->assertSame('pending', $movement->status);

        $this->actingAs($otherUser)->post(route('movements.cancel', $movement), [
            'cancellation_reason' => 'Mencoba membatalkan transaksi pengguna lain.',
        ])->assertForbidden();

        $this->actingAs($user)->post(route('movements.cancel', $movement), [
            'cancellation_reason' => 'Jumlah barang yang diminta salah.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('stock_movements', [
            'id' => $movement->id,
            'status' => 'cancelled',
            'cancelled_by' => $user->id,
        ]);
        $this->assertSame(10, ItemStock::where('item_id', $item->id)->where('location_id', $location->id)->value('stock'));
    }

    public function test_admin_correction_creates_linked_unverified_reversal_and_restores_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $verifier = User::factory()->create(['role' => 'verifikator']);
        $location = Location::create(['name' => 'Lokasi Koreksi', 'is_active' => true]);
        $item = Item::create([
            'code' => 'CORRECT-001',
            'name' => 'Barang Koreksi',
            'unit' => 'pcs',
            'stock' => 10,
            'minimum_stock' => 1,
        ]);
        ItemStock::create(['item_id' => $item->id, 'location_id' => $location->id, 'stock' => 10]);

        $this->actingAs($admin)->post(route('movements.store'), [
            'item_id' => $item->id,
            'location_id' => $location->id,
            'type' => 'out',
            'quantity' => 3,
            'movement_date' => now()->toDateString(),
        ])->assertRedirect();

        $original = StockMovement::query()->latest('id')->firstOrFail();
        $this->assertSame(7, ItemStock::where('item_id', $item->id)->where('location_id', $location->id)->value('stock'));

        $this->actingAs($admin)->post(route('movements.correct', $original), [
            'correction_reason' => 'Barang yang dipilih pada transaksi awal salah.',
        ])->assertRedirect();

        $correction = StockMovement::where('reversal_of_id', $original->id)->firstOrFail();
        $this->assertSame('in', $correction->type);
        $this->assertSame('approved', $correction->status);
        $this->assertNull($correction->verified_at);
        $this->assertSame(10, ItemStock::where('item_id', $item->id)->where('location_id', $location->id)->value('stock'));
        $this->assertSame(0, StockMovement::effectiveApproved()->where('item_id', $item->id)->count());
        $this->get(route('verify.movement', $original->verification_token))->assertOk()->assertSee('Dokumen Telah Dikoreksi');
        $this->actingAs($verifier)->post(route('verify.movement.store', $original))->assertStatus(422);

        $this->actingAs($admin)->post(route('movements.correct', $original), [
            'correction_reason' => 'Mencoba koreksi kedua.',
        ])->assertSessionHasErrors('movement');

        $this->assertSame(1, StockMovement::where('reversal_of_id', $original->id)->count());
    }

    public function test_qr_item_detail_actions_follow_user_role(): void
    {
        $pengguna = User::factory()->create(['role' => 'pengguna']);
        $pengelola = User::factory()->create(['role' => 'pengelola']);
        $location = Location::create(['name' => 'Lokasi QR Role', 'is_active' => true]);
        $item = Item::create([
            'code' => 'QR-ROLE-001',
            'name' => 'Barang QR Role',
            'unit' => 'pcs',
            'stock' => 5,
            'minimum_stock' => 1,
        ]);
        ItemStock::create(['item_id' => $item->id, 'location_id' => $location->id, 'stock' => 5]);
        StockMovement::create([
            'item_id' => $item->id,
            'location_id' => $location->id,
            'user_id' => $pengelola->id,
            'type' => 'in',
            'status' => 'approved',
            'quantity' => 5,
            'stock_before' => 0,
            'stock_after' => 5,
            'movement_date' => now()->toDateString(),
            'reference' => 'REFERENSI-INTERNAL-PENGELOLA',
        ]);

        $this->actingAs($pengguna)->get(route('stock.show', $item))
            ->assertOk()
            ->assertDontSee('type=in', false)
            ->assertSee('type=out', false)
            ->assertDontSee('REFERENSI-INTERNAL-PENGELOLA');

        $this->actingAs($pengelola)->get(route('stock.show', $item))
            ->assertOk()
            ->assertSee('type=in', false)
            ->assertDontSee('type=out', false);
    }

    public function test_internal_movement_receipt_access_follows_role_and_ownership(): void
    {
        $owner = User::factory()->create(['role' => 'pengguna']);
        $otherUser = User::factory()->create(['role' => 'pengguna']);
        $pengelola = User::factory()->create(['role' => 'pengelola']);
        $verifier = User::factory()->create(['role' => 'verifikator']);
        $location = Location::create(['name' => 'Lokasi Akses Bukti', 'is_active' => true]);
        $item = Item::create([
            'code' => 'RECEIPT-ACCESS-001',
            'name' => 'Barang Akses Bukti',
            'unit' => 'pcs',
            'stock' => 4,
            'minimum_stock' => 1,
        ]);
        $movement = StockMovement::create([
            'item_id' => $item->id,
            'location_id' => $location->id,
            'user_id' => $owner->id,
            'type' => 'out',
            'status' => 'approved',
            'quantity' => 1,
            'stock_before' => 5,
            'stock_after' => 4,
            'movement_date' => now()->toDateString(),
            'verification_token' => (string) str()->uuid(),
        ]);

        $this->actingAs($owner)->get(route('movements.receipt', $movement))->assertOk();
        $this->actingAs($otherUser)->get(route('movements.receipt', $movement))->assertForbidden();
        $this->actingAs($pengelola)->get(route('movements.receipt', $movement))->assertForbidden();
        $this->actingAs($verifier)->get(route('movements.receipt', $movement))->assertOk();
        $this->actingAs($verifier)->get(route('movements.index'))->assertOk()->assertDontSee('Catat Transaksi');
    }

    public function test_only_admin_can_backdate_stock_opname(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pengelola = User::factory()->create(['role' => 'pengelola']);
        $location = Location::create(['name' => 'Lokasi Tanggal Opname', 'is_active' => true]);
        $item = Item::create([
            'code' => 'OPNAME-DATE-001',
            'name' => 'Barang Tanggal Opname',
            'unit' => 'pcs',
            'stock' => 5,
            'minimum_stock' => 1,
        ]);
        ItemStock::create(['item_id' => $item->id, 'location_id' => $location->id, 'stock' => 5]);
        $pastDate = now()->subDays(9)->toDateString();

        $this->actingAs($pengelola)->post(route('stock-opnames.store'), [
            'item_id' => $item->id,
            'location_id' => $location->id,
            'opname_date' => $pastDate,
            'actual_stock' => 5,
        ])->assertRedirect();

        $this->assertSame(now()->toDateString(), StockOpname::query()->latest('id')->firstOrFail()->opname_date->toDateString());

        $this->actingAs($admin)->post(route('stock-opnames.store'), [
            'item_id' => $item->id,
            'location_id' => $location->id,
            'opname_date' => $pastDate,
            'actual_stock' => 5,
        ])->assertRedirect();

        $this->assertSame($pastDate, StockOpname::query()->latest('id')->firstOrFail()->opname_date->toDateString());
    }
}
