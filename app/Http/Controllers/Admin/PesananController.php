<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KomposisiBuket;
use App\Models\KuotaHarian;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PesananController extends Controller
{
    private const EDITABLE_ORDER_STATUSES = [
        'Menunggu Konfirmasi',
        'Diproses/Dibuat',
        'Siap Dikirim / Siap Diambil',
        'Siap Dikirim',
        'Selesai',
    ];

    private const ORDER_STATUSES = [
        'waiting' => ['Menunggu Konfirmasi'],
        'processing' => ['Diproses', 'Dibuat', 'Diproses/Dibuat'],
        'ready' => ['Siap Dikirim', 'Siap dikirim'],
        'completed' => ['Selesai'],
    ];

    private const PENDING_PAYMENT_STATUSES = ['Pending', 'Menunggu Verifikasi', 'Perlu Verifikasi'];

    private const PAID_STATUSES = ['Lunas', 'Terverifikasi', 'Disetujui', 'Verified', 'Approved'];

    private const REJECTED_PAYMENT_STATUSES = ['Ditolak', 'Gagal', 'Rejected', 'Failed'];

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $counts = [
            'all' => Pesanan::query()->count(),
            'waiting' => Pesanan::query()->whereIn('status_pesanan', self::ORDER_STATUSES['waiting'])->count(),
            'processing' => Pesanan::query()->whereIn('status_pesanan', self::ORDER_STATUSES['processing'])->count(),
            'ready' => Pesanan::query()->whereIn('status_pesanan', self::ORDER_STATUSES['ready'])->count(),
            'completed' => Pesanan::query()->whereIn('status_pesanan', self::ORDER_STATUSES['completed'])->count(),
        ];

        $orders = $this->filteredOrders($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id_pesanan')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pesanan', compact('counts', 'filters', 'orders'));
    }

    public function export(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $filename = 'pesanan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat membuat file ekspor pesanan.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'ID Pesanan',
                'Pelanggan',
                'Email',
                'No. HP',
                'Jenis Pesanan',
                'Budget Buket',
                'Tema',
                'Tanggal Delivery/Pickup',
                'Lokasi',
                'Ongkir',
                'Total Pesanan',
                'Status Pembayaran',
                'Status Pesanan',
            ]);

            $this->filteredOrders($filters)
                ->orderBy('id_pesanan')
                ->chunkById(500, function ($orders) use ($output): void {
                    foreach ($orders as $order) {
                        fputcsv($output, [
                            $this->orderCode($order),
                            $order->nama_pelanggan,
                            $order->email_pelanggan,
                            $order->no_hp_pelanggan,
                            $order->jenis_pesanan,
                            $order->budget_buket,
                            $order->tema_pilihan,
                            $order->tgl_waktu_delivery_pickup,
                            $order->lokasi_kirim,
                            $order->ongkir_doi,
                            $order->total_pesanan,
                            $this->paymentStatus($order),
                            $order->status_pesanan,
                        ]);
                    }
                }, 'id_pesanan');

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Pesanan $pesanan): JsonResponse
    {
        $pesanan->load([
            'pelanggan:id_pelanggan,nama_pelanggan,email,no_hp,alamat',
            'pembayaran:id_pembayaran,id_pesanan,metode_pembayaran,tahap_pembayaran,jumlah_pada_bukti,tgl_unggah,file_bukti_transfer,status_verifikasi',
            'pembayaran.admin:id_admin,nama_admin',
            'komposisiBuket:id_komposisi,id_pesanan,jenis_bunga_material,jumlah,alokasi_unit,subtotal',
        ]);

        $paidAmountCents = $this->paidAmountCents($pesanan);
        $totalAmountCents = $this->amountInCents($pesanan->total_pesanan);
        $depositAmountCents = intdiv($totalAmountCents + 1, 2);
        $paymentMethod = $this->paymentMethod($pesanan);
        $isCashOrder = $this->isCashOrder($pesanan);
        $isCancelled = in_array($pesanan->status_pesanan, Pesanan::CANCELLED_STATUSES, true);

        return response()->json([
            'data' => [
                'id' => $pesanan->id_pesanan,
                'code' => $this->orderCode($pesanan),
                'type' => $pesanan->jenis_pesanan,
                'is_custom' => Str::contains(Str::lower($pesanan->jenis_pesanan), 'custom'),
                'is_delivery' => Str::lower(trim($pesanan->lokasi_kirim)) !== 'ambil di toko',
                'status' => $pesanan->status_pesanan,
                'payment_status' => $this->paymentStatus($pesanan),
                'budget' => (float) $pesanan->budget_buket,
                'theme' => $pesanan->tema_pilihan,
                'notes' => $pesanan->catatan_pelanggan,
                'delivery_at' => $pesanan->tgl_waktu_delivery_pickup,
                'location' => $pesanan->lokasi_kirim,
                'shipping' => $pesanan->ongkir_doi,
                'total' => (float) $pesanan->total_pesanan,
                'payment' => [
                    'method' => $paymentMethod,
                    'amount' => $paidAmountCents / 100,
                    'balance' => max(0, $totalAmountCents - $paidAmountCents) / 100,
                    'deposit_amount' => $depositAmountCents / 100,
                    'is_cash' => $isCashOrder,
                    'can_record_deposit' => $isCashOrder && $paidAmountCents === 0 && ! $isCancelled,
                    'can_record_settlement' => $isCashOrder
                        && $paidAmountCents >= $depositAmountCents
                        && $paidAmountCents < $totalAmountCents
                        && ! $isCancelled,
                    'history' => $pesanan->pembayaran
                        ->sortBy('id_pembayaran')
                        ->whereIn('status_verifikasi', array_merge(
                            Pembayaran::PENDING_STATUSES,
                            Pembayaran::RECEIVED_STATUSES,
                            [Pembayaran::REJECTED_STATUS],
                        ))
                        ->map(fn (Pembayaran $payment) => [
                            'stage' => $payment->tahap_pembayaran,
                            'method' => $payment->metode_pembayaran,
                            'amount' => (float) $payment->jumlah_pada_bukti,
                            'status' => $payment->status_verifikasi,
                            'recorded_at' => $payment->tgl_unggah,
                            'recorded_by' => $payment->admin?->nama_admin,
                        ])
                        ->values(),
                ],
                'customer' => [
                    'name' => $pesanan->nama_pelanggan,
                    'email' => $pesanan->email_pelanggan,
                    'phone' => $pesanan->no_hp_pelanggan,
                    'address' => $pesanan->alamat_pelanggan,
                ],
                'composition' => $pesanan->komposisiBuket->map(fn (KomposisiBuket $item) => [
                    'name' => $item->jenis_bunga_material,
                    'qty' => (int) $item->jumlah,
                    'unit_price' => is_numeric($item->alokasi_unit)
                        ? (float) $item->alokasi_unit
                        : (float) $item->subtotal / max(1, (int) $item->jumlah),
                    'subtotal' => (float) $item->subtotal,
                ])->values(),
            ],
        ]);
    }

    public function recordInstallment(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $validated = $request->validate([
            'stage' => ['required', Rule::in(['dp', 'pelunasan'])],
            'method' => [
                Rule::requiredIf($request->input('stage') === 'pelunasan'),
                'nullable',
                Rule::in(['Tunai di toko', 'Transfer bank']),
            ],
        ]);

        $message = DB::transaction(function () use ($validated, $pesanan): string {
            $lockedOrder = Pesanan::query()
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedOrder->load('pembayaran');

            if (! $this->isCashOrder($lockedOrder)) {
                throw ValidationException::withMessages([
                    'payment' => 'Pencatatan DP tunai hanya tersedia untuk pesanan dengan metode tunai di toko.',
                ]);
            }

            if (in_array($lockedOrder->status_pesanan, Pesanan::CANCELLED_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran tidak dapat dicatat untuk pesanan yang dibatalkan.',
                ]);
            }

            $totalAmountCents = $this->amountInCents($lockedOrder->total_pesanan);
            $depositAmountCents = intdiv($totalAmountCents + 1, 2);
            $paidAmountCents = $this->paidAmountCents($lockedOrder);

            if ($totalAmountCents < 1) {
                throw ValidationException::withMessages([
                    'payment' => 'Total pesanan harus lebih dari nol untuk mencatat pembayaran.',
                ]);
            }

            if ($validated['stage'] === 'dp') {
                if ($paidAmountCents > 0
                    || $lockedOrder->pembayaran()->where('tahap_pembayaran', Pembayaran::DEPOSIT_STAGE)->exists()) {
                    throw ValidationException::withMessages([
                        'payment' => 'DP untuk pesanan ini sudah pernah dicatat.',
                    ]);
                }

                $this->reserveOrderQuota($lockedOrder);
                $this->reserveOrderStock($lockedOrder);
                $amountCents = $depositAmountCents;
                $stage = Pembayaran::DEPOSIT_STAGE;
                $method = 'Tunai di toko';
                $verificationStatus = 'Diterima';
            } else {
                if ($paidAmountCents < $depositAmountCents) {
                    throw ValidationException::withMessages([
                        'payment' => 'Catat DP 50% terlebih dahulu sebelum mencatat pelunasan.',
                    ]);
                }

                if ($paidAmountCents >= $totalAmountCents
                    || $lockedOrder->pembayaran()->where('tahap_pembayaran', Pembayaran::SETTLEMENT_STAGE)->exists()) {
                    throw ValidationException::withMessages([
                        'payment' => 'Pelunasan pesanan ini sudah tercatat.',
                    ]);
                }

                $amountCents = $totalAmountCents - $paidAmountCents;
                $stage = Pembayaran::SETTLEMENT_STAGE;
                $method = $validated['method'];
                $verificationStatus = $method === 'Tunai di toko'
                    ? 'Diterima'
                    : Pembayaran::VERIFIED_STATUS;
            }

            $lockedOrder->pembayaran()->create([
                'metode_pembayaran' => $method,
                'tahap_pembayaran' => $stage,
                'id_admin' => Auth::guard('admin')->id(),
                'jumlah_pada_bukti' => number_format($amountCents / 100, 2, '.', ''),
                'tgl_unggah' => now(),
                'status_verifikasi' => $verificationStatus,
            ]);

            $newPaidAmountCents = $paidAmountCents + $amountCents;
            $lockedOrder->update([
                'status_pembayaran' => $newPaidAmountCents >= $totalAmountCents
                    ? 'Lunas'
                    : 'DP Dibayar',
                'status_pesanan' => $stage === Pembayaran::DEPOSIT_STAGE
                    ? 'Diproses/Dibuat'
                    : $lockedOrder->status_pesanan,
            ]);

            return $stage === Pembayaran::DEPOSIT_STAGE
                ? 'DP 50% berhasil dicatat dan stok pesanan diamankan.'
                : 'Pelunasan berhasil dicatat.';
        });

        return back()->with('success', $message);
    }

