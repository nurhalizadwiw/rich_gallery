<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\KomposisiBuket;
use App\Models\KuotaHarian;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class PesananController extends Controller
{
    public function create(Produk $produk): View
    {
        abort_unless($this->isAvailable($produk), 404);

        return view('pelanggan.pesanan', [
            'produk' => $produk,
            'harga' => $this->unitPrice($produk),
            'isCustom' => $this->isCustom($produk),
        ]);
    }

    public function quotaDates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = $validated['month'] ?? now()->format('Y-m');
        $start = CarbonImmutable::createFromFormat('!Y-m', $month)->startOfMonth();
        $end = $start->endOfMonth();

        $bookedCounts = Pesanan::query()
            ->countsTowardQuota()
            ->whereBetween('tgl_waktu_delivery_pickup', [
                $start->format('Y-m-d 00:00:00'),
                $end->format('Y-m-d 23:59:59'),
            ])
            ->selectRaw('DATE(tgl_waktu_delivery_pickup) as day, COUNT(*) as total')
            ->groupByRaw('DATE(tgl_waktu_delivery_pickup)')
            ->pluck('total', 'day');

        $quotas = KuotaHarian::query()
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy('tanggal');

        $dates = [];
        for ($cursor = $start; $cursor <= $end; $cursor = $cursor->addDay()) {
            $key = $cursor->toDateString();
            $used = (int) ($bookedCounts[$key] ?? 0);
            $record = $quotas->get($key);
            $limit = (int) ($record?->max_kuota ?? KuotaHarian::DEFAULT_MAX_KUOTA);
            $isFull = ($record?->status_kuota === 'Penuh') || ($used >= $limit);

            $dates[$key] = [
                'date' => $key,
                'used' => $used,
                'limit' => $limit,
                'remaining' => max(0, $limit - $used),
                'is_full' => $isFull,
            ];
        }

        return response()->json(['dates' => $dates]);
    }

    public function store(Request $request, Produk $produk): RedirectResponse
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'no_hp' => ['required', 'string', 'max:30'],
            'alamat' => ['required', 'string', 'max:255'],
            'metode_penyerahan' => ['required', 'in:diantar,ambil'],
            'metode_pembayaran' => ['required', 'in:transfer,tunai'],
            'tgl_waktu_delivery_pickup' => ['required', 'date', 'after:now'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100'],
            'budget_buket' => [
                Rule::when($this->isCustom($produk), [
                    'required',
                    'integer',
                    'min:50000',
                    'max:9999999999',
                ], ['prohibited']),
            ],
            'catatan_pelanggan' => ['nullable', 'string', 'max:1000'],
            'bukti_transfer' => [
                'nullable',
                'required_if:metode_pembayaran,transfer',
                'prohibited_if:metode_pembayaran,tunai',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'extensions:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
        ], [
            'metode_pembayaran.in' => 'Pilih transfer atau DP tunai di toko.',
            'budget_buket.required' => 'Tentukan nominal buket custom.',
            'budget_buket.min' => 'Nominal buket custom minimal Rp50.000.',
            'budget_buket.max' => 'Nominal buket custom melebihi batas yang dapat diproses.',
            'bukti_transfer.required_if' => 'Unggah bukti transfer untuk melanjutkan pesanan.',
            'bukti_transfer.mimes' => 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.',
            'bukti_transfer.extensions' => 'Bukti harus menggunakan ekstensi JPG, PNG, WEBP, atau PDF.',
            'bukti_transfer.max' => 'Ukuran bukti transfer maksimal 5 MB.',
        ]);

        $proofPath = null;
        if ($validated['metode_pembayaran'] === 'transfer') {
            $proofPath = $request->file('bukti_transfer')->store('bukti-transfer', 'local');
            if (! is_string($proofPath)) {
                throw new RuntimeException('Bukti transfer gagal disimpan.');
            }
        }

        $order = null;

        try {
            $order = DB::transaction(function () use ($validated, $produk, $proofPath): Pesanan {
                $lockedProduct = Produk::query()
                    ->whereKey($produk->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $this->isAvailable($lockedProduct)) {
                    throw ValidationException::withMessages([
                        'produk' => 'Produk sudah tidak tersedia.',
                    ]);
                }

                $quantity = (int) $validated['jumlah'];
                $isCustom = $this->isCustom($lockedProduct);
                if (! $isCustom && $lockedProduct->jumlah_stok < $quantity) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Stok produk tidak mencukupi. Silakan pilih jumlah lain.',
                    ]);
                }

                $unitPriceCents = $isCustom
                    ? (int) $validated['budget_buket'] * 100
                    : $this->unitPriceCents($lockedProduct);
                $totalCents = $unitPriceCents * $quantity;
                if ($totalCents > 999999999999) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Total pesanan melebihi batas yang dapat diproses.',
                    ]);
                }

                $total = number_format($totalCents / 100, 2, '.', '');
                $deliveryAt = CarbonImmutable::parse($validated['tgl_waktu_delivery_pickup']);
                $date = $deliveryAt->toDateString();

                KuotaHarian::query()->firstOrCreate(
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
                    ->lockForUpdate()
                    ->count();

                if ($quota->status_kuota === 'Penuh' || $usedQuota >= $quota->max_kuota) {
                    throw ValidationException::withMessages([
                        'tgl_waktu_delivery_pickup' => 'Kuota pesanan pada tanggal tersebut sudah penuh. Silakan pilih tanggal lain.',
                    ]);
                }

                $customer = Pelanggan::query()->firstOrCreate(
                    ['email' => $validated['email']],
                    [
                        'nama_pelanggan' => trim($validated['nama_pelanggan']),
                        'no_hp' => trim($validated['no_hp']),
                        'alamat' => trim($validated['alamat']),
                    ]
                );

                $order = Pesanan::query()->create([
                    'id_pelanggan' => $customer->id_pelanggan,
                    'nama_pelanggan_snapshot' => trim($validated['nama_pelanggan']),
                    'email_pelanggan_snapshot' => trim($validated['email']),
                    'no_hp_pelanggan_snapshot' => trim($validated['no_hp']),
                    'alamat_pelanggan_snapshot' => trim($validated['alamat']),
                    'jenis_pesanan' => $lockedProduct->tipe_produk,
                    'budget_buket' => $isCustom ? $total : null,
                    'catatan_pelanggan' => $validated['catatan_pelanggan'] ?? null,
                    'tgl_waktu_delivery_pickup' => $deliveryAt->format('Y-m-d H:i:s'),
                    'lokasi_kirim' => $validated['metode_penyerahan'] === 'ambil'
                        ? 'Ambil di toko'
                        : trim($validated['alamat']),
                    'ongkir_doi' => $validated['metode_penyerahan'] === 'diantar'
                        ? 'Dikonfirmasi admin'
                        : '0',
                    'total_pesanan' => $total,
                    'metode_pembayaran' => $validated['metode_pembayaran'] === 'transfer'
                        ? 'Transfer bank'
                        : 'Tunai di toko',
                    'stok_direservasi' => $validated['metode_pembayaran'] === 'transfer',
                    'status_pembayaran' => $validated['metode_pembayaran'] === 'transfer'
                        ? 'Pending'
                        : 'Belum Dibayar',
                    'status_pesanan' => 'Menunggu Konfirmasi',
                ]);

                KomposisiBuket::query()->create([
                    'id_pesanan' => $order->id_pesanan,
                    'id_produk' => $lockedProduct->id_produk,
                    'jenis_bunga_material' => $lockedProduct->nama_produk,
                    'jumlah' => $quantity,
                    'alokasi_unit' => number_format($unitPriceCents / 100, 2, '.', ''),
                    'subtotal' => $total,
                ]);

                if ($validated['metode_pembayaran'] === 'transfer') {
                    Pembayaran::query()->create([
                        'id_pesanan' => $order->id_pesanan,
                        'metode_pembayaran' => 'Transfer bank',
                        'tahap_pembayaran' => Pembayaran::SETTLEMENT_STAGE,
                        'jumlah_pada_bukti' => $total,
                        'tgl_unggah' => now(),
                        'file_bukti_transfer' => $proofPath,
                        'status_verifikasi' => 'Pending',
                    ]);
                }

                if (! $isCustom && $validated['metode_pembayaran'] === 'transfer') {
                    $lockedProduct->decrement('jumlah_stok', $quantity);
                }

                $actualUsedQuota = Pesanan::query()
                    ->countsTowardQuota()
                    ->whereDate('tgl_waktu_delivery_pickup', $date)
                    ->count();

                $quota->update([
                    'kuota_terpakai' => $actualUsedQuota,
                    'status_kuota' => $actualUsedQuota >= $quota->max_kuota ? 'Penuh' : 'Tersedia',
                ]);

                return $order;
            });
        } finally {
            if ($order === null && $proofPath !== null) {
                Storage::disk('local')->delete($proofPath);
            }
        }

        $request->session()->put('pelanggan.latest_order_id', $order->id_pesanan);

        return redirect()->route('pelanggan.pesanan.success', $order);
    }

    public function success(Request $request, Pesanan $pesanan): View
    {
        abort_unless((int) $request->session()->get('pelanggan.latest_order_id') === $pesanan->id_pesanan, 404);

        $pesanan->load(['komposisiBuket', 'pembayaran']);

        return view('pelanggan.pesanan-berhasil', [
            'pesanan' => $pesanan,
        ]);
    }

    private function isAvailable(Produk $produk): bool
    {
        return Str::lower((string) $produk->status_ketersediaan) === 'tersedia'
            && ($this->isCustom($produk) || $produk->jumlah_stok > 0);
    }

    private function isCustom(Produk $produk): bool
    {
        return Str::lower((string) $produk->tipe_produk) === 'custom';
    }

    private function unitPrice(Produk $produk): int
    {
        return (int) round($this->unitPriceCents($produk) / 100);
    }

    private function unitPriceCents(Produk $produk): int
    {
        $priceCents = (int) round((float) $produk->harga * 100);

        return $this->isCustom($produk) ? max(5000000, $priceCents) : $priceCents;
    }
}