<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KuotaHarian;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function notifications(): JsonResponse
    {
        $pendingPaymentStatuses = Pembayaran::PENDING_STATUSES;
        $awaitingOrderStatuses = ['Menunggu Konfirmasi'];

        $paymentCount = Pembayaran::query()
            ->whereIn('status_verifikasi', $pendingPaymentStatuses)
            ->count();
        $orderCount = Pesanan::query()
            ->whereIn('status_pesanan', $awaitingOrderStatuses)
            ->count();

        $paymentNotifications = Pembayaran::query()
            ->with('pesanan.pelanggan')
            ->whereIn('status_verifikasi', $pendingPaymentStatuses)
            ->orderByDesc('tgl_unggah')
            ->limit(10)
            ->get(['id_pembayaran', 'id_pesanan', 'tgl_unggah'])
            ->map(fn (Pembayaran $payment) => [
                'type' => 'Pembayaran',
                'title' => 'Bukti pembayaran menunggu verifikasi',
                'message' => 'Pesanan #'.$payment->id_pesanan.' · '.($payment->pesanan?->nama_pelanggan ?? 'Pelanggan'),
                'timestamp' => CarbonImmutable::parse($payment->tgl_unggah)->toIso8601String(),
                'sort' => CarbonImmutable::parse($payment->tgl_unggah)->timestamp,
                'url' => url('/admin/pembayaran'),
            ]);

        $orderNotifications = Pesanan::query()
            ->with('pelanggan:id_pelanggan,nama_pelanggan')
            ->whereIn('status_pesanan', $awaitingOrderStatuses)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['id_pesanan', 'id_pelanggan', 'nama_pelanggan_snapshot', 'created_at'])
            ->map(fn (Pesanan $order) => [
                'type' => 'Pesanan',
                'title' => 'Pesanan menunggu konfirmasi',
                'message' => 'Pesanan #'.$order->id_pesanan.' · '.($order->nama_pelanggan ?? 'Pelanggan'),
                'timestamp' => CarbonImmutable::parse($order->created_at)->toIso8601String(),
                'sort' => CarbonImmutable::parse($order->created_at)->timestamp,
                'url' => url('/admin/pesanan'),
            ]);

        $items = $paymentNotifications
            ->concat($orderNotifications)
            ->sortByDesc('sort')
            ->take(8)
            ->map(function (array $notification) {
                unset($notification['sort']);

                return $notification;
            })
            ->values();

        return response()->json([
            'total' => $paymentCount + $orderCount,
            'counts' => [
                'payments' => $paymentCount,
                'orders' => $orderCount,
            ],
            'items' => $items,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => 'required|string|min:2|max:100',
        ]);

        $term = trim($validated['q']);
        $pattern = "%{$term}%";

        $products = Produk::query()
            ->where(function (Builder $query) use ($pattern) {
                $query->where('nama_produk', 'like', $pattern)
                    ->orWhere('kategori', 'like', $pattern)
                    ->orWhere('tipe_produk', 'like', $pattern);
            })
            ->limit(5)
            ->get(['id_produk', 'nama_produk', 'kategori'])
            ->map(fn (Produk $product) => [
                'type' => 'Produk',
                'label' => $product->nama_produk,
                'detail' => $product->kategori ?: 'Katalog',
                'url' => url('/admin/katalog'),
            ]);

        $customers = Pelanggan::query()
            ->where(function (Builder $query) use ($pattern) {
                $query->where('nama_pelanggan', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhere('no_hp', 'like', $pattern);
            })
            ->limit(5)
            ->get(['id_pelanggan', 'nama_pelanggan'])
            ->map(fn (Pelanggan $customer) => [
                'type' => 'Pelanggan',
                'label' => $customer->nama_pelanggan,
                'detail' => 'Lihat pesanan pelanggan',
                'url' => url('/admin/pesanan'),
            ]);

        $orders = Pesanan::query()
            ->with('pelanggan:id_pelanggan,nama_pelanggan')
            ->where(function (Builder $query) use ($term, $pattern) {
                if (ctype_digit($term)) {
                    $query->where('id_pesanan', (int) $term);
                } else {
                    $query->where('jenis_pesanan', 'like', $pattern);
                }

                $query->orWhere('nama_pelanggan_snapshot', 'like', $pattern)
                    ->orWhere('email_pelanggan_snapshot', 'like', $pattern)
                    ->orWhere('no_hp_pelanggan_snapshot', 'like', $pattern)
                    ->orWhereHas('pelanggan', function (Builder $customerQuery) use ($pattern) {
                        $customerQuery->where('nama_pelanggan', 'like', $pattern);
                    });
            })
            ->limit(5)
            ->get([
                'id_pesanan',
                'id_pelanggan',
                'nama_pelanggan_snapshot',
                'email_pelanggan_snapshot',
                'no_hp_pelanggan_snapshot',
                'jenis_pesanan',
                'status_pesanan',
            ])
            ->map(fn (Pesanan $order) => [
                'type' => 'Pesanan',
                'label' => 'Pesanan #'.$order->id_pesanan,
                'detail' => trim(($order->nama_pelanggan ?? 'Pelanggan').' · '.$order->status_pesanan),
                'url' => url('/admin/pesanan'),
            ]);

        return response()->json($products->concat($customers)->concat($orders)->values());
    }

    public function data(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date_format:Y-m-d',
        ]);

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $validated['date']);
        $dateString = $date->format('Y-m-d');
        $monthStart = $date->startOfMonth();
        $monthEnd = $date->endOfMonth();
        $monthStartDateTime = $monthStart->format('Y-m-d 00:00:00');
        $monthEndDateTime = $monthEnd->format('Y-m-d 23:59:59');
        $scheduledOrders = Pesanan::query()
            ->countsTowardQuota()
            ->with('pelanggan:id_pelanggan,nama_pelanggan')
            ->whereDate('tgl_waktu_delivery_pickup', $dateString)
            ->orderBy('tgl_waktu_delivery_pickup')
            ->get([
                'id_pesanan',
                'id_pelanggan',
                'nama_pelanggan_snapshot',
                'jenis_pesanan',
                'tgl_waktu_delivery_pickup',
                'lokasi_kirim',
                'status_pesanan',
            ]);

        $quota = KuotaHarian::query()->find($dateString);
        $quotaLimit = (int) ($quota?->max_kuota ?? KuotaHarian::DEFAULT_MAX_KUOTA);
        $quotaUsed = $scheduledOrders->count();

        $pendingStatuses = Pembayaran::PENDING_STATUSES;
        $pendingPayments = Pembayaran::query()
            ->with('pesanan.pelanggan')
            ->whereIn('status_verifikasi', $pendingStatuses)
            ->orderByDesc('tgl_unggah')
            ->limit(5)
            ->get(['id_pembayaran', 'id_pesanan', 'jumlah_pada_bukti', 'tgl_unggah'])
            ->map(fn (Pembayaran $payment) => [
                'order' => '#'.$payment->id_pesanan,
                'customer' => $payment->pesanan?->nama_pelanggan ?? 'Pelanggan',
                'amount' => (float) $payment->jumlah_pada_bukti,
                'uploaded_at' => $payment->tgl_unggah,
            ]);

        $dailyOrderCounts = Pesanan::query()
            ->countsTowardQuota()
            ->whereBetween('tgl_waktu_delivery_pickup', [$monthStartDateTime, $monthEndDateTime])
            ->selectRaw('DATE(tgl_waktu_delivery_pickup) as day, COUNT(*) as total')
            ->groupByRaw('DATE(tgl_waktu_delivery_pickup)')
            ->pluck('total', 'day');

        $dailyQuotas = KuotaHarian::query()
            ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get(['tanggal', 'max_kuota'])
            ->mapWithKeys(fn (KuotaHarian $dailyQuota) => [
                $dailyQuota->tanggal => (int) $dailyQuota->max_kuota,
            ]);

        $ordersThisMonth = Pesanan::query()
            ->whereBetween('created_at', [$monthStartDateTime, $monthEndDateTime])
            ->count();

        $verifiedStatuses = ['Terverifikasi', 'Diterima', 'Disetujui', 'Verified', 'Approved'];
        $monthlyRevenue = Pembayaran::query()
            ->whereIn('status_verifikasi', $verifiedStatuses)
            ->whereBetween('tgl_unggah', [$monthStartDateTime, $monthEndDateTime])
            ->sum('jumlah_pada_bukti');

        return response()->json([
            'date' => $dateString,
            'stats' => [
                'orders_this_month' => $ordersThisMonth,
                'pending_payments' => Pembayaran::query()->whereIn('status_verifikasi', $pendingStatuses)->count(),
                'monthly_revenue' => (float) $monthlyRevenue,
            ],
            'quota' => [
                'used' => $quotaUsed,
                'limit' => $quotaLimit,
                'default_limit' => KuotaHarian::DEFAULT_MAX_KUOTA,
            ],
            'calendar' => [
                'orders' => $dailyOrderCounts,
                'quotas' => $dailyQuotas,
            ],
            'pending_payments' => $pendingPayments,
            'schedule' => $scheduledOrders->map(fn (Pesanan $order) => [
                'order' => '#'.$order->id_pesanan,
                'time' => CarbonImmutable::parse($order->tgl_waktu_delivery_pickup)->format('H:i'),
                'customer' => $order->nama_pelanggan ?? 'Pelanggan',
                'type' => $order->jenis_pesanan,
                'status' => $order->status_pesanan,
                'location' => $order->lokasi_kirim,
            ]),
        ]);
    }

    public function updateQuota(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'max_kuota' => 'required|integer|min:0|max:1000',
        ]);

        $date = $validated['date'];
        $maxQuota = (int) $validated['max_kuota'];

        $quota = DB::transaction(function () use ($date, $maxQuota) {
            $quota = KuotaHarian::query()->firstOrCreate(
                ['tanggal' => $date],
                [
                    'max_kuota' => KuotaHarian::DEFAULT_MAX_KUOTA,
                    'kuota_terpakai' => 0,
                    'status_kuota' => 'Tersedia',
                ]
            );

            $quota = KuotaHarian::query()
                ->where('tanggal', $date)
                ->lockForUpdate()
                ->firstOrFail();

            $usedQuota = Pesanan::query()
                ->countsTowardQuota()
                ->whereDate('tgl_waktu_delivery_pickup', $date)
                ->count();

            if ($maxQuota < $usedQuota) {
                throw ValidationException::withMessages([
                    'max_kuota' => "Kuota tidak boleh lebih kecil dari {$usedQuota} pesanan yang sudah terjadwal.",
                ]);
            }

            $quota->update([
                'max_kuota' => $maxQuota,
                'kuota_terpakai' => $usedQuota,
                'status_kuota' => $usedQuota >= $maxQuota ? 'Penuh' : 'Tersedia',
            ]);

            return $quota;
        });

        return response()->json([
            'message' => 'Kuota harian berhasil diperbarui.',
            'quota' => [
                'date' => $date,
                'used' => (int) $quota->kuota_terpakai,
                'limit' => (int) $quota->max_kuota,
                'remaining' => max(0, (int) $quota->max_kuota - (int) $quota->kuota_terpakai),
                'status' => $quota->status_kuota,
            ],
        ]);
    }
}
