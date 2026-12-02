<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan diterima - Rich Gallery</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 28px 16px; background: #fdf2f6; color: #1f2937; font-family: Arial, sans-serif; }
        main { max-width: 680px; margin: auto; padding: 30px; background: #fff; border: 1px solid #fce7ef; border-radius: 18px; box-shadow: 0 5px 18px rgba(201, 54, 100, .09); }
        h1 { color: #c93664; }
        .notice { padding: 14px; background: #fce7ef; border-radius: 10px; line-height: 1.6; }
        .muted { color: #64748b; }
        a { display: inline-block; margin-top: 18px; color: #c93664; font-weight: bold; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <h1>Pesanan berhasil dibuat</h1>
        <p>Kode pesanan: <strong>RG-{{ str_pad((string) $pesanan->id_pesanan, 4, '0', STR_PAD_LEFT) }}</strong></p>
        <p>{{ $pesanan->komposisiBuket->first()?->jenis_bunga_material }} &middot; {{ $pesanan->komposisiBuket->first()?->jumlah }} produk</p>
        <p>Total produk: <strong>Rp{{ number_format((float) $pesanan->total_pesanan, 0, ',', '.') }}</strong></p>
        <p>Status pesanan: {{ $pesanan->status_pesanan }}</p>
        <p>
            Waktu pemesanan:
            <strong>
                <time
                    data-device-time
                    datetime="{{ $pesanan->created_at?->toIso8601String() }}"
                >{{ $pesanan->created_at?->format('d/m/Y H:i') }} UTC</time>
            </strong>
        </p>
        <p>
            Jadwal pengambilan/pengantaran:
            <strong>
                <time
                    data-device-time
                    datetime="{{ \Carbon\CarbonImmutable::parse($pesanan->tgl_waktu_delivery_pickup)->format('Y-m-d\TH:i:s') }}"
                >{{ \Carbon\CarbonImmutable::parse($pesanan->tgl_waktu_delivery_pickup)->format('d/m/Y H:i') }}</time>
            </strong>
        </p>

        @if ($pesanan->metode_pembayaran === 'Transfer bank')
            <div class="notice">
                Bukti transfer sudah dikirim dan menunggu verifikasi admin.
            </div>
        @else
            <div class="notice">
                Pesanan menunggu pembayaran DP 50% secara tunai di toko. Admin mulai memproses setelah DP diterima.
            </div>
        @endif

        @if ($pesanan->lokasi_kirim !== 'Ambil di toko')
            <p class="muted">Ongkos kirim dibayar terpisah dan belum termasuk total di atas.</p>
        @endif

        <a href="{{ route('pelanggan.produk.index') }}">Kembali ke katalog</a>
    </main>
    <script>
        const localDateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'long',
            timeStyle: 'short',
        });

        document.querySelectorAll('[data-device-time]').forEach((time) => {
            const date = new Date(time.dateTime);
            if (!Number.isNaN(date.getTime())) {
                time.textContent = localDateTimeFormatter.format(date);
            }
        });
    </script>
</body>
</html>
