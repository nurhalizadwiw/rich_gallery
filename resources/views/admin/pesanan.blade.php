@extends('admin.layouts.app')

@section('title', 'Kelola Pesanan - Rich Gallery')

@section('content')
@php
    $tabs = [
        'all' => 'Semua pesanan',
        'waiting' => 'Menunggu Konfirmasi',
        'processing' => 'Diproses/Dibuat',
        'ready' => 'Siap Dikirim',
        'completed' => 'Selesai',
    ];
    $queryFilters = request()->query();
@endphp

<div x-data="pesananApp($el.dataset.orderBaseUrl)" data-order-base-url="{{ url('/admin/pesanan') }}" class="space-y-6">
    @if (session('success'))
        <p role="status" class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('success') }}</p>
    @endif
    @if ($errors->has('payment'))
        <p role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $errors->first('payment') }}</p>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-2xl font-bold text-gray-900">Pesanan</h2>
        <a href="{{ route('admin.pesanan.export', $queryFilters) }}"
           class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold shadow-sm hover:bg-gray-50">
            Ekspor pesanan
        </a>
    </div>

    <nav aria-label="Filter status pesanan" class="flex flex-wrap gap-2">
        @foreach ($tabs as $key => $label)
            @php
                $tabQuery = $queryFilters;
                if ($key === 'all') {
                    unset($tabQuery['status']);
                } else {
                    $tabQuery['status'] = $key;
                }
            @endphp
            <a href="{{ route('admin.pesanan.index', $tabQuery) }}"
               @class([
                   'rounded-xl border px-4 py-2 text-xs font-semibold',
                   'border-brand-200 bg-brand-50 text-brand-600' => $filters['status'] === $key,
                   'border-gray-200 bg-white text-gray-600 hover:bg-gray-50' => $filters['status'] !== $key,
               ])>
                {{ $label }}
                <span @class([
                    'ml-1 rounded-full px-1.5 py-0.5',
                    'bg-brand-500 text-white' => $filters['status'] === $key,
                    'bg-gray-100 text-gray-600' => $filters['status'] !== $key,
                ])>{{ number_format($counts[$key]) }}</span>
            </a>
        @endforeach
    </nav>

    <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <form method="GET" action="{{ route('admin.pesanan.index') }}"
              class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 p-4">
            @if ($filters['status'] !== 'all')
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            <label class="sr-only" for="order-search">Cari pesanan</label>
            <input id="order-search" type="search" name="q" value="{{ $filters['q'] }}"
                   placeholder="Cari ID pesanan atau nama pelanggan..."
                   class="w-full max-w-72 rounded-xl border border-gray-200 px-4 py-2 text-xs focus:border-brand-500 focus:outline-none">

            <div class="flex flex-wrap items-center gap-2">
                <label class="sr-only" for="order-date-filter">Filter tanggal pesanan</label>
                <select id="order-date-filter" name="date" onchange="this.form.submit()"
                        class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs">
                    <option value="all" @selected($filters['date'] === 'all')>Semua tanggal</option>
                    <option value="today" @selected($filters['date'] === 'today')>Hari ini</option>
                    <option value="next7" @selected($filters['date'] === 'next7')>7 hari ke depan</option>
                    <option value="this_month" @selected($filters['date'] === 'this_month')>Bulan ini</option>
                </select>

                <label class="sr-only" for="order-payment-filter">Filter pembayaran</label>
                <select id="order-payment-filter" name="payment" onchange="this.form.submit()"
                        class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs">
                    <option value="all" @selected($filters['payment'] === 'all')>Semua pembayaran</option>
                    <option value="pending" @selected($filters['payment'] === 'pending')>Perlu verifikasi</option>
                    <option value="paid" @selected($filters['payment'] === 'paid')>Lunas</option>
                    <option value="rejected" @selected($filters['payment'] === 'rejected')>Ditolak</option>
                </select>

                <button type="submit"
                        class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600">
                    Cari
                </button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-gray-100 bg-brand-50/60 text-[11px] uppercase text-gray-500">
                        <th scope="col" class="p-4">ID Pesanan</th>
                        <th scope="col" class="p-4">Pelanggan</th>
                        <th scope="col" class="p-4">Buket / Budget</th>
                        <th scope="col" class="p-4">Tanggal &amp; Waktu</th>
                        <th scope="col" class="p-4">Pembayaran</th>
                        <th scope="col" class="p-4">Status Pembayaran</th>
                        <th scope="col" class="p-4">Status Pesanan</th>
                        <th scope="col" class="p-4"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs">
                    @forelse ($orders as $order)
                        @php
                            $paymentStatus = $order->status_pembayaran;
                            $paymentLabel = match (true) {
                                in_array($paymentStatus, ['Pending', 'Menunggu Verifikasi', 'Perlu Verifikasi'], true) => 'Perlu verifikasi',
                                in_array($paymentStatus, ['Lunas', 'Terverifikasi', 'Disetujui', 'Verified', 'Approved'], true) => 'Lunas',
                                $paymentStatus === 'DP Dibayar' => 'DP Dibayar',
                                in_array($paymentStatus, ['Ditolak', 'Gagal', 'Rejected', 'Failed'], true) => 'Ditolak',
                                default => $paymentStatus ?: 'Belum ada pembayaran',
                            };
                            $paymentClass = match ($paymentLabel) {
                                'Perlu verifikasi' => 'bg-amber-100 text-amber-700',
                                'Lunas' => 'bg-emerald-100 text-emerald-700',
                                'DP Dibayar' => 'bg-blue-100 text-blue-700',
                                'Ditolak' => 'bg-red-100 text-red-700',
                                default => 'bg-gray-100 text-gray-600',
                            };
                            $paymentMethod = $order->metode_pembayaran
                                ?? $order->pembayaran->sortBy('id_pembayaran')->first()?->metode_pembayaran;
                            $orderClass = match ($order->status_pesanan) {
                                'Menunggu Konfirmasi' => 'bg-amber-50 text-amber-700',
                                'Diproses', 'Dibuat', 'Diproses/Dibuat' => 'bg-blue-100 text-blue-700',
                                'Siap Dikirim', 'Siap Diambil', 'Siap Dikirim/Siap Diambil' => 'bg-violet-100 text-violet-700',
                                'Selesai' => 'bg-emerald-100 text-emerald-700',
                                'Batal', 'Dibatalkan', 'Cancelled' => 'bg-red-100 text-red-700',
                                default => 'bg-gray-100 text-gray-600',
                            };
                            $deliveryAt = \Carbon\CarbonImmutable::parse($order->tgl_waktu_delivery_pickup)->locale('id');
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap p-4 font-bold text-gray-900">
                                {{ 'RG-' . str_pad((string) $order->id_pesanan, 4, '0', STR_PAD_LEFT) }}
                                <span class="mt-1 block text-[10px] font-normal text-gray-400">
                                    #{{ $order->id_pesanan }} · {{ $order->created_at?->locale('id')->translatedFormat('d M · H.i') }}
                                </span>
                            </td>
                            <td class="p-4">
                                <span class="font-semibold text-gray-800">{{ $order->nama_pelanggan ?? 'Pelanggan tidak tersedia' }}</span>
                                <span class="mt-1 block text-[10px] text-gray-400">{{ $order->no_hp_pelanggan ?? '-' }}</span>
                            </td>
                            <td class="p-4">
                                <span class="font-semibold">{{ $order->jenis_pesanan }}</span>
                                <span class="mt-1 block text-gray-500">
                                    {{ $order->budget_buket !== null ? 'Rp ' . number_format((float) $order->budget_buket, 0, ',', '.') : 'Tanpa budget' }}
                                    @if ($order->tema_pilihan)
                                        · {{ $order->tema_pilihan }}
                                    @endif
                                </span>
                            </td>
                            <td class="whitespace-nowrap p-4">
                                {{ $deliveryAt->translatedFormat('d M Y') }}
                                <span class="mt-1 block text-gray-400">{{ $deliveryAt->format('H.i') }} · {{ $order->lokasi_kirim }}</span>
                            </td>
                            <td class="whitespace-nowrap p-4 font-semibold">
                                {{ $paymentMethod ?: '-' }}
                            </td>
                            <td class="p-4">
                                <span @class(['inline-block rounded-full px-2.5 py-1 font-medium', $paymentClass])>
                                    {{ $paymentLabel }}
                                </span>
                            </td>
                            <td class="p-4">
                                <span @class(['inline-block rounded-full px-2.5 py-1 font-medium', $orderClass])>
                                    {{ $order->status_pesanan }}
                                </span>
                            </td>
                            <td class="p-4">
                                <button type="button" @click="openOrder({{ $order->id_pesanan }})"
                                        class="rounded-lg bg-brand-100 px-3 py-1.5 font-semibold text-brand-700 hover:bg-brand-200">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-10 text-center">
                                <p class="font-semibold text-gray-700">Pesanan tidak ditemukan</p>
                                <p class="mt-1 text-xs text-gray-500">Coba ubah kata kunci atau filter yang dipilih.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $orders->links() }}
            </div>
        @endif
    </section>

    <template x-teleport="body">
        <div x-show="modalOpen" x-cloak @keydown.escape.window="modalOpen = false"
             @click.self="modalOpen = false"
             class="fixed inset-0 z-50 flex h-screen w-screen items-center justify-center bg-black/40 p-4 backdrop-blur-sm">
            <section role="dialog" aria-modal="true" aria-labelledby="order-detail-title"
                     class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl md:p-8">
                <div class="flex items-start justify-between border-b pb-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-brand-500" x-text="order ? order.code : 'Detail pesanan'"></p>
                        <h3 id="order-detail-title" class="mt-1 text-xl font-bold text-gray-900">Detail pesanan</h3>
                        <p class="mt-1 text-xs text-gray-500">Informasi pesanan dan komposisi tersimpan.</p>
                    </div>
                    <button type="button" @click="modalOpen = false" aria-label="Tutup detail"
                            class="text-xl font-bold text-gray-400 hover:text-gray-700">✕</button>
                </div>

                <p x-show="loading" class="py-10 text-center text-sm text-gray-500">Memuat detail pesanan...</p>
                <p x-show="errorMessage" x-text="errorMessage" role="alert"
                   class="my-4 rounded-xl bg-red-50 p-3 text-sm text-red-700"></p>

                <div x-show="order && !loading" class="space-y-5">
                    <div class="grid grid-cols-1 gap-4 py-4 text-xs md:grid-cols-2">
                        <div class="space-y-1">
                            <p class="font-bold text-sm" x-text="order ? order.customer.name : ''"></p>
                            <p class="text-gray-500" x-text="order ? order.customer.email : ''"></p>
                            <p class="text-gray-500" x-text="order ? order.customer.phone : ''"></p>
                            <p class="text-gray-500" x-text="order ? order.customer.address : ''"></p>
                        </div>
                        <div class="space-y-1">
                            <p class="font-bold text-sm" x-text="order ? order.type : ''"></p>
                            <p class="text-gray-700" x-text="order ? order.location : ''"></p>
                            <p class="text-gray-500" x-text="order ? formatDate(order.delivery_at) : ''"></p>
                            <p class="text-gray-500" x-text="order ? `Status pesanan: ${order.status}` : ''"></p>
                            <p class="text-gray-500" x-text="order ? `Pembayaran: ${order.payment_status}` : ''"></p>
                            <p class="text-gray-500" x-show="order && order.payment"
                               x-text="order && order.payment ? `${order.payment.method} · Dibayar ${formatMoney(order.payment.amount)} · Sisa ${formatMoney(order.payment.balance)}` : ''"></p>
                        </div>
                    </div>

                    <div class="space-y-3 rounded-xl border border-gray-100 p-4">
                        <label for="order-status" class="block text-xs font-semibold text-gray-700">Status pesanan</label>
                        <div class="flex flex-wrap gap-2">
                            <select id="order-status" x-model="statusDraft"
                                    class="min-w-52 flex-1 rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs">
                                <option value="Menunggu Konfirmasi">Menunggu Konfirmasi</option>
                                <option value="Diproses/Dibuat">Dibuat / Diproses</option>
                                <option value="Siap Dikirim / Siap Diambil" :disabled="!order">Siap Dikirim / Siap Diambil</option>
                                <option value="Selesai">Selesai</option>
                            </select>
                            <button type="button" @click="saveOrderStatus()" :disabled="savingStatus || !order"
                                    class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60">
                                <span x-text="savingStatus ? 'Menyimpan...' : 'Simpan status'"></span>
                            </button>
                        </div>
                        <p x-show="statusSuccessMessage" x-text="statusSuccessMessage" role="status"
                           class="rounded-xl bg-emerald-50 p-3 text-xs text-emerald-700"></p>
                    </div>

                    <section x-show="order && order.payment && order.payment.is_cash"
                             class="space-y-3 rounded-xl border border-gray-100 p-4">
                        <div>
                            <h4 class="text-xs font-bold text-gray-800">Pencatatan DP tunai di toko</h4>
                            <p class="mt-1 text-[11px] text-gray-500">
                                Catat transaksi setelah uang benar-benar diterima. DP ditetapkan 50% dari total produk; ongkir tetap terpisah.
                            </p>
                        </div>

                        <template x-for="(payment, index) in order.payment.history" :key="`${payment.stage}-${index}`">
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-gray-50 px-3 py-2 text-[11px]">
                                <span x-text="[payment.stage || 'Pembayaran', payment.method, payment.status, payment.recorded_by].filter(Boolean).join(' · ')"></span>
                                <span class="font-semibold" x-text="formatMoney(payment.amount)"></span>
                            </div>
                        </template>

                        <template x-if="order && order.id && order.payment && order.payment.can_record_deposit">
                            <form method="POST" :action="`${baseUrl}/${order.id}/pembayaran`" class="space-y-2">
                                @csrf
                                <input type="hidden" name="stage" value="dp">
                                <p class="text-[11px] font-semibold text-gray-700"
                                   x-text="`DP yang akan dicatat: ${formatMoney(order.payment.deposit_amount)}`"></p>
                                <button type="submit"
                                        class="w-full rounded-xl bg-brand-500 px-4 py-2.5 text-xs font-bold text-white hover:bg-brand-600">
                                    Catat DP diterima
                                </button>
                            </form>
                        </template>

                        <template x-if="order && order.id && order.payment && order.payment.can_record_settlement">
                            <form method="POST" :action="`${baseUrl}/${order.id}/pembayaran`" class="space-y-2">
                                @csrf
                                <input type="hidden" name="stage" value="pelunasan">
                                <label class="block text-[11px] font-semibold text-gray-700">
                                    Metode pelunasan yang sudah diterima
                                    <select name="method" required
                                            class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs">
                                        <option value="Tunai di toko">Tunai</option>
                                        <option value="Transfer bank">Transfer (dikonfirmasi admin)</option>
                                    </select>
                                </label>
                                <p class="text-[11px] font-semibold text-gray-700"
                                   x-text="`Sisa yang akan dicatat: ${formatMoney(order.payment.balance)}`"></p>
                                <button type="submit"
                                        class="w-full rounded-xl bg-brand-500 px-4 py-2.5 text-xs font-bold text-white hover:bg-brand-600">
                                    Catat pelunasan diterima
                                </button>
                            </form>
                        </template>
                    </section>

                    <div class="rounded-2xl border border-brand-100 bg-brand-50 p-4">
                        <div class="grid grid-cols-2 gap-4 text-xs">
                            <div>
                                <p class="font-semibold text-brand-600">Budget buket</p>
                                <p class="mt-1 text-xl font-bold text-brand-600" x-text="order ? formatMoney(order.budget) : ''"></p>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-500">Total pesanan</p>
                                <p class="mt-1 text-xl font-bold text-gray-800" x-text="order ? formatMoney(order.total) : ''"></p>
                            </div>
                        </div>
                        <p class="mt-3 text-xs font-semibold text-gray-700" x-text="order && order.theme ? `Tema: ${order.theme}` : 'Tema belum ditentukan'"></p>
                        <p class="mt-1 whitespace-pre-line text-xs text-gray-500" x-text="order && order.notes ? order.notes : 'Tidak ada catatan pelanggan.'"></p>
                    </div>

                    <div x-show="order && order.is_custom" class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-bold">Komposisi buket</h4>
                                <p class="text-[11px] text-gray-400">Total alokasi tidak boleh melebihi budget buket.</p>
                            </div>
                            <button type="button" @click="addCustomItem()"
                                    class="rounded-xl bg-brand-100 px-3 py-1.5 text-xs font-bold text-brand-600 hover:bg-brand-200">
                                + Tambah item
                            </button>
                        </div>

                        <template x-if="customItems.length === 0">
                            <p class="rounded-xl bg-gray-50 p-4 text-xs text-gray-500">Belum ada komposisi. Tambahkan item untuk menyimpannya.</p>
                        </template>

                        <div class="space-y-2">
                            <template x-for="(item, index) in customItems" :key="index">
                                <div class="grid grid-cols-12 items-center gap-2 rounded-xl bg-gray-50 p-2.5 text-xs">
                                    <label class="col-span-5">
                                        <span class="sr-only">Nama bunga atau material</span>
                                        <input type="text" x-model="item.name" maxlength="150"
                                               class="w-full rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 font-medium">
                                    </label>
                                    <label class="col-span-2">
                                        <span class="sr-only">Jumlah</span>
                                        <input type="number" x-model.number="item.qty" min="1" step="1"
                                               class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-center">
                                    </label>
                                    <label class="col-span-3">
                                        <span class="sr-only">Harga satuan</span>
                                        <input type="number" x-model.number="item.unit_price" min="0" step="1000"
                                               class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-right">
                                    </label>
                                    <div class="col-span-1 text-right font-semibold" x-text="formatMoney(Number(item.qty || 0) * Number(item.unit_price || 0))"></div>
                                    <div class="col-span-1 text-right">
                                        <button type="button" @click="customItems.splice(index, 1)"
                                                class="font-bold text-red-500 hover:text-red-700" aria-label="Hapus item">×</button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="flex items-center justify-between rounded-2xl bg-emerald-50 p-4">
                            <span class="text-xs font-bold text-emerald-800">Total alokasi komposisi</span>
                            <span class="text-lg font-bold text-emerald-700" x-text="formatMoney(totalCustomAllocation())"></span>
                        </div>
                        <p x-show="successMessage" x-text="successMessage" role="status"
                           class="rounded-xl bg-emerald-50 p-3 text-xs text-emerald-700"></p>
                        <button type="button" @click="saveComposition()" :disabled="savingComposition"
                                class="rounded-xl bg-brand-500 px-5 py-2.5 text-xs font-bold text-white hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60">
                            <span x-text="savingComposition ? 'Menyimpan...' : 'Simpan komposisi'"></span>
                        </button>
                    </div>

                    <div x-show="order && !order.is_custom" class="rounded-xl bg-gray-50 p-4 text-xs text-gray-500">
                        Komposisi hanya dapat dikelola untuk pesanan custom.
                    </div>
                </div>
            </section>
        </div>
    </template>
