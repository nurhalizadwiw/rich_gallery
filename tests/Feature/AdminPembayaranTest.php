<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPembayaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_queue_shows_pending_records_and_selected_receipt(): void
    {
        $this->actingAsAdmin();
        Storage::fake('public');

        [$payment, $order] = $this->createPayment('Maya Putri', 'Pending', 315000, 315000, 'payments/maya.pdf');
        Storage::disk('public')->put('payments/maya.pdf', '%PDF-1.4 receipt');

        $this->get('/admin/pembayaran')
            ->assertOk()
            ->assertSee('RG-'.str_pad((string) $order->id_pesanan, 4, '0', STR_PAD_LEFT))
            ->assertSee('Maya Putri')
            ->assertSee('1 bukti menunggu')
            ->assertSee(route('admin.pembayaran.proof', $payment))
            ->assertViewHas('selectedPayment', fn ($selected) => $selected->is($payment))
            ->assertViewHas('proof', fn ($proof) => $proof['is_pdf'] === true);
    }

    public function test_admin_can_preview_and_download_a_valid_receipt(): void
    {
        $this->actingAsAdmin();
        Storage::fake('public');
        Storage::disk('public')->put('payments/receipt.pdf', '%PDF-1.4 receipt content');
        [$payment] = $this->createPayment('Maya Putri', 'Pending', 315000, 315000, 'payments/receipt.pdf');

        $response = $this->get(route('admin.pembayaran.proof', $payment));
        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertStreamedContent('%PDF-1.4 receipt content');

        $this->get(route('admin.pembayaran.download', $payment))
            ->assertOk()
            ->assertDownload('bukti-pembayaran-'.$payment->id_pembayaran.'.pdf');
    }

    public function test_approval_requires_all_checks_a_matching_amount_and_a_valid_receipt(): void
    {
        $this->actingAsAdmin();
        Storage::fake('public');
        [$payment, $order] = $this->createPayment('Maya Putri', 'Pending', 315000, 315000, 'payments/receipt.pdf');
        Storage::disk('public')->put('payments/receipt.pdf', '%PDF-1.4 receipt');

        $this->post(route('admin.pembayaran.approve', $payment), [
            'checks' => [
                'amount' => '1',
                'sender' => '1',
            ],
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('checks.bank');

        $this->assertDatabaseHas('pembayaran', [
            'id_pembayaran' => $payment->id_pembayaran,
            'status_verifikasi' => 'Pending',
        ]);

        $this->post(route('admin.pembayaran.approve', $payment), [
            'checks' => [
                'amount' => '1',
                'sender' => '1',
                'bank' => '1',
            ],
        ])
            ->assertRedirect(route('admin.pembayaran.index'))
            ->assertSessionHas('success', 'Pembayaran berhasil diverifikasi.');

        $this->assertDatabaseHas('pembayaran', [
            'id_pembayaran' => $payment->id_pembayaran,
            'status_verifikasi' => Pembayaran::VERIFIED_STATUS,
            'id_admin' => auth('admin')->id(),
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'status_pembayaran' => 'Lunas',
        ]);
    }

    public function test_approval_is_rejected_when_the_proof_amount_does_not_match_the_order(): void
    {
        $this->actingAsAdmin();
        Storage::fake('public');
        Storage::disk('public')->put('payments/receipt.pdf', '%PDF-1.4 receipt');
        [$payment, $order] = $this->createPayment('Maya Putri', 'Pending', 300000, 315000, 'payments/receipt.pdf');

        $this->post(route('admin.pembayaran.approve', $payment), [
            'checks' => [
                'amount' => '1',
                'sender' => '1',
                'bank' => '1',
            ],
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('checks.amount');

        $this->assertDatabaseHas('pembayaran', [
            'id_pembayaran' => $payment->id_pembayaran,
            'status_verifikasi' => 'Pending',
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'status_pembayaran' => 'Pending',
        ]);
    }

    public function test_rejection_updates_payment_and_order_and_removes_it_from_queue(): void
    {
        $this->actingAsAdmin();
        [$payment, $order] = $this->createPayment('Maya Putri', 'Pending', 315000, 315000);

        $this->post(route('admin.pembayaran.reject', $payment))
            ->assertRedirect(route('admin.pembayaran.index'))
            ->assertSessionHas('success', 'Pembayaran ditolak.');

        $this->assertDatabaseHas('pembayaran', [
            'id_pembayaran' => $payment->id_pembayaran,
            'status_verifikasi' => Pembayaran::REJECTED_STATUS,
        ]);
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $order->id_pesanan,
            'status_pembayaran' => Pembayaran::REJECTED_STATUS,
        ]);
        $this->get('/admin/pembayaran')
            ->assertOk()
            ->assertSee('0 bukti menunggu')
            ->assertSee('Belum ada pembayaran untuk diperiksa');
    }

    private function createPayment(
        string $customerName,
        string $verificationStatus,
        int $amount,
        int $orderTotal,
        ?string $proofPath = null,
    ): array {
        $customer = Pelanggan::create([
            'nama_pelanggan' => $customerName,
            'email' => uniqid('customer-', true).'@example.test',
            'no_hp' => '081234567890',
            'alamat' => 'Indramayu',
            'password' => 'unused',
        ]);

        $order = Pesanan::create([
            'id_pelanggan' => $customer->id_pelanggan,
            'jenis_pesanan' => 'Custom',
            'budget_buket' => $orderTotal,
            'tgl_waktu_delivery_pickup' => now()->addDay(),
            'lokasi_kirim' => 'Indramayu',
            'total_pesanan' => $orderTotal,
            'status_pembayaran' => 'Pending',
            'status_pesanan' => 'Menunggu Konfirmasi',
        ]);

        $payment = Pembayaran::create([
            'id_pesanan' => $order->id_pesanan,
            'metode_pembayaran' => 'Transfer bank',
            'jumlah_pada_bukti' => $amount,
            'tgl_unggah' => now(),
            'file_bukti_transfer' => $proofPath,
            'status_verifikasi' => $verificationStatus,
        ]);

        return [$payment, $order];
    }

    private function actingAsAdmin(): void
    {
        $admin = Admin::create([
            'nama_admin' => 'Admin Test',
            'email' => uniqid('admin-', true).'@example.test',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin');
    }
}