public function updateStatus(Request $request, Pesanan $pesanan): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::EDITABLE_ORDER_STATUSES)],
        ], [
            'status.in' => 'Pilih status pesanan yang tersedia.',
        ]);

        $updatedStatus = DB::transaction(function () use ($pesanan, $validated): string {
            $lockedOrder = Pesanan::query()
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $paidAmountCents = $this->paidAmountCents($lockedOrder);
            $totalAmountCents = $this->amountInCents($lockedOrder->total_pesanan);
            $minimumForProcessingCents = $this->isCashOrder($lockedOrder)
                ? intdiv($totalAmountCents + 1, 2)
                : $totalAmountCents;

            if ($validated['status'] === 'Diproses/Dibuat'
                && $paidAmountCents < $minimumForProcessingCents) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan hanya dapat diproses setelah pembayaran yang diwajibkan diterima.',
                ]);
            }

            $isReadyStatus = in_array($validated['status'], ['Siap Dikirim / Siap Diambil', 'Siap Dikirim'], true);

            if ($isReadyStatus && $paidAmountCents < $totalAmountCents) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan harus lunas sebelum ditandai siap dikirim atau siap diambil.',
                ]);
            }

            if ($validated['status'] === 'Selesai'
                && $paidAmountCents < $totalAmountCents) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan harus lunas sebelum diserahkan ke kurir atau diselesaikan.',
                ]);
            }

            $lockedOrder->update(['status_pesanan' => $validated['status']]);

            return $lockedOrder->status_pesanan;
        });

        return response()->json([
            'message' => 'Status pesanan berhasil diperbarui.',
            'status' => $updatedStatus,
        ]);
    }

    public function updateComposition(Request $request, Pesanan $pesanan): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.name' => ['required', 'string', 'max:150'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:1000000000'],
        ]);

        $composition = DB::transaction(function () use ($pesanan, $validated) {
            $lockedOrder = Pesanan::query()
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! Str::contains(Str::lower($lockedOrder->jenis_pesanan), 'custom')) {
                throw ValidationException::withMessages([
                    'items' => 'Komposisi hanya dapat diubah untuk pesanan custom.',
                ]);
            }

            $items = [];
            $totalCents = 0;

            foreach ($validated['items'] as $item) {
                $unitPriceCents = (int) round((float) $item['unit_price'] * 100);
                $subtotalCents = $unitPriceCents * (int) $item['qty'];
                $totalCents += $subtotalCents;
                $items[] = [
                    'jenis_bunga_material' => trim($item['name']),
                    'jumlah' => (int) $item['qty'],
                    'alokasi_unit' => number_format($unitPriceCents / 100, 2, '.', ''),
                    'subtotal' => number_format($subtotalCents / 100, 2, '.', ''),
                ];
            }

            if ($lockedOrder->budget_buket !== null
                && $totalCents > (int) round((float) $lockedOrder->budget_buket * 100)) {
                throw ValidationException::withMessages([
                    'items' => 'Total komposisi tidak boleh melebihi budget buket.',
                ]);
            }

            $lockedOrder->komposisiBuket()->delete();
            $lockedOrder->komposisiBuket()->createMany($items);

            return $lockedOrder->komposisiBuket()
                ->get(['jenis_bunga_material', 'jumlah', 'alokasi_unit', 'subtotal']);
        });

        return response()->json([
            'message' => 'Komposisi buket berhasil disimpan.',
            'composition' => $composition->map(fn (KomposisiBuket $item) => [
                'name' => $item->jenis_bunga_material,
                'qty' => (int) $item->jumlah,
                'unit_price' => (float) $item->alokasi_unit,
                'subtotal' => (float) $item->subtotal,
            ])->values(),
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(self::ORDER_STATUSES))],
            'date' => ['nullable', Rule::in(['all', 'today', 'next7', 'this_month'])],
            'payment' => ['nullable', Rule::in(['all', 'pending', 'paid', 'rejected'])],
        ]);

        return [
            'q' => trim($validated['q'] ?? ''),
            'status' => $validated['status'] ?? 'all',
            'date' => $validated['date'] ?? 'all',
            'payment' => $validated['payment'] ?? 'all',
        ];
    }

    private function filteredOrders(array $filters): Builder
    {
        $query = Pesanan::query()->with([
            'pelanggan:id_pelanggan,nama_pelanggan,email,no_hp',
            'pembayaran:id_pembayaran,id_pesanan,metode_pembayaran,jumlah_pada_bukti,tgl_unggah,status_verifikasi',
        ]);

        if ($filters['q'] !== '') {
            $term = trim($filters['q']);
            $pattern = '%'.$term.'%';
            $hasOrderCode = preg_match('/^RG-?(\d+)$/i', $term, $orderCodeMatch) === 1;
            $query->where(function (Builder $builder) use ($term, $pattern, $hasOrderCode, $orderCodeMatch): void {
                if (ctype_digit($term) || $hasOrderCode) {
                    $builder->where('id_pesanan', (int) ($hasOrderCode ? $orderCodeMatch[1] : $term));
                } else {
                    $builder->where('jenis_pesanan', 'like', $pattern);
                }

                $builder->orWhereHas('pelanggan', function (Builder $customerQuery) use ($pattern): void {
                    $customerQuery->where('nama_pelanggan', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern)
                        ->orWhere('no_hp', 'like', $pattern);
                });
            });
        }

        if ($filters['status'] !== 'all') {
            $query->whereIn('status_pesanan', self::ORDER_STATUSES[$filters['status']]);
        }

        $today = CarbonImmutable::today();
        if ($filters['date'] === 'today') {
            $query->whereDate('tgl_waktu_delivery_pickup', $today->toDateString());
        } elseif ($filters['date'] === 'next7') {
            $query->whereBetween('tgl_waktu_delivery_pickup', [
                $today->startOfDay(),
                $today->addDays(6)->endOfDay(),
            ]);
        } elseif ($filters['date'] === 'this_month') {
            $query->whereBetween('tgl_waktu_delivery_pickup', [
                $today->startOfMonth()->startOfDay(),
                $today->endOfMonth()->endOfDay(),
            ]);
        }

        $this->applyPaymentFilter($query, $filters['payment']);

        return $query;
    }

    private function applyPaymentFilter(Builder $query, string $filter): void
    {
        if ($filter === 'all') {
            return;
        }

        $statuses = match ($filter) {
            'pending' => self::PENDING_PAYMENT_STATUSES,
            'paid' => self::PAID_STATUSES,
            'rejected' => self::REJECTED_PAYMENT_STATUSES,
        };

        $query->where(function (Builder $builder) use ($statuses): void {
            $builder->whereHas('pembayaran', fn (Builder $paymentQuery) => $paymentQuery->whereIn('status_verifikasi', $statuses))
                ->orWhere(function (Builder $fallbackQuery) use ($statuses): void {
                    $fallbackQuery->whereDoesntHave('pembayaran')
                        ->whereIn('status_pembayaran', $statuses);
                });
        });
    }

    private function paymentStatus(Pesanan $pesanan): string
    {
        $status = $pesanan->status_pembayaran;

        return match (true) {
            in_array($status, self::PENDING_PAYMENT_STATUSES, true) => 'Perlu verifikasi',
            in_array($status, self::PAID_STATUSES, true) => 'Lunas',
            in_array($status, self::REJECTED_PAYMENT_STATUSES, true) => 'Ditolak',
            default => $status ?: 'Belum ada pembayaran',
        };
    }

    private function isCashOrder(Pesanan $pesanan): bool
    {
        return Str::lower(trim((string) $this->paymentMethod($pesanan))) === 'tunai di toko';
    }

    private function paymentMethod(Pesanan $pesanan): ?string
    {
        if ($pesanan->metode_pembayaran !== null) {
            return $pesanan->metode_pembayaran;
        }

        if ($pesanan->relationLoaded('pembayaran')) {
            return $pesanan->pembayaran
                ->sortBy('id_pembayaran')
                ->first()?->metode_pembayaran;
        }

        return $pesanan->pembayaran()
            ->orderBy('id_pembayaran')
            ->value('metode_pembayaran');
    }

    private function paidAmountCents(Pesanan $pesanan): int
    {
        $paidAmount = $pesanan->pembayaran()
            ->whereIn('status_verifikasi', Pembayaran::RECEIVED_STATUSES)
            ->sum('jumlah_pada_bukti');
        $paidAmountCents = $this->amountInCents($paidAmount);

        if ($paidAmountCents === 0
            && in_array($pesanan->status_pembayaran, self::PAID_STATUSES, true)) {
            return $this->amountInCents($pesanan->total_pesanan);
        }

        return $paidAmountCents;
    }

    private function amountInCents(float|int|string|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function reserveOrderStock(Pesanan $order): void
    {
        if ($order->stok_direservasi) {
            return;
        }

        $composition = $order->komposisiBuket()
            ->whereNotNull('id_produk')
            ->first();

        if ($composition === null) {
            return;
        }

        $product = Produk::query()
            ->whereKey($composition->id_produk)
            ->lockForUpdate()
            ->first();

        if ($product === null || Str::lower((string) $product->tipe_produk) === 'custom') {
            return;
        }

        $quantity = (int) $composition->jumlah;
        if ($product->jumlah_stok < $quantity) {
            throw ValidationException::withMessages([
                'payment' => 'Stok produk tidak lagi mencukupi untuk mengamankan pesanan ini.',
            ]);
        }

        $product->decrement('jumlah_stok', $quantity);
        $order->update(['stok_direservasi' => true]);
    }

    private function reserveOrderQuota(Pesanan $order): void
    {
        $date = CarbonImmutable::parse($order->tgl_waktu_delivery_pickup)->toDateString();

        KuotaHarian::query()->firstOrCreate(
            ['tanggal' => $date],
            [
                'max_kuota' => KuotaHarian::DEFAULT_MAX_KUOTA,
                'kuota_terpakai' => 0,
                'status_kuota' => 'Tersedia',
            ],
        );

        $quota = KuotaHarian::query()
            ->where('tanggal', $date)
            ->lockForUpdate()
            ->firstOrFail();

        $ordersForDate = Pesanan::query()
            ->countsTowardQuota()
            ->whereDate('tgl_waktu_delivery_pickup', $date);
        $orderAlreadyCounts = (clone $ordersForDate)
            ->whereKey($order->getKey())
            ->exists();
        $usedQuota = $ordersForDate->count();

        if (! $orderAlreadyCounts) {
            if ($usedQuota >= $quota->max_kuota) {
                throw ValidationException::withMessages([
                    'payment' => 'Kuota pesanan pada tanggal tersebut sudah penuh; DP belum dapat diterima.',
                ]);
            }

            $usedQuota++;
        }

        $quota->update([
            'kuota_terpakai' => $usedQuota,
            'status_kuota' => $usedQuota >= $quota->max_kuota ? 'Penuh' : 'Tersedia',
        ]);
    }

    private function orderCode(Pesanan $pesanan): string
    {
        return 'RG-'.str_pad((string) $pesanan->id_pesanan, 4, '0', STR_PAD_LEFT);
    }
}
