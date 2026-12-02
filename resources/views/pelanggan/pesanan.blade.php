<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan {{ $produk->nama_produk }} - Rich Gallery</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 28px 16px; background: #fdf2f6; color: #1f2937; font-family: Arial, sans-serif; }
        main { max-width: 760px; margin: auto; padding: 28px; background: #fff; border: 1px solid #fce7ef; border-radius: 18px; box-shadow: 0 5px 18px rgba(201, 54, 100, .09); }
        h1 { margin: 0 0 8px; }
        .muted { color: #64748b; }
        .price { color: #c93664; font-size: 20px; font-weight: bold; }
        form { display: grid; gap: 16px; margin-top: 24px; }
        label { display: grid; gap: 7px; font-weight: bold; }
        input, select, textarea { width: 100%; padding: 11px 12px; border: 1px solid #d1d5db; border-radius: 8px; font: inherit; }
        .time-preview { display: block; padding: 11px 12px; border: 1px solid #d1d5db; border-radius: 8px; background: #f9fafb; font-weight: normal; }
        textarea { min-height: 90px; resize: vertical; }
        .field-error { color: #b91c1c; font-size: 13px; font-weight: normal; }
        .hint { margin: 0; color: #64748b; font-size: 13px; line-height: 1.5; }
        button { border: 0; border-radius: 24px; padding: 13px 18px; background: #c93664; color: #fff; font-size: 15px; font-weight: bold; cursor: pointer; }
        button:hover { background: #a3264d; }
        .back { display: inline-block; margin-bottom: 20px; color: #c93664; text-decoration: none; font-weight: bold; }
        @media (max-width: 550px) { main { padding: 20px; } }
    </style>
</head>
<body>
    <main>
        <a class="back" href="{{ route('pelanggan.produk.index') }}">Kembali ke katalog</a>
        <h1>Pesan buket</h1>
        <p>{{ $produk->nama_produk }}</p>
        <p class="price">
            {{ $isCustom ? 'Mulai dari ' : '' }}Rp{{ number_format($harga, 0, ',', '.') }}
            <span class="muted" style="font-size: 14px; font-weight: normal;">/ produk</span>
        </p>

        <form method="POST" action="{{ route('pelanggan.pesanan.store', $produk) }}" enctype="multipart/form-data">
            @csrf

            @if ($isCustom)
                <label>
                    Nominal buket custom (Rp)
                    <input
                        type="number"
                        name="budget_buket"
                        min="50000"
                        step="1"
                        value="{{ old('budget_buket', $harga) }}"
                        inputmode="numeric"
                        required
                    >
                    <span class="hint">Minimal Rp50.000 per buket. Total menyesuaikan nominal dan jumlah pesanan.</span>
                    @error('budget_buket') <span class="field-error">{{ $message }}</span> @enderror
                </label>
            @endif

            <label>
                Nama lengkap
                <input name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" autocomplete="name" required>
                @error('nama_pelanggan') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label>
                Email
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label>
                Nomor telepon
                <input name="no_hp" value="{{ old('no_hp') }}" autocomplete="tel" required>
                @error('no_hp') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label>
                Alamat
                <textarea name="alamat" autocomplete="street-address" required>{{ old('alamat') }}</textarea>
                <span class="hint">Wajib diisi untuk pengantaran. Untuk pengambilan di toko, alamat ini hanya untuk kontak pelanggan.</span>
                @error('alamat') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label>
                Jumlah
                <input type="number" name="jumlah" min="1" max="100" value="{{ old('jumlah', 1) }}" required>
                @error('jumlah') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label>
                Pengambilan pesanan
                <select name="metode_penyerahan" id="metode-penyerahan" required>
                    <option value="diantar" @selected(old('metode_penyerahan', 'diantar') === 'diantar')>Diantar</option>
                    <option value="ambil" @selected(old('metode_penyerahan') === 'ambil')>Ambil di toko</option>
                </select>
                @error('metode_penyerahan') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label>
                Waktu pemesanan (otomatis)
                <output class="time-preview" id="order-time-preview"></output>
                <span class="hint">Waktu ini dicatat saat pesanan berhasil dibuat.</span>
            </label>

            <label>
                Jadwal pengambilan atau pengantaran
                <input
                    type="datetime-local"
                    name="tgl_waktu_delivery_pickup"
                    id="jadwal-pesanan"
                    value="{{ old('tgl_waktu_delivery_pickup') }}"
                    required
                >
                @error('tgl_waktu_delivery_pickup') <span class="field-error">{{ $message }}</span> @enderror
            </label>
            <p class="hint">Pilih tanggal dan jam saat pesanan akan diambil atau diantarkan.</p>

            <label>
                Metode pembayaran
                <select name="metode_pembayaran" id="metode-pembayaran" required>
                    <option value="transfer" @selected(old('metode_pembayaran', 'transfer') === 'transfer')>Transfer</option>
                    <option value="tunai" @selected(old('metode_pembayaran') === 'tunai')>Tunai (DP 50%)</option>
                </select>
                <span class="hint" id="payment-hint">Unggah bukti transfer untuk diverifikasi admin. Pembayaran dilakukan di luar website.</span>
                @error('metode_pembayaran') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label id="proof-field">
                Bukti transfer
                <input type="file" name="bukti_transfer" accept=".jpg,.jpeg,.png,.webp,.pdf">
                <span class="hint">Format JPG, PNG, WEBP, atau PDF; maksimal 5 MB.</span>
                @error('bukti_transfer') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            <label>
                {{ $isCustom ? 'Catatan buket custom (opsional)' : 'Catatan untuk toko (opsional)' }}
                <textarea
                    name="catatan_pelanggan"
                    placeholder="{{ $isCustom ? 'Contoh: warna bunga, jenis bunga, atau detail lainnya' : '' }}"
                >{{ old('catatan_pelanggan') }}</textarea>
                @if ($isCustom)
                    <span class="hint">Tambahkan detail seperti warna atau jenis bunga yang diinginkan.</span>
                @endif
                @error('catatan_pelanggan') <span class="field-error">{{ $message }}</span> @enderror
            </label>

            @error('produk') <p class="field-error">{{ $message }}</p> @enderror
            <p class="hint">Total dihitung dari harga katalog. Ongkos kirim, jika ada, akan dikonfirmasi admin dan tidak termasuk dalam total produk di atas.</p>
            <button type="submit">Buat pesanan</button>
        </form>
    </main>

    <script>
        const delivery = document.getElementById('metode-penyerahan');
        const payment = document.getElementById('metode-pembayaran');
        const proofField = document.getElementById('proof-field');
        const proofInput = proofField.querySelector('input');
        const hint = document.getElementById('payment-hint');
        const orderTimePreview = document.getElementById('order-time-preview');
        const scheduleInput = document.getElementById('jadwal-pesanan');
        const localDateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'long',
            timeStyle: 'short',
        });

        function updatePaymentOptions() {
            const isTransfer = payment.value === 'transfer';
            proofField.hidden = !isTransfer;
            proofInput.required = isTransfer;
            hint.textContent = isTransfer
                ? 'Unggah bukti transfer untuk diverifikasi admin. Pembayaran dilakukan di luar website.'
                : delivery.value === 'diantar'
                    ? 'Bayar DP 50% di toko. Pelunasan produk wajib diterima sebelum diserahkan ke kurir pihak ketiga; ongkir dibayar terpisah.'
                    : 'Bayar DP 50% di toko. Pelunasan dilakukan saat mengambil pesanan.';
        }

        function updateOrderTime() {
            const currentTime = new Date();
            orderTimePreview.textContent = localDateTimeFormatter.format(currentTime);

            const minimumTime = new Date(currentTime.getTime() + 60 * 1000);
            minimumTime.setSeconds(0, 0);
            const localMinimum = new Date(minimumTime.getTime() - minimumTime.getTimezoneOffset() * 60 * 1000);
            scheduleInput.min = localMinimum.toISOString().slice(0, 16);
        }

        delivery.addEventListener('change', updatePaymentOptions);
        payment.addEventListener('change', updatePaymentOptions);
        updatePaymentOptions();
        updateOrderTime();
        window.setInterval(updateOrderTime, 30000);
    </script>
</body>
</html>
