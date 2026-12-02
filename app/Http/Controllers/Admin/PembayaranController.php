<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembayaranController extends Controller
{
    private const PROOF_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'payment' => ['nullable', 'integer', 'min:1'],
        ]);

        $payments = Pembayaran::query()
            ->with([
                'pesanan:id_pesanan,id_pelanggan,nama_pelanggan_snapshot,email_pelanggan_snapshot,no_hp_pelanggan_snapshot,alamat_pelanggan_snapshot,jenis_pesanan,budget_buket,tema_pilihan,tgl_waktu_delivery_pickup,lokasi_kirim,ongkir_doi,total_pesanan,status_pesanan,status_pembayaran',
                'pesanan.pelanggan:id_pelanggan,nama_pelanggan,email,no_hp',
            ])
            ->whereIn('status_verifikasi', Pembayaran::PENDING_STATUSES)
            ->orderByDesc('tgl_unggah')
            ->orderByDesc('id_pembayaran')
            ->get([
                'id_pembayaran',
                'id_pesanan',
                'metode_pembayaran',
                'jumlah_pada_bukti',
                'tgl_unggah',
                'file_bukti_transfer',
                'status_verifikasi',
            ]);

        $selectedPayment = isset($validated['payment'])
            ? $payments->firstWhere('id_pembayaran', (int) $validated['payment'])
            : null;
        $selectedPayment ??= $payments->first();
        $proof = $selectedPayment ? $this->proofDetails($selectedPayment) : null;
        $amountDue = $selectedPayment
            ? $this->amountDueCents($selectedPayment->pesanan) / 100
            : 0;

        return view('admin.pembayaran', [
            'payments' => $payments,
            'selectedPayment' => $selectedPayment,
            'proof' => $proof,
            'pendingCount' => $payments->count(),
            'amountDue' => $amountDue,
            'amountMatches' => $selectedPayment !== null
                && $this->amountsMatch($selectedPayment),
        ]);
    }

    public function proof(Pembayaran $pembayaran): StreamedResponse
    {
        $location = $this->availableProofLocation($pembayaran);
        $disk = Storage::disk($location['disk']);
        $mimeType = $disk->mimeType($location['path']);
        abort_unless(isset(self::PROOF_MIME_TYPES[$mimeType]), 404);

        $stream = $disk->readStream($location['path']);
        abort_unless(is_resource($stream), 404, 'Bukti pembayaran tidak dapat dibaca.');

        $filename = 'bukti-pembayaran-'.$pembayaran->id_pembayaran.'.'.self::PROOF_MIME_TYPES[$mimeType];

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function download(Pembayaran $pembayaran): StreamedResponse
    {
        $location = $this->availableProofLocation($pembayaran);
        $disk = Storage::disk($location['disk']);
        $mimeType = $disk->mimeType($location['path']);
        abort_unless(isset(self::PROOF_MIME_TYPES[$mimeType]), 404);

        return $disk->download(
            $location['path'],
            'bukti-pembayaran-'.$pembayaran->id_pembayaran.'.'.self::PROOF_MIME_TYPES[$mimeType],
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }

    public function approve(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $request->validate([
            'checks' => ['required', 'array'],
            'checks.amount' => ['required', 'accepted'],
            'checks.sender' => ['required', 'accepted'],
            'checks.bank' => ['required', 'accepted'],
        ], [
            'checks.amount.accepted' => 'Periksa kesesuaian nominal bukti sebelum menyetujui.',
            'checks.sender.accepted' => 'Periksa tanggal dan nama pengirim sebelum menyetujui.',
            'checks.bank.accepted' => 'Pastikan dana sudah masuk ke rekening toko sebelum menyetujui.',
        ]);

        $this->reviewPayment($pembayaran, Pembayaran::VERIFIED_STATUS);

        return $this->redirectToQueue('Pembayaran berhasil diverifikasi.');
    }

    public function reject(Pembayaran $pembayaran): RedirectResponse
    {
        $this->reviewPayment($pembayaran, Pembayaran::REJECTED_STATUS);

        return $this->redirectToQueue('Pembayaran ditolak.');
    }

    private function reviewPayment(Pembayaran $payment, string $status): void
    {
        DB::transaction(function () use ($payment, $status): void {
            $lockedPayment = Pembayaran::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedPayment->status_verifikasi, Pembayaran::PENDING_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini sudah pernah diproses.',
                ]);
            }

            $order = $lockedPayment->pesanan()
                ->lockForUpdate()
                ->firstOrFail();

            if ($status === Pembayaran::VERIFIED_STATUS && $this->proofDetails($lockedPayment) === null) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran tidak dapat disetujui sebelum bukti yang valid tersedia.',
                ]);
            }

            if ($status === Pembayaran::VERIFIED_STATUS && ! $this->amountsMatch($lockedPayment, $order)) {
                throw ValidationException::withMessages([
                    'checks.amount' => 'Nominal bukti harus sama dengan sisa tagihan sebelum pembayaran disetujui.',
                ]);
            }

            $lockedPayment->update([
                'status_verifikasi' => $status,
                'id_admin' => Auth::guard('admin')->id(),
            ]);
            $paidAmountCents = $this->paidAmountCents($order);
            $totalAmountCents = $this->amountInCents($order->total_pesanan);
            $order->update([
                'status_pembayaran' => $paidAmountCents >= $totalAmountCents
                    ? 'Lunas'
                    : ($paidAmountCents > 0
                        ? 'DP Dibayar'
                        : ($status === Pembayaran::VERIFIED_STATUS
                            ? 'Belum Dibayar'
                            : Pembayaran::REJECTED_STATUS)),
            ]);

            if ($status === Pembayaran::REJECTED_STATUS
                && $paidAmountCents === 0
                && $order->stok_direservasi) {
                $composition = $order->komposisiBuket()
                    ->whereNotNull('id_produk')
                    ->first();

                if ($composition !== null) {
                    $product = Produk::query()
                        ->whereKey($composition->id_produk)
                        ->lockForUpdate()
                        ->first();

                    if ($product !== null && Str::lower((string) $product->tipe_produk) !== 'custom') {
                        $product->increment('jumlah_stok', (int) $composition->jumlah);
                    }
                }

                $order->update(['stok_direservasi' => false]);
            }
        });
    }

    private function redirectToQueue(string $message): RedirectResponse
    {
        $nextPaymentId = Pembayaran::query()
            ->whereIn('status_verifikasi', Pembayaran::PENDING_STATUSES)
            ->orderByDesc('tgl_unggah')
            ->value('id_pembayaran');

        $query = $nextPaymentId ? ['payment' => $nextPaymentId] : [];

        return redirect()
            ->route('admin.pembayaran.index', $query)
            ->with('success', $message);
    }

    private function amountsMatch(Pembayaran $payment, ?Pesanan $order = null): bool
    {
        $order ??= $payment->pesanan;
        if ($order === null) {
            return false;
        }

        return $this->amountInCents($payment->jumlah_pada_bukti) === $this->amountDueCents($order);
    }

    private function amountDueCents(Pesanan $order): int
    {
        return max(0, $this->amountInCents($order->total_pesanan) - $this->paidAmountCents($order));
    }

    private function paidAmountCents(Pesanan $order): int
    {
        $amount = $order->pembayaran()
            ->whereIn('status_verifikasi', Pembayaran::RECEIVED_STATUSES)
            ->sum('jumlah_pada_bukti');

        return $this->amountInCents($amount);
    }

    private function amountInCents(float|int|string|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function proofDetails(Pembayaran $payment): ?array
    {
        $location = $this->proofLocation($payment);
        if ($location === null) {
            return null;
        }

        $mimeType = Storage::disk($location['disk'])->mimeType($location['path']);
        if (! isset(self::PROOF_MIME_TYPES[$mimeType])) {
            return null;
        }

        return [
            'url' => route('admin.pembayaran.proof', $payment),
            'download_url' => route('admin.pembayaran.download', $payment),
            'is_image' => str_starts_with($mimeType, 'image/'),
            'is_pdf' => $mimeType === 'application/pdf',
        ];
    }

    /**
     * @return array{disk: string, path: string}
     */
    private function availableProofLocation(Pembayaran $payment): array
    {
        $location = $this->proofLocation($payment);
        abort_if($location === null, 404, 'Bukti pembayaran tidak ditemukan.');

        return $location;
    }

    /**
     * @return array{disk: string, path: string}|null
     */
    private function proofLocation(Pembayaran $payment): ?array
    {
        $path = $this->safeProofPath($payment);
        if ($path === null) {
            return null;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return ['disk' => $disk, 'path' => $path];
            }
        }

        return null;
    }

    private function safeProofPath(Pembayaran $payment): ?string
    {
        $path = trim((string) $payment->file_bukti_transfer);

        if ($path === ''
            || str_starts_with($path, '/')
            || str_contains($path, '\\')
            || in_array('..', explode('/', $path), true)) {
            return null;
        }

        return $path;
    }
}
