@extends('admin.layouts.app')

@section('title', 'Konfirmasi Pembayaran - Rich Gallery')

@section('content')
@php
    $order = $selectedPayment?->pesanan;
    $customerName = $order?->nama_pelanggan;
    $customerPhone = $order?->no_hp_pelanggan;
    $orderCode = $order ? 'RG-' . str_pad((string) $order->id_pesanan, 4, '0', STR_PAD_LEFT) : null;
    $paymentAmount = $selectedPayment ? (float) $selectedPayment->jumlah_pada_bukti : 0;
    $orderTotal = $order ? (float) $order->total_pesanan : 0;
    $uploadedAt = $selectedPayment
        ? \Carbon\CarbonImmutable::parse($selectedPayment->tgl_unggah)->locale('id')
        : null;
@endphp

<div class="space-y-6">
    @if (session('success'))
        <p role="status" class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('success') }}</p>
    @endif
    @if ($errors->has('payment'))
        <p role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $errors->first('payment') }}</p>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Konfirmasi pembayaran</h2>
            <p class="text-xs text-gray-500">Tinjau bukti transfer dan cocokkan dengan pesanan pelanggan.</p>
        </div>
        <span class="rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
            • {{ $pendingCount }} bukti menunggu
        </span>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <section class="space-y-3 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm lg:col-span-3">
            <h3 class="text-sm font-bold">Antrean verifikasi</h3>
            <p class="text-[11px] text-gray-400">Urutan unggahan terbaru</p>

            @forelse ($payments as $payment)
                @php
                    $queueOrder = $payment->pesanan;
                    $queueCustomer = $queueOrder?->nama_pelanggan ?? 'Pelanggan';
                    $queueCode = $queueOrder
                        ? 'RG-' . str_pad((string) $queueOrder->id_pesanan, 4, '0', STR_PAD_LEFT)
                        : 'RG-' . str_pad((string) $payment->id_pesanan, 4, '0', STR_PAD_LEFT);
                    $isSelected = $selectedPayment?->id_pembayaran === $payment->id_pembayaran;
                @endphp
                <a href="{{ route('admin.pembayaran.index', ['payment' => $payment->id_pembayaran]) }}"
                   @class([
                       'block cursor-pointer rounded-xl border-2 p-3.5',
                       'border-brand-500 bg-brand-50/40' => $isSelected,
                       'border-gray-200 hover:bg-gray-50' => ! $isSelected,
                   ])>
                    <div class="flex justify-between font-bold text-xs">
                        <span>{{ $queueCode }}</span>
                        <span aria-hidden="true">›</span>
                    </div>
                    <p class="mt-0.5 text-xs text-gray-600">{{ $queueCustomer }}</p>
                    <p class="mt-1 text-xs font-bold {{ $isSelected ? 'text-brand-600' : 'text-gray-800' }}">
                        Rp {{ number_format((float) $payment->jumlah_pada_bukti, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-[10px] text-gray-400">
                        {{ \Carbon\CarbonImmutable::parse($payment->tgl_unggah)->locale('id')->translatedFormat('d M · H.i') }} WIB
                    </p>
                </a>
            @empty
                <p class="rounded-xl bg-gray-50 p-4 text-center text-xs text-gray-500">
                    Tidak ada bukti yang menunggu verifikasi.
                </p>
            @endforelse
        </section>

        <section class="flex flex-col justify-between rounded-2xl border border-gray-100 bg-white p-6 shadow-sm lg:col-span-5">
            <div>
                <h3 class="mb-4 text-sm font-bold">Bukti dari pelanggan</h3>

                @if ($selectedPayment && $proof)
                    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-gray-50">
                        @if ($proof['is_image'])
                            <a href="{{ $proof['url'] }}" target="_blank" rel="noopener noreferrer"
                               class="flex max-h-[34rem] items-center justify-center">
                                <img src="{{ $proof['url'] }}" alt="Bukti pembayaran {{ $orderCode }}"
                                     class="max-h-[34rem] w-full object-contain">
                            </a>
                        @elseif ($proof['is_pdf'])
                            <iframe src="{{ $proof['url'] }}" title="Bukti pembayaran {{ $orderCode }}"
                                    class="h-[34rem] w-full bg-white"></iframe>
                        @endif
                        <div class="space-y-3 p-5 text-center">
                            <p class="text-sm font-bold">Bukti pembayaran tersimpan</p>
                            <p class="text-[11px] text-gray-500">
                                {{ $uploadedAt?->translatedFormat('d F Y · H.i') }} WIB
                            </p>
                            <p class="text-2xl font-bold text-gray-900">
                                Rp {{ number_format($paymentAmount, 0, ',', '.') }}
                            </p>
                            <div class="space-y-2 border-t pt-4 text-left text-xs">
                                <div class="flex justify-between gap-3">
                                    <span class="text-gray-400">Metode</span>
                                    <span class="font-semibold">{{ $selectedPayment->metode_pembayaran }}</span>
                                </div>
                                <div class="flex justify-between gap-3">
                                    <span class="text-gray-400">Pelanggan</span>
                                    <span class="font-semibold">{{ $customerName ?? 'Tidak diketahui' }}</span>
                                </div>
                                @if ($customerPhone)
                                    <div class="flex justify-between gap-3">
                                        <span class="text-gray-400">Kontak pelanggan</span>
                                        <span class="font-semibold">{{ $customerPhone }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @elseif ($selectedPayment)
                    <div class="flex min-h-64 flex-col items-center justify-center rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center">
                        <p class="font-bold text-gray-700">Bukti transfer belum tersedia</p>
                        <p class="mt-1 text-xs text-gray-500">
                            Record pembayaran ini belum memiliki file bukti yang dapat dibuka.
                        </p>
                    </div>
                @else
                    <div class="flex min-h-64 flex-col items-center justify-center rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center">
                        <p class="font-bold text-gray-700">Belum ada pembayaran untuk diperiksa</p>
                        <p class="mt-1 text-xs text-gray-500">
                            Pembayaran akan muncul di antrean setelah bukti tersimpan dan berstatus Pending.
                        </p>
                    </div>
                @endif
            </div>

            @if ($selectedPayment && $proof)
                <a href="{{ $proof['download_url'] }}"
                   class="mt-4 inline-flex w-fit items-center rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold hover:bg-gray-50">
                    Unduh bukti
                </a>
            @else
                <button type="button" disabled
                        class="mt-4 w-fit cursor-not-allowed rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-400">
                    Unduh bukti
                </button>
            @endif
        </section>

        <section class="space-y-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm lg:col-span-4">
            @if ($selectedPayment)
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-base font-bold">Ringkasan {{ $orderCode }}</h3>
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-medium text-amber-700">
                        {{ $selectedPayment->status_verifikasi }}
                    </span>
                </div>

                <div>
                    <p class="text-sm font-bold">{{ $customerName ?? 'Pelanggan tidak diketahui' }}</p>
                    <p class="text-xs text-gray-500">
                        {{ $order?->jenis_pesanan ?? 'Pesanan' }}
                        @if ($order?->tema_pilihan)
                            • {{ $order->tema_pilihan }}
                        @endif
                    </p>
                    <p class="mt-1 text-[11px] text-gray-400">
                        Pesanan {{ $order?->status_pesanan ?? 'tidak diketahui' }}
                    </p>
                </div>

                <div class="space-y-1.5 border-t pt-2 text-xs">
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500">Budget buket</span>
                        <span class="font-semibold">
                            {{ $order?->budget_buket !== null ? 'Rp ' . number_format((float) $order->budget_buket, 0, ',', '.') : '-' }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500">Ongkir</span>
                        <span class="font-semibold">
                            @if (is_numeric($order?->ongkir_doi))
                                Rp {{ number_format((float) $order->ongkir_doi, 0, ',', '.') }}
                            @else
                                {{ $order?->ongkir_doi ?: '-' }}
                            @endif
                        </span>
                    </div>
                    @if ($order?->lokasi_kirim)
                        <div class="flex justify-between gap-3">
                            <span class="text-gray-500">Lokasi</span>
                            <span class="text-right font-semibold">{{ $order->lokasi_kirim }}</span>
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-between rounded-xl bg-brand-50 p-3.5">
                    <span class="text-xs font-bold text-gray-800">Total pesanan</span>
                    <span class="text-base font-bold text-brand-600">
                        Rp {{ number_format($orderTotal, 0, ',', '.') }}
                    </span>
                </div>
                <div class="flex items-center justify-between px-1 text-xs">
                    <span class="font-semibold text-gray-600">Sisa tagihan</span>
                    <span class="font-bold text-gray-800">Rp {{ number_format($amountDue, 2, ',', '.') }}</span>
                </div>

                <div @if ($proof && $amountMatches) x-data="{ amount: false, sender: false, bank: false }" @endif
                     class="space-y-2 border-t pt-3">
                    <p class="text-xs font-bold">Daftar periksa manual</p>
                    <p class="text-[11px] {{ $amountMatches ? 'text-emerald-700' : 'text-red-600' }}">
                        {{ $amountMatches
                            ? 'Nominal bukti cocok dengan sisa tagihan.'
                            : 'Nominal bukti belum sama dengan sisa tagihan.' }}
                    </p>

                    @if ($proof)
                        <form method="POST" action="{{ route('admin.pembayaran.approve', $selectedPayment) }}">
                            @csrf
                            <label class="flex items-start gap-2 text-xs text-gray-600">
                                <input type="checkbox" name="checks[amount]" value="1"
                                       @checked(old('checks.amount')) required
                                       @if ($proof && $amountMatches) x-model="amount" @endif
                                       class="mt-0.5 rounded accent-brand-500">
                                <span>Nominal bukti sama dengan sisa tagihan</span>
                            </label>
                            <label class="mt-2 flex items-start gap-2 text-xs text-gray-600">
                                <input type="checkbox" name="checks[sender]" value="1"
                                       @checked(old('checks.sender')) required
                                       @if ($proof && $amountMatches) x-model="sender" @endif
                                       class="mt-0.5 rounded accent-brand-500">
                                <span>Tanggal dan nama pengirim sudah diperiksa</span>
                            </label>
                            <label class="mt-2 flex items-start gap-2 text-xs text-gray-600">
                                <input type="checkbox" name="checks[bank]" value="1"
                                       @checked(old('checks.bank')) required
                                       @if ($proof && $amountMatches) x-model="bank" @endif
                                       class="mt-0.5 rounded accent-brand-500">
                                <span>Pastikan dana masuk ke rekening toko</span>
                            </label>

                            @error('checks.amount')
                                <p role="alert" class="mt-2 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                            @error('checks.sender')
                                <p role="alert" class="mt-2 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                            @error('checks.bank')
                                <p role="alert" class="mt-2 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror

                            <button type="submit"
                                    @if ($proof && $amountMatches)
                                        :disabled="!amount || !sender || !bank"
                                    @else
                                        disabled
                                    @endif
                                    class="mt-4 w-full rounded-xl bg-brand-500 py-2.5 text-xs font-bold text-white hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-50">
                                ✓ Approve / Setujui
                            </button>
                        </form>
                    @else
                        <p class="text-xs text-gray-500">Persetujuan tidak tersedia tanpa bukti yang dapat diperiksa.</p>
                    @endif

                    <form method="POST" action="{{ route('admin.pembayaran.reject', $selectedPayment) }}"
                          onsubmit="return confirm('Tolak bukti pembayaran ini?');">
                        @csrf
                        <button type="submit"
                                class="mt-3 w-full rounded-xl bg-brand-50 py-2.5 text-xs font-bold text-brand-600 hover:bg-brand-100">
                            ✕ Reject / Tolak
                        </button>
                    </form>
                </div>
            @else
                <div class="flex min-h-full flex-col items-center justify-center text-center">
                    <h3 class="font-bold text-gray-700">Belum ada pembayaran terpilih</h3>
                    <p class="mt-1 text-xs text-gray-500">Antrean verifikasi saat ini kosong.</p>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