</div>
@endsection

@push('scripts')
<script>
    function pesananApp(baseUrl) {
        return {
            baseUrl,
            modalOpen: false,
            loading: false,
            savingComposition: false,
            savingStatus: false,
            errorMessage: '',
            successMessage: '',
            statusSuccessMessage: '',
            statusDraft: '',
            order: null,
            customItems: [],
            async openOrder(id) {
                this.modalOpen = true;
                this.loading = true;
                this.order = null;
                this.customItems = [];
                this.errorMessage = '';
                this.successMessage = '';
                this.statusSuccessMessage = '';

                try {
                    const response = await fetch(`${baseUrl}/${id}`, {
                        headers: { Accept: 'application/json' }
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        throw new Error(result.message || 'Detail pesanan gagal dimuat.');
                    }

                    this.order = result.data;
                    this.statusDraft = this.normalizeStatus(result.data.status, result.data.is_delivery);
                    this.customItems = result.data.composition.map((item) => ({
                        name: item.name,
                        qty: item.qty,
                        unit_price: item.unit_price
                    }));
                } catch (error) {
                    this.errorMessage = error.message || 'Detail pesanan gagal dimuat.';
                } finally {
                    this.loading = false;
                }
            },
            addCustomItem() {
                this.customItems.push({ name: '', qty: 1, unit_price: 0 });
            },
            totalCustomAllocation() {
                return this.customItems.reduce((total, item) => {
                    return total + (Number(item.qty || 0) * Number(item.unit_price || 0));
                }, 0);
            },
            formatMoney(value) {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    maximumFractionDigits: 2
                }).format(Number(value || 0));
            },
            formatDate(value) {
                return new Intl.DateTimeFormat('id-ID', {
                    dateStyle: 'long',
                    timeStyle: 'short'
                }).format(new Date(value));
            },
            async saveComposition() {
                if (!this.order || this.savingComposition) return;

                this.savingComposition = true;
                this.errorMessage = '';
                this.successMessage = '';
                try {
                    const response = await fetch(`${baseUrl}/${this.order.id}/komposisi`, {
                        method: 'PUT',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ items: this.customItems })
                    });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const validationMessage = Object.values(result.errors || {}).flat()[0];
                        throw new Error(validationMessage || result.message || 'Komposisi gagal disimpan.');
                    }

                    this.order.composition = result.composition;
                    this.customItems = result.composition.map((item) => ({
                        name: item.name,
                        qty: item.qty,
                        unit_price: item.unit_price
                    }));
                    this.successMessage = result.message;
                } catch (error) {
                    this.errorMessage = error.message || 'Komposisi gagal disimpan.';
                } finally {
                    this.savingComposition = false;
                }
            },
            normalizeStatus(status, isDelivery) {
                if (['Diproses', 'Dibuat', 'Diproses/Dibuat'].includes(status)) {
                    return 'Diproses/Dibuat';
                }
                if (['Siap Dikirim', 'Siap dikirim'].includes(status) && !isDelivery) {
                    return 'Diproses/Dibuat';
                }
                return status;
            },
            async saveOrderStatus() {
                if (!this.order || this.savingStatus) return;

                this.savingStatus = true;
                this.errorMessage = '';
                this.statusSuccessMessage = '';
                try {
                    const response = await fetch(`${baseUrl}/${this.order.id}/status`, {
                        method: 'PUT',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ status: this.statusDraft })
                    });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const validationMessage = Object.values(result.errors || {}).flat()[0];
                        throw new Error(validationMessage || result.message || 'Status pesanan gagal diperbarui.');
                    }

                    this.statusSuccessMessage = result.message;
                    window.setTimeout(() => window.location.reload(), 700);
                } catch (error) {
                    this.errorMessage = error.message || 'Status pesanan gagal diperbarui.';
                } finally {
                    this.savingStatus = false;
                }
            }
        };
    }
</script>
@endpush