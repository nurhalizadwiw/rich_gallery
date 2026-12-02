
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Katalog Buket - Rich Gallery</title>

    <style>
        
:root {
    --pink-dark: #c93664;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: linear-gradient(180deg, #fcf8f9 0%, #fdf2f6 100%);
    color: #1f2937;
}

.category {
    display: inline-block;
    background: #fce7ef;
    color: #a3264d;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    margin-bottom: 10px;
    font-weight: bold;
}

.navbar {
    background: rgba(255, 255, 255, 0.96);
    padding: 16px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 3px 15px rgba(201, 54, 100, 0.10);
    border-bottom: 1px solid #fce7ef;
}

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--pink-dark);
            font-size: 26px;
            font-weight: bold;
            }

        .logo img {
            width: 55px;
            height: 55px;
            object-fit: contain;
            border-radius: 50%;
            background: #ffffff;
        }   

.back {
    text-decoration: none;
    color: #c93664;
    font-weight: bold;
}

.container {
    padding: 30px 24px 70px;
    max-width: 1120px;
    margin: auto;
}

.title {
    text-align: center;
    padding: 35px 15px;
    margin-bottom: 28px;
    border-radius: 20px;
    background: linear-gradient(135deg, #fce7ef, #fdf2f6, #fbcfe0);
    border: 1px solid #fce7ef;
    box-shadow: 0 5px 18px rgba(201, 54, 100, 0.08);
}

.title h1 {
    font-family: Georgia, serif;
    font-size: 38px;
    color: #1f2937;
    margin-bottom: 10px;
}

.title p {
    color: #64748b;
    font-size: 16px;
}

.products {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    max-width: 900px;
    margin: auto;
}

.card {
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid #fce7ef;
    border-radius: 17px;
    overflow: hidden;
    box-shadow: 0 5px 18px rgba(201, 54, 100, 0.09);
    transition: transform 0.2s, box-shadow 0.2s;
}

.card:hover {
    transform: translateY(-4px);
    box-shadow: 0 9px 23px rgba(201, 54, 100, 0.15);
}

.photo {
    height: 190px;
    margin: 10px 10px 0;
    border-radius: 12px;
    background: linear-gradient(135deg, #fce7ef, #fdf2f6);
    display: flex;
    justify-content: center;
    align-items: center;
    color: #64748b;
    overflow: hidden;
}

.photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.card-content {
    padding: 15px;
}

.card h3 {
    margin-bottom: 8px;
    font-size: 17px;
    color: #1f2937;
}

.description {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 10px;
    line-height: 1.5;
}

.price {
    color: #c93664;
    font-weight: bold;
    font-size: 17px;
    margin-bottom: 7px;
}

.stock {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 13px;
}

.detail {
    display: block;
    text-align: center;
    background: linear-gradient(90deg, #e14b7b, #c93664);
    color: white;
    text-decoration: none;
    padding: 11px;
    border-radius: 25px;
    font-size: 14px;
    font-weight: bold;
}

.detail:hover {
    background: #a3264d;
}

.filters {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin: 0 auto 24px;
    max-width: 900px;
}

.filters input,
.filters select,
.filters button,
.filters a {
    min-height: 42px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 9px 12px;
    font: inherit;
}

.filters input {
    flex: 1 1 220px;
}

.filters select {
    flex: 1 1 180px;
    background: white;
}

.filters button {
    background: #c93664;
    color: white;
    cursor: pointer;
}

.filters a {
    display: inline-flex;
    align-items: center;
    color: #c93664;
    background: white;
}

.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}

.empty {
    grid-column: 1 / -1;
    text-align: center;
    background: white;
    padding: 35px;
    border-radius: 15px;
    border: 1px solid #fce7ef;
}

@media (max-width: 800px) {
    .products {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .title h1 {
        font-size: 32px;
    }
}

@media (max-width: 550px) {
    .products {
        grid-template-columns: 1fr;
    }

    .container {
        padding: 20px 15px 45px;
    }

    .title {
        padding: 28px 12px;
    }

    .title h1 {
        font-size: 28px;
    }

    .photo {
        height: 220px;
    }
}

    </style>
</head>

<body>

    <!-- Navbar halaman katalog -->
    <header class="navbar">
        <div class="logo">
        <img
                src="{{ asset('images/logo.png') }}"
                alt="Logo Rich Gallery"
                onerror="this.style.display='none'"
            >
            <span>Rich Gallery</span>
        </div>

        <a href="{{ route('pelanggan.home') }}" class="back">← Beranda</a>
    </header>

    <!-- Isi katalog produk -->
    <main class="container">

        <div class="title">
            <h1>Katalog Buket</h1>
            <p>Pilih buket untuk momen spesialmu</p>
        </div>

        <form class="filters" method="GET" action="{{ route('pelanggan.produk.index') }}">
            <label class="sr-only" for="search">Cari produk</label>
            <input
                id="search"
                type="search"
                name="q"
                value="{{ $filters['q'] }}"
                placeholder="Cari nama atau deskripsi produk"
            >

            <label class="sr-only" for="kategori">Pilih kategori</label>
            <select id="kategori" name="kategori">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected($filters['kategori'] === $category)>
                        {{ $category }}
                    </option>
                @endforeach
            </select>

            <button type="submit">Cari</button>
            @if ($filters['q'] !== '' || $filters['kategori'] !== '')
                <a href="{{ route('pelanggan.produk.index') }}">Hapus filter</a>
            @endif
        </form>

        <section class="products">

            <!-- Mengulang kartu untuk setiap produk dari database -->
            @forelse ($produks as $produk)
                @php
                    $isCustom = strtolower($produk->tipe_produk) === 'custom';
                @endphp

                <div class="card">

                    <div class="photo">
                        @if ($produk->photo_url)
                            <img
                                src="{{ $produk->photo_url }}"
                                alt="{{ $produk->nama_produk }}"
                            >
                        @else
                            Foto Buket
                        @endif
                    </div>

                    <div class="card-content">
                        @if (! $isCustom && $produk->kategori)
                            <p class="category">{{ $produk->kategori }}</p>
                        @endif
                        <h3>{{ $produk->nama_produk }}</h3>

                        <p class="description">
                            {{ $produk->deskripsi ?: 'Buket cantik dari Rich Gallery.' }}
                        </p>

                        <p class="price">
                            {{ $isCustom ? 'Mulai dari ' : '' }}Rp{{ number_format($isCustom ? max(50000, (float) $produk->harga) : $produk->harga, 0, ',', '.') }}
                        </p>

                        <p class="stock">
                            Tersedia
                        </p>

                        <a class="detail" href="{{ route('pelanggan.pesanan.create', $produk) }}">
                            Pesan sekarang
                        </a>
                    </div>

                </div>

            @empty

                <!-- Pesan jika belum ada produk aktif -->
                <div class="empty">
                    <h3>Produk belum tersedia</h3>
                    <p>Silakan cek kembali nanti.</p>
                </div>

            @endforelse

        </section>

        <div class="pagination">
            {{ $produks->links() }}
        </div>
    </main>

</body>
</html>