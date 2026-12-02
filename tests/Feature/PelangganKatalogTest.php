<?php

namespace Tests\Feature;

use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PelangganKatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_and_categories_read_product_data_without_changing_the_admin_entry(): void
    {
        $this->createProduct('Mawar Pink', 'Fresh Flowers', 125000);

        $this->get('/')->assertRedirect('/admin/login');

        $this->get('/pelanggan')
            ->assertOk()
            ->assertSee('Mawar Pink')
            ->assertSee('Fresh Flowers');

        $this->get('/pelanggan/kategori')
            ->assertOk()
            ->assertSee('Fresh Flowers')
            ->assertSee(route('pelanggan.produk.index', ['kategori' => 'Fresh Flowers']));
    }

    public function test_customer_catalog_only_lists_available_products_and_hides_stock_quantity(): void
    {
        $this->createProduct('Mawar Pink', 'Fresh Flowers', 125000, 'Ready-stock', 4);
        $this->createProduct('Stok Habis', 'Fresh Flowers', 90000, 'Ready-stock', 0);
        $this->createProduct('Produk Disembunyikan', 'Fresh Flowers', 100000, 'Ready-stock', 5, 'Tidak Tersedia');
        $this->createProduct('Custom Bouquet', null, 45000, 'Custom', 0);

        $this->get('/pelanggan/produk')
            ->assertOk()
            ->assertSee('Mawar Pink')
            ->assertSee('Custom Bouquet')
            ->assertSee(route('pelanggan.pesanan.create', Produk::query()->where('nama_produk', 'Mawar Pink')->firstOrFail()))
            ->assertSee('Mulai dari Rp50.000')
            ->assertSee('Tersedia')
            ->assertDontSee('Stok Habis')
            ->assertDontSee('Produk Disembunyikan')
            ->assertDontSee('4 buket');
    }

    public function test_customer_catalog_filters_products_by_search_and_category(): void
    {
        $this->createProduct('Mawar Pink', 'Fresh Flowers', 125000);
        $this->createProduct('Mawar Artificial', 'Artificial Flowers', 90000);

        $this->get('/pelanggan/produk?q=Mawar&kategori=Fresh%20Flowers')
            ->assertOk()
            ->assertSee('Mawar Pink')
            ->assertDontSee('Mawar Artificial');
    }

    private function createProduct(
        string $name,
        ?string $category,
        int $price,
        string $type = 'Ready-stock',
        int $stock = 3,
        string $availability = 'Tersedia',
    ): Produk {
        return Produk::create([
            'nama_produk' => $name,
            'harga' => $price,
            'kategori' => $category,
            'tipe_produk' => $type,
            'jumlah_stok' => $stock,
            'status_ketersediaan' => $availability,
        ]);
    }
}
