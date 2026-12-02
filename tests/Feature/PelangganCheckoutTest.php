<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\KuotaHarian;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PelangganCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_order_with_a_transfer_proof_and_server_calculated_total(): void
    {
        Storage::fake('local');
        $product = $this->createProduct('Mawar Pink', 125000, stock: 3);

        $this->get(route('pelanggan.pesanan.create', $product))
            ->assertOk()
            ->assertSee('Waktu pemesanan (otomatis)')
            ->assertSee('Jadwal pengambilan atau pengantaran')
            ->assertSee('tidak termasuk dalam total produk di atas');

        $response = $this->post(route('pelanggan.pesanan.store', $product), $this->orderData([
            'jumlah' => 2,
            'total_pesanan' => 1,
            'bukti_transfer' => UploadedFile::fake()->image('bukti.png'),
        ]));

        $order = Pesanan::query()->firstOrFail();
        $payment = Pembayaran::query()->firstOrFail();

        $response->assertRedirect(route('pelanggan.pesanan.success', $order));
        $this->get(route('pelanggan.pesanan.success', $order))
            ->assertOk()
            ->assertSee('Waktu pemesanan (otomatis, waktu lokal)')
            ->assertSee('Jadwal pengambilan/pengantaran');
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'total_pesanan' => '250000.00',
            'status_pembayaran' => 'Pending',
        ]);
        $this->assertDatabaseHas('komposisi_buket', [
            'id_pesanan' => $order->id_pesanan,
            'id_produk' => $product->id_produk,
            'jenis_bunga_material' => 'Mawar Pink',
            'jumlah' => 2,
            'subtotal' => '250000.00',
        ]);
        $this->assertDatabaseHas('pembayaran', [
            'id_pembayaran' => $payment->id_pembayaran,
            'metode_pembayaran' => 'Transfer bank',
            'tahap_pembayaran' => Pembayaran::SETTLEMENT_STAGE,
            'status_verifikasi' => 'Pending',
        ]);
        Storage::disk('local')->assertExists($payment->file_bukti_transfer);
        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.pembayaran.index', ['payment' => $payment->id_pembayaran]))
            ->assertOk()
            ->assertViewHas('selectedPayment', fn ($selected) => $selected->is($payment))
            ->assertViewHas('proof', fn ($proof) => $proof['is_image'] === true);
        $this->get(route('admin.pembayaran.proof', $payment))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->assertDatabaseHas('produk', [
            'id_produk' => $product->id_produk,
            'jumlah_stok' => 1,
        ]);
        $this->assertDatabaseHas('kuota_harian', [
            'tanggal' => now()->addDays(2)->toDateString(),
            'kuota_terpakai' => 1,
        ]);
    }

    public function test_cash_order_records_only_the_payment_method_until_the_store_receives_the_deposit(): void
    {
        $customProduct = $this->createProduct('Custom Bouquet', 45000, 'Custom', 0);

        $this->get(route('pelanggan.pesanan.create', $customProduct))
            ->assertOk()
            ->assertSee('Nominal buket custom (Rp)')
            ->assertSee('min="50000"', false)
            ->assertSee('Catatan buket custom (opsional)');

        $this->post(route('pelanggan.pesanan.store', $customProduct), $this->orderData([
            'metode_penyerahan' => 'ambil',
            'metode_pembayaran' => 'tunai',
            'jumlah' => 2,
            'budget_buket' => 75000,
            'catatan_pelanggan' => 'Bunga warna putih dan merah muda',
            'bukti_transfer' => null,
        ]))
            ->assertRedirect(route('pelanggan.pesanan.success', Pesanan::query()->firstOrFail()));

        $order = Pesanan::query()->firstOrFail();
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'lokasi_kirim' => 'Ambil di toko',
            'budget_buket' => '150000.00',
            'catatan_pelanggan' => 'Bunga warna putih dan merah muda',
            'total_pesanan' => '150000.00',
            'metode_pembayaran' => 'Tunai di toko',
            'stok_direservasi' => 0,
            'status_pembayaran' => 'Belum Dibayar',
        ]);
        $this->assertDatabaseHas('komposisi_buket', [
            'id_pesanan' => $order->id_pesanan,
            'jumlah' => 2,
            'alokasi_unit' => '75000.00',
            'subtotal' => '150000.00',
        ]);
        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseHas('produk', [
            'id_produk' => $customProduct->id_produk,
            'jumlah_stok' => 0,
        ]);
        $this->assertDatabaseHas('kuota_harian', [
            'tanggal' => now()->addDays(2)->toDateString(),
            'kuota_terpakai' => 0,
        ]);
        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee('Tunai di toko')
            ->assertSee('Belum Dibayar');
    }

    public function test_custom_bouquet_rejects_a_budget_below_fifty_thousand_rupiah(): void
    {
        $customProduct = $this->createProduct('Custom Bouquet', 50000, 'Custom', 0);

        $this->post(route('pelanggan.pesanan.store', $customProduct), $this->orderData([
            'metode_pembayaran' => 'tunai',
            'budget_buket' => 49999,
            'bukti_transfer' => null,
        ]))
            ->assertSessionHasErrors([
                'budget_buket' => 'Nominal buket custom minimal Rp50.000.',
            ]);

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_cash_delivery_order_keeps_shipping_outside_the_product_total_until_dp_is_received(): void
    {
        $product = $this->createProduct('Mawar Pink', 125000);

        $this->post(route('pelanggan.pesanan.store', $product), $this->orderData([
            'metode_penyerahan' => 'diantar',
            'metode_pembayaran' => 'tunai',
            'bukti_transfer' => null,
        ]))
            ->assertRedirect();

        $order = Pesanan::query()->firstOrFail();
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'lokasi_kirim' => 'Indramayu',
            'ongkir_doi' => 'Dikonfirmasi admin',
            'total_pesanan' => '125000.00',
            'metode_pembayaran' => 'Tunai di toko',
            'stok_direservasi' => 0,
            'status_pembayaran' => 'Belum Dibayar',
        ]);
        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseHas('produk', [
            'id_produk' => $product->id_produk,
            'jumlah_stok' => 3,
        ]);
        $this->assertDatabaseHas('kuota_harian', [
            'tanggal' => now()->addDays(2)->toDateString(),
            'kuota_terpakai' => 0,
        ]);
        $this->get(route('pelanggan.pesanan.success', $order))
            ->assertOk()
            ->assertSee('Ongkos kirim pihak ketiga dibayar terpisah');
    }

    public function test_guest_order_keeps_contact_snapshot_without_overwriting_an_existing_customer(): void
    {
        $originalPassword = Hash::make('original-password');
        Pelanggan::create([
            'nama_pelanggan' => 'Nama Akun',
            'email' => 'maya@example.test',
            'no_hp' => '080000000000',
            'alamat' => 'Alamat Akun',
            'password' => $originalPassword,
        ]);
        $product = $this->createProduct('Custom Bouquet', 50000, 'Custom', 0);

        $this->post(route('pelanggan.pesanan.store', $product), $this->orderData([
            'nama_pelanggan' => 'Maya Untuk Pesanan',
            'no_hp' => '081111111111',
            'alamat' => 'Alamat Pesanan',
            'metode_penyerahan' => 'ambil',
            'metode_pembayaran' => 'tunai',
            'budget_buket' => 50000,
            'bukti_transfer' => null,
        ]))->assertRedirect();

        $order = Pesanan::query()->firstOrFail();
        $this->assertDatabaseHas('pelanggan', [
            'email' => 'maya@example.test',
            'nama_pelanggan' => 'Nama Akun',
            'no_hp' => '080000000000',
            'alamat' => 'Alamat Akun',
            'password' => $originalPassword,
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'nama_pelanggan_snapshot' => 'Maya Untuk Pesanan',
            'email_pelanggan_snapshot' => 'maya@example.test',
            'no_hp_pelanggan_snapshot' => '081111111111',
            'alamat_pelanggan_snapshot' => 'Alamat Pesanan',
        ]);

        $this->actingAs($this->createAdmin(), 'admin')
            ->get(route('admin.pesanan.show', $order))
            ->assertOk()
            ->assertJsonPath('data.customer.name', 'Maya Untuk Pesanan')
            ->assertJsonPath('data.customer.phone', '081111111111')
            ->assertJsonPath('data.customer.address', 'Alamat Pesanan');
    }

    public function test_transfer_requires_a_valid_proof_before_reserving_stock(): void
    {
        $product = $this->createProduct('Mawar Pink', 125000);

        $this->post(route('pelanggan.pesanan.store', $product), $this->orderData([
            'bukti_transfer' => null,
        ]))
            ->assertSessionHasErrors('bukti_transfer');

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseHas('produk', [
            'id_produk' => $product->id_produk,
            'jumlah_stok' => 3,
        ]);
    }

    public function test_transfer_rejects_files_that_are_not_supported_proof_formats(): void
    {
        Storage::fake('local');
        $product = $this->createProduct('Mawar Pink', 125000);

        $this->post(route('pelanggan.pesanan.store', $product), $this->orderData([
            'bukti_transfer' => UploadedFile::fake()->create('bukti.txt', 10, 'text/plain'),
        ]))
            ->assertSessionHasErrors('bukti_transfer');

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseHas('produk', [
            'id_produk' => $product->id_produk,
            'jumlah_stok' => 3,
        ]);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_rejected_transfer_restores_reserved_stock(): void
    {
        Storage::fake('local');
        $product = $this->createProduct('Mawar Pink', 125000);

        $this->post(route('pelanggan.pesanan.store', $product), $this->orderData([
            'bukti_transfer' => UploadedFile::fake()->image('bukti.png'),
        ]))->assertRedirect();

        $payment = Pembayaran::query()->firstOrFail();
        $this->actingAs($this->createAdmin(), 'admin')
            ->post(route('admin.pembayaran.reject', $payment))
            ->assertRedirect(route('admin.pembayaran.index'));

        $this->assertDatabaseHas('produk', [
            'id_produk' => $product->id_produk,
            'jumlah_stok' => 3,
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $payment->id_pesanan,
            'status_pembayaran' => Pembayaran::REJECTED_STATUS,
        ]);
    }

    public function test_full_daily_quota_prevents_order_creation_and_stock_reservation(): void
    {
        Storage::fake('local');
        $deliveryAt = now()->addDays(2)->setTime(10, 0);
        $customer = Pelanggan::create([
            'nama_pelanggan' => 'Pelanggan Sebelumnya',
            'email' => 'sebelumnya@example.test',
            'no_hp' => '081234567890',
            'alamat' => 'Indramayu',
        ]);
        Pesanan::create([
            'id_pelanggan' => $customer->id_pelanggan,
            'jenis_pesanan' => 'Ready-stock',
            'tgl_waktu_delivery_pickup' => $deliveryAt,
            'lokasi_kirim' => 'Indramayu',
            'total_pesanan' => 100000,
            'status_pembayaran' => 'Pending',
            'status_pesanan' => 'Menunggu Konfirmasi',
        ]);
        KuotaHarian::create([
            'tanggal' => $deliveryAt->toDateString(),
            'max_kuota' => 1,
            'kuota_terpakai' => 1,
            'status_kuota' => 'Penuh',
        ]);
        $product = $this->createProduct('Mawar Pink', 125000);

        $this->post(route('pelanggan.pesanan.store', $product), $this->orderData([
            'tgl_waktu_delivery_pickup' => $deliveryAt->format('Y-m-d\TH:i'),
            'bukti_transfer' => UploadedFile::fake()->image('bukti.png'),
        ]))
            ->assertSessionHasErrors('tgl_waktu_delivery_pickup');

        $this->assertDatabaseCount('pesanan', 1);
        $this->assertDatabaseHas('produk', [
            'id_produk' => $product->id_produk,
            'jumlah_stok' => 3,
        ]);
    }

    private function orderData(array $overrides = []): array
    {
        return array_replace([
            'nama_pelanggan' => 'Maya Putri',
            'email' => 'maya@example.test',
            'no_hp' => '081234567890',
            'alamat' => 'Indramayu',
            'metode_penyerahan' => 'diantar',
            'metode_pembayaran' => 'transfer',
            'tgl_waktu_delivery_pickup' => now()->addDays(2)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'jumlah' => 1,
            'catatan_pelanggan' => null,
            'bukti_transfer' => UploadedFile::fake()->image('bukti.png'),
        ], $overrides);
    }

    private function createProduct(
        string $name,
        int $price,
        string $type = 'Ready-stock',
        int $stock = 3,
    ): Produk {
        return Produk::create([
            'nama_produk' => $name,
            'harga' => $price,
            'tipe_produk' => $type,
            'jumlah_stok' => $stock,
            'status_ketersediaan' => 'Tersedia',
        ]);
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'nama_admin' => 'Admin Test',
            'email' => 'admin@example.test',
            'password' => Hash::make('password'),
        ]);
    }
}
