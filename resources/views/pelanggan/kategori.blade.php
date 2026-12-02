@extends('pelanggan.layouts.app')

@section('title', 'Kategori Buket - Rich Gallery')

@push('styles')
<style>
    .category-page {
        padding: 60px 0 80px;
        background: #fcf8f9;
        min-height: 70vh;
    }

    .category-heading {
        text-align: center;
        margin-bottom: 45px;
    }

    .category-heading .subtitle {
        color: #e14b7b;
        font-size: 13px;
        font-weight: bold;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-bottom: 10px;
    }

    .category-heading h1 {
        font-family: 'Playfair Display', serif;
        font-size: 38px;
        margin-bottom: 12px;
        color: #1f2937;
    }

    .category-heading p {
        max-width: 600px;
        margin: auto;
        color: #64748b;
        font-size: 15px;
    }

    .category-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 25px;
        align-items: stretch;
    }

    .category-card {
        display: flex;
        flex-direction: column;
        min-width: 0;
        background: #FFFFFF;
        border: 1px solid #fce7ef;
        border-radius: 18px;
        padding: 14px;
        text-align: left;
        box-shadow: 0 5px 18px rgba(201, 54, 100, 0.06);
        overflow: hidden;
        transition: transform 0.3s, box-shadow 0.3s;
    }

    .category-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 28px rgba(201, 54, 100, 0.12);
    }

    .category-photo {
        width: 100%;
        height: 220px;
        flex-shrink: 0;
        overflow: hidden;
        background: linear-gradient(135deg, #fce7ef, #fdf2f6);
        border-radius: 12px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #c93664;
        font-size: 13px;
        text-align: center;
    }

    .category-photo img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
    }

    .category-info {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        flex-grow: 1;
        padding: 0 5px 5px;
    }

    .category-card h2 {
        font-family: 'Playfair Display', serif;
        font-size: 21px;
        line-height: 1.4;
        margin: 0 0 8px;
        color: #1f2937;
    }

    .category-card p {
        font-size: 13px;
        line-height: 1.7;
        color: #64748b;
        margin: 0 0 18px;
        flex-grow: 1;
    }

    .category-card .category-button {
        display: inline-block;
        background: #e14b7b;
        color: white;
        padding: 10px 20px;
        border-radius: 25px;
        font-size: 13px;
        font-weight: 600;
        margin-top: auto;
        transition: background 0.3s;
    }

    .category-card .category-button:hover {
        background: #c93664;
    }

    @media (max-width: 900px) {
        .category-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {
        .category-page {
            padding: 40px 0 55px;
        }

        .category-heading h1 {
            font-size: 30px;
        }

        .category-grid {
            grid-template-columns: 1fr;
            gap: 18px;
        }

        .category-photo {
            height: 240px;
        }
    }
</style>
@endpush

@section('content')

<section class="category-page">
    <div class="container">

        <div class="category-heading">
            <p class="subtitle">Rich Gallery Collection</p>

            <h1>Kategori Buket</h1>

            <p>
                Temukan berbagai pilihan buket dan hadiah spesial
                untuk merayakan setiap momen berharga.
            </p>
        </div>

        <div class="category-grid">
            @forelse ($categories as $category)
                <article class="category-card">
                    <div class="category-photo">
                        <span>{{ $category }}</span>
                    </div>

                    <div class="category-info">
                        <h2>{{ $category }}</h2>
                        <p>Lihat pilihan buket {{ strtolower($category) }} yang tersedia di Rich Gallery.</p>

                        <a href="{{ route('pelanggan.produk.index', ['kategori' => $category]) }}"
                           class="category-button">
                            Lihat Produk &rarr;
                        </a>
                    </div>
                </article>
            @empty
                <div class="category-card">
                    <div class="category-info">
                        <h2>Belum ada kategori</h2>
                        <p>Kategori akan muncul setelah produk tersedia di katalog.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>

@endsection 