<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\KomposisiBuket;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPesananTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_page_searches_and_filters_real_orders(): void
    {
        $this->actingAsAdmin();

        $pendingOrder = $this->createOrder('Maya Putri', 'Menunggu Konfirmasi', now()->addDay(), 'Pending');
        $completedOrder = $this->createOrder('Carmen Putri', 'Selesai', now()->addDay(), 'Terverifikasi');

        $this->get('/admin/pesanan?q=Maya&status=waiting&payment=pending')
            ->assertOk()
            ->assertSee('RG-'.str_pad((string) $pendingOrder->id_pesanan, 4, '0', STR_PAD_LEFT))
            ->assertDontSee('RG-'.str_pad((string) $completedOrder->id_pesanan, 4, '0', STR_PAD_LEFT))
            ->assertSee('Menunggu Konfirmasi')
            ->assertSee('Maya Putri');

        $this->get('/admin/pesanan?q=RG-'.str_pad((string) $pendingOrder->id_pesanan, 4, '0', STR_PAD_LEFT))
            ->assertOk()
            ->assertSee('Maya Putri')
            ->assertDontSee('Carmen Putri');
    }

    public function test_order_page_filters_by_delivery_date(): void
    {
        $this->actingAsAdmin();

        $insideRange = $this->createOrder('Maya Putri', 'Diproses', now()->addDays(2), 'Terverifikasi');
        $outsideRange = $this->createOrder('Carmen Putri', 'Diproses', now()->addDays(10), 'Terverifikasi');

        $this->get('/admin/pesanan?date=next7')
            ->assertOk()
            ->assertSee('RG-'.str_pad((string) $insideRange->id_pesanan, 4, '0', STR_PAD_LEFT))
            ->assertDontSee('RG-'.str_pad((string) $outsideRange->id_pesanan, 4, '0', STR_PAD_LEFT));
    }

    public function test_order_detail_returns_database_and_composition_data(): void
    {
        $this->actingAsAdmin();

        $order = $this->createOrder('Maya Putri', 'Menunggu Konfirmasi', now()->addDay(), 'Pending');
        KomposisiBuket::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_bunga_material' => 'Mawar pink',
            'jumlah' => 3,
            'alokasi_unit' => '25000.00',
            'subtotal' => 75000,
        ]);

        $this->getJson("/admin/pesanan/{$order->id_pesanan}")
            ->assertOk()
            ->assertJsonPath('data.code', 'RG-'.str_pad((string) $order->id_pesanan, 4, '0', STR_PAD_LEFT))
            ->assertJsonPath('data.customer.name', 'Maya Putri')
            ->assertJsonPath('data.composition.0.name', 'Mawar pink')
            ->assertJsonPath('data.composition.0.unit_price', 25000);
    }

    public function test_admin_can_update_delivery_order_status(): void
    {
        $this->actingAsAdmin();
        $order = $this->createOrder('Maya Putri', 'Diproses', now()->addDay(), 'Terverifikasi');

        $this->putJson(route('admin.pesanan.status.update', $order), [
            'status' => 'Siap Dikirim',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Status pesanan berhasil diperbarui.')
            ->assertJsonPath('status', 'Siap Dikirim');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'status_pesanan' => 'Siap Dikirim',
        ]);
    }

    public function test_admin_records_cash_dp_and_reserves_stock_only_after_receiving_it(): void
    {
        $this->actingAsAdmin();
        [$order, $product] = $this->createCashOrder();

        $this->post(route('admin.pesanan.payment.record', $order), [
            'stage' => 'dp',
        ])
            ->assertRedirect()
            ->assertSessionHas('success', 'DP 50% berhasil dicatat dan stok pesanan diamankan.');

        $this->assertDatabaseHas('pembayaran', [
            'id_pesanan' => $order->id_pesanan,
            'metode_pembayaran' => 'Tunai di toko',
            'tahap_pembayaran' => Pembayaran::DEPOSIT_STAGE,
            'id_admin' => auth('admin')->id(),
            'jumlah_pada_bukti' => '100000.00',
            'status_verifikasi' => 'Diterima',
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'status_pembayaran' => 'DP Dibayar',
            'status_pesanan' => 'Diproses/Dibuat',
            'stok_direservasi' => 1,
        ]);
        $this->assertDatabaseHas('produk', [
            'id_produk' => $product->id_produk,
            'jumlah_stok' => 3,
        ]);
        $this->assertDatabaseHas('kuota_harian', [
            'tanggal' => CarbonImmutable::parse($order->tgl_waktu_delivery_pickup)->toDateString(),
            'kuota_terpakai' => 1,
        ]);

        $this->getJson(route('admin.pesanan.show', $order))
            ->assertOk()
            ->assertJsonPath('data.payment.amount', 100000)
            ->assertJsonPath('data.payment.balance', 100000)
            ->assertJsonPath('data.payment.can_record_settlement', true);

        $this->postJson(route('admin.pesanan.payment.record', $order), [
            'stage' => 'dp',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('payment');

        $this->assertDatabaseCount('pembayaran', 1);
    }

    public function test_cash_delivery_requires_full_settlement_before_shipping_and_excludes_courier_fee(): void
    {
        $this->actingAsAdmin();
        [$order] = $this->createCashOrder();

        $this->putJson(route('admin.pesanan.status.update', $order), [
            'status' => 'Diproses/Dibuat',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->post(route('admin.pesanan.payment.record', $order), [
            'stage' => 'dp',
        ])->assertRedirect();

        $this->putJson(route('admin.pesanan.status.update', $order), [
            'status' => 'Siap Dikirim',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->post(route('admin.pesanan.payment.record', $order), [
            'stage' => 'pelunasan',
            'method' => 'Transfer bank',
        ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Pelunasan berhasil dicatat.');

        $this->assertDatabaseHas('pembayaran', [
            'id_pesanan' => $order->id_pesanan,
            'metode_pembayaran' => 'Transfer bank',
            'tahap_pembayaran' => Pembayaran::SETTLEMENT_STAGE,
            'jumlah_pada_bukti' => '100000.00',
            'status_verifikasi' => Pembayaran::VERIFIED_STATUS,
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'total_pesanan' => '200000.00',
            'ongkir_doi' => 'Dikonfirmasi admin',
            'status_pembayaran' => 'Lunas',
        ]);

        $this->putJson(route('admin.pesanan.status.update', $order), [
            'status' => 'Siap Dikirim',
        ])
            ->assertOk()
            ->assertJsonPath('status', 'Siap Dikirim');
    }

    public function test_cash_deposit_cannot_be_recorded_without_available_stock(): void
    {
        $this->actingAsAdmin();
        [$order, $product] = $this->createCashOrder(stock: 1);

        $this->postJson(route('admin.pesanan.payment.record', $order), [
            'stage' => 'dp',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('payment');

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseHas('produk', [
            'id_produk' => $product->id_produk,
            'jumlah_stok' => 1,
        ]);
    }

    public function test_admin_cannot_mark_store_pickup_order_as_ready_to_ship(): void
    {
        $this->actingAsAdmin();
        $order = $this->createOrder('Maya Putri', 'Diproses', now()->addDay(), 'Terverifikasi');
        $order->update(['lokasi_kirim' => 'Ambil di toko']);

        $this->putJson(route('admin.pesanan.status.update', $order), [
            'status' => 'Siap Dikirim',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'status_pesanan' => 'Diproses',
        ]);
    }

    public function test_order_status_update_rejects_statuses_outside_the_admin_workflow(): void
    {
        $this->actingAsAdmin();
        $order = $this->createOrder('Maya Putri', 'Menunggu Konfirmasi', now()->addDay(), 'Pending');

        $this->putJson(route('admin.pesanan.status.update', $order), [
            'status' => 'Dibatalkan',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'status_pesanan' => 'Menunggu Konfirmasi',
        ]);
    }

    public function test_order_status_update_requires_admin_authentication(): void
    {
        $customer = Pelanggan::create([
            'nama_pelanggan' => 'Maya Putri',
            'email' => 'maya@example.test',
            'no_hp' => '081234567890',
            'alamat' => 'Indramayu',
            'password' => 'unused',
        ]);
        $order = Pesanan::create([
            'id_pelanggan' => $customer->id_pelanggan,
            'jenis_pesanan' => 'Ready-stock',
            'tgl_waktu_delivery_pickup' => now()->addDay(),
            'lokasi_kirim' => 'Indramayu',
            'total_pesanan' => 125000,
            'status_pembayaran' => 'Pending',
            'status_pesanan' => 'Menunggu Konfirmasi',
        ]);

        $this->put(route('admin.pesanan.status.update', $order), [
            'status' => 'Diproses/Dibuat',
        ])
            ->assertRedirect('/admin/login');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'status_pesanan' => 'Menunggu Konfirmasi',
        ]);

        $cashOrder = $this->createCashOrder()[0];
        $this->post(route('admin.pesanan.payment.record', $cashOrder), [
            'stage' => 'dp',
        ])->assertRedirect('/admin/login');

        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_delivery_shipping_label_is_hidden_from_the_admin_order_list(): void
    {
        $this->actingAsAdmin();
        $order = $this->createOrder('Maya Putri', 'Menunggu Konfirmasi', now()->addDay(), 'Pending');
        $order->update(['ongkir_doi' => 'Dikonfirmasi admin']);

        $this->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee('Maya Putri')
            ->assertDontSee('Dikonfirmasi admin');
    }

    public function test_custom_bouquet_composition_is_saved_and_cannot_exceed_budget(): void
    {
        $this->actingAsAdmin();

        $order = $this->createOrder('Maya Putri', 'Menunggu Konfirmasi', now()->addDay(), 'Pending');
        KomposisiBuket::create([
            'id_pesanan' => $order->id_pesanan,
            'jenis_bunga_material' => 'Item lama',
            'jumlah' => 1,
            'alokasi_unit' => '10000.00',
            'subtotal' => 10000,
        ]);

        $this->putJson("/admin/pesanan/{$order->id_pesanan}/komposisi", [
            'items' => [
                ['name' => 'Mawar pink', 'qty' => 4, 'unit_price' => 25000],
                ['name' => 'Pita', 'qty' => 1, 'unit_price' => 20000],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('composition.0.subtotal', 100000)
            ->assertJsonPath('composition.1.name', 'Pita');

        $this->assertDatabaseMissing('komposisi_buket', [
            'id_pesanan' => $order->id_pesanan,
            'jenis_bunga_material' => 'Item lama',
        ]);
        $this->assertDatabaseHas('komposisi_buket', [
            'id_pesanan' => $order->id_pesanan,
            'jenis_bunga_material' => 'Mawar pink',
            'jumlah' => 4,
            'subtotal' => 100000,
        ]);

        $this->putJson("/admin/pesanan/{$order->id_pesanan}/komposisi", [
            'items' => [
                ['name' => 'Buket terlalu mahal', 'qty' => 1, 'unit_price' => 300001],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseHas('komposisi_buket', [
            'id_pesanan' => $order->id_pesanan,
            'jenis_bunga_material' => 'Mawar pink',
            'jumlah' => 4,
        ]);
    }

    public function test_order_export_respects_active_filters(): void
    {
        $this->actingAsAdmin();

        $this->createOrder('Maya Putri', 'Menunggu Konfirmasi', now()->addDay(), 'Pending');
        $this->createOrder('Carmen Putri', 'Selesai', now()->addDay(), 'Terverifikasi');

        $response = $this->get('/admin/pesanan/export?payment=pending')
            ->assertOk()
            ->assertDownload();

        $this->assertStringContainsString('Maya Putri', $response->streamedContent());
        $this->assertStringNotContainsString('Carmen Putri', $response->streamedContent());
    }

    private function createOrder(string $customerName, string $orderStatus, $deliveryAt, string $paymentStatus): Pesanan
    {
        $customer = Pelanggan::create([
            'nama_pelanggan' => $customerName,
            'email' => strtolower(str_replace(' ', '.', $customerName)).'+'.uniqid().'@example.test',
            'no_hp' => '081234567890',
            'alamat' => 'Indramayu',
            'password' => 'unused',
        ]);

        $order = Pesanan::create([
            'id_pelanggan' => $customer->id_pelanggan,
            'jenis_pesanan' => 'Custom',
            'budget_buket' => 300000,
            'tema_pilihan' => 'Pink pastel',
            'catatan_pelanggan' => 'Catatan pesanan',
            'tgl_waktu_delivery_pickup' => $deliveryAt,
            'lokasi_kirim' => 'Indramayu',
            'ongkir_doi' => '15000',
            'total_pesanan' => 315000,
            'status_pembayaran' => $paymentStatus,
            'status_pesanan' => $orderStatus,
        ]);

        Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'metode_pembayaran' => 'Transfer bank',
            'jumlah_pada_bukti' => 315000,
            'tgl_unggah' => now(),
            'status_verifikasi' => $paymentStatus,
        ]);

        return $order;
    }

    private function createCashOrder(int $total = 200000, int $stock = 5): array
    {
        $customer = Pelanggan::create([
            'nama_pelanggan' => 'Pelanggan Tunai',
            'email' => uniqid('cash-', true).'@example.test',
            'no_hp' => '081234567890',
            'alamat' => 'Indramayu',
            'password' => 'unused',
        ]);
        $product = Produk::create([
            'nama_produk' => 'Mawar Pink',
            'harga' => $total / 2,
            'tipe_produk' => 'Ready-stock',
            'jumlah_stok' => $stock,
            'status_ketersediaan' => 'Tersedia',
        ]);
        $order = Pesanan::create([
            'id_pelanggan' => $customer->id_pelanggan,
            'nama_pelanggan_snapshot' => $customer->nama_pelanggan,
            'email_pelanggan_snapshot' => $customer->email,
            'no_hp_pelanggan_snapshot' => $customer->no_hp,
            'alamat_pelanggan_snapshot' => $customer->alamat,
            'jenis_pesanan' => 'Ready-stock',
            'tgl_waktu_delivery_pickup' => now()->addDay(),
            'lokasi_kirim' => 'Indramayu',
            'ongkir_doi' => 'Dikonfirmasi admin',
            'total_pesanan' => $total,
            'metode_pembayaran' => 'Tunai di toko',
            'stok_direservasi' => false,
            'status_pembayaran' => 'Belum Dibayar',
            'status_pesanan' => 'Menunggu Konfirmasi',
        ]);
        KomposisiBuket::create([
            'id_pesanan' => $order->id_pesanan,
            'id_produk' => $product->id_produk,
            'jenis_bunga_material' => $product->nama_produk,
            'jumlah' => 2,
            'alokasi_unit' => $total / 2,
            'subtotal' => $total,
        ]);

        return [$order, $product];
    }

    private function actingAsAdmin(): void
    {
        $admin = Admin::create([
            'nama_admin' => 'Admin Test',
            'email' => uniqid('admin-', true).'@example.test',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($admin, 'admin');
    }
}
