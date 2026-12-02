<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\KuotaHarian;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_data_uses_requested_date_and_database_records(): void
    {
        $this->actingAsAdmin();

        $customer = Pelanggan::create([
            'nama_pelanggan' => 'Maya Putri',
            'email' => 'maya@example.test',
            'no_hp' => '081234567890',
            'alamat' => 'Indramayu',
            'password' => 'unused',
        ]);

        $order = Pesanan::create([
            'id_pelanggan' => $customer->id_pelanggan,
            'jenis_pesanan' => 'Custom',
            'tgl_waktu_delivery_pickup' => '2026-11-22 10:30:00',
            'lokasi_kirim' => 'Indramayu',
            'total_pesanan' => 150000,
            'status_pembayaran' => 'Pending',
            'status_pesanan' => 'Menunggu Konfirmasi',
        ]);

        KuotaHarian::create([
            'tanggal' => '2026-11-22',
            'max_kuota' => 12,
            'kuota_terpakai' => 1,
            'status_kuota' => 'Tersedia',
        ]);

        Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'metode_pembayaran' => 'Transfer',
            'jumlah_pada_bukti' => 150000,
            'tgl_unggah' => '2026-11-22 09:00:00',
            'status_verifikasi' => 'Pending',
        ]);

        $this->getJson('/admin/dashboard/data?date=2026-11-22')
            ->assertOk()
            ->assertJsonPath('date', '2026-11-22')
            ->assertJsonPath('stats.pending_payments', 1)
            ->assertJsonPath('quota.used', 1)
            ->assertJsonPath('schedule.0.customer', 'Maya Putri')
            ->assertJsonPath('schedule.0.time', '10:30');
    }

    public function test_admin_search_returns_matching_products_customers_and_orders(): void
    {
        $this->actingAsAdmin();

        $customer = Pelanggan::create([
            'nama_pelanggan' => 'Maya Putri',
            'email' => 'maya@example.test',
            'no_hp' => '081234567890',
            'alamat' => 'Indramayu',
            'password' => 'unused',
        ]);

        Produk::create([
            'nama_produk' => 'Mawar Pink',
            'harga' => 125000,
            'tipe_produk' => 'Ready Stock',
            'jumlah_stok' => 4,
        ]);

        Pesanan::create([
            'id_pelanggan' => $customer->id_pelanggan,
            'jenis_pesanan' => 'Custom',
            'tgl_waktu_delivery_pickup' => '2026-11-22 10:30:00',
            'lokasi_kirim' => 'Indramayu',
            'total_pesanan' => 150000,
            'status_pembayaran' => 'Pending',
            'status_pesanan' => 'Menunggu Konfirmasi',
        ]);

        $this->getJson('/admin/search?q=Mawar')
            ->assertOk()
            ->assertJsonFragment(['type' => 'Produk', 'label' => 'Mawar Pink']);

        $this->getJson('/admin/search?q=Maya')
            ->assertOk()
            ->assertJsonFragment(['type' => 'Pelanggan', 'label' => 'Maya Putri'])
            ->assertJsonFragment(['type' => 'Pesanan', 'label' => 'Pesanan #1']);
    }

    public function test_admin_can_update_quota_for_a_selected_date(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/admin/dashboard/quota', [
            'date' => '2026-11-23',
            'max_kuota' => 6,
        ])
            ->assertOk()
            ->assertJsonPath('quota.date', '2026-11-23')
            ->assertJsonPath('quota.used', 0)
            ->assertJsonPath('quota.limit', 6)
            ->assertJsonPath('quota.remaining', 6);

        $this->assertDatabaseHas('kuota_harian', [
            'tanggal' => '2026-11-23',
            'max_kuota' => 6,
            'status_kuota' => 'Tersedia',
        ]);

        $this->getJson('/admin/dashboard/data?date=2026-11-23')
            ->assertOk()
            ->assertJsonPath('quota.limit', 6);
    }

    public function test_quota_cannot_be_reduced_below_scheduled_orders(): void
    {
        $this->actingAsAdmin();

        $customer = Pelanggan::create([
            'nama_pelanggan' => 'Maya Putri',
            'email' => 'maya@example.test',
            'no_hp' => '081234567890',
            'alamat' => 'Indramayu',
            'password' => 'unused',
        ]);

        Pesanan::create([
            'id_pelanggan' => $customer->id_pelanggan,
            'jenis_pesanan' => 'Custom',
            'tgl_waktu_delivery_pickup' => '2026-11-23 10:30:00',
            'lokasi_kirim' => 'Indramayu',
            'total_pesanan' => 150000,
            'status_pembayaran' => 'Pending',
            'status_pesanan' => 'Menunggu Konfirmasi',
        ]);

        KuotaHarian::create([
            'tanggal' => '2026-11-23',
            'max_kuota' => 3,
            'kuota_terpakai' => 1,
            'status_kuota' => 'Tersedia',
        ]);

        $this->putJson('/admin/dashboard/quota', [
            'date' => '2026-11-23',
            'max_kuota' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('max_kuota')
            ->assertJsonPath('errors.max_kuota.0', 'Kuota tidak boleh lebih kecil dari 1 pesanan yang sudah terjadwal.');

        $this->assertDatabaseHas('kuota_harian', [
            'tanggal' => '2026-11-23',
            'max_kuota' => 3,
        ]);
    }

    public function test_order_creation_respects_and_updates_daily_quota(): void
    {
        $this->actingAsAdmin();

        $customer = Pelanggan::create([
            'nama_pelanggan' => 'Maya Putri',
            'email' => 'maya@example.test',
            'no_hp' => '081234567890',
            'alamat' => 'Indramayu',
            'password' => 'unused',
        ]);

        KuotaHarian::create([
            'tanggal' => '2026-11-23',
            'max_kuota' => 0,
            'kuota_terpakai' => 0,
            'status_kuota' => 'Penuh',
        ]);

        $order = [
            'id_pelanggan' => $customer->id_pelanggan,
            'jenis_pesanan' => 'Custom',
            'tgl_waktu_delivery_pickup' => '2026-11-23 10:30:00',
            'lokasi_kirim' => 'Indramayu',
            'total_pesanan' => 150000,
        ];

        $this->postJson('/api/pesanan', $order)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tgl_waktu_delivery_pickup');

        $this->putJson('/admin/dashboard/quota', [
            'date' => '2026-11-23',
            'max_kuota' => 1,
        ])->assertOk();

        $this->postJson('/api/pesanan', $order)->assertCreated();

        $this->assertDatabaseHas('kuota_harian', [
            'tanggal' => '2026-11-23',
            'max_kuota' => 1,
            'kuota_terpakai' => 1,
            'status_kuota' => 'Penuh',
        ]);
    }

    public function test_notifications_include_unresolved_payments_and_orders(): void
    {
        $this->actingAsAdmin();

        $customer = Pelanggan::create([
            'nama_pelanggan' => 'Maya Putri',
            'email' => 'maya@example.test',
            'no_hp' => '081234567890',
            'alamat' => 'Indramayu',
            'password' => 'unused',
        ]);

        $order = Pesanan::create([
            'id_pelanggan' => $customer->id_pelanggan,
            'jenis_pesanan' => 'Custom',
            'tgl_waktu_delivery_pickup' => '2026-11-23 10:30:00',
            'lokasi_kirim' => 'Indramayu',
            'total_pesanan' => 150000,
            'status_pembayaran' => 'Pending',
            'status_pesanan' => 'Menunggu Konfirmasi',
        ]);

        Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'metode_pembayaran' => 'Transfer',
            'jumlah_pada_bukti' => 150000,
            'tgl_unggah' => '2026-11-22 09:00:00',
            'status_verifikasi' => 'Pending',
        ]);

        $this->getJson('/admin/notifications')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('counts.payments', 1)
            ->assertJsonPath('counts.orders', 1)
            ->assertJsonFragment([
                'type' => 'Pembayaran',
                'title' => 'Bukti pembayaran menunggu verifikasi',
            ])
            ->assertJsonFragment([
                'type' => 'Pesanan',
                'title' => 'Pesanan menunggu konfirmasi',
            ]);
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
