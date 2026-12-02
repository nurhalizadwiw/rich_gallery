<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminKatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_hides_custom_category_and_displays_only_availability(): void
    {
        $this->actingAsAdmin();

        Produk::create([
            'nama_produk' => 'Custom Bouquet',
            'harga' => 45000,
            'kategori' => 'Fresh Flowers',
            'tipe_produk' => 'Custom',
            'jumlah_stok' => 12,
            'status_ketersediaan' => 'Tersedia',
        ]);
        Produk::create([
            'nama_produk' => 'Bouquet Snack',
            'harga' => 60000,
            'kategori' => 'Bouquet Snack',
            'tipe_produk' => 'Ready-stock',
            'jumlah_stok' => 3,
            'status_ketersediaan' => 'Tersedia',
        ]);

        $this->get('/admin/katalog')
            ->assertOk()
            ->assertSee('Custom Bouquet')
            ->assertSee('Mulai dari ')
            ->assertDontSee('12 buket')
            ->assertDontSee('3 buket')
            ->assertSee('Tersedia')
            ->assertViewHas('products', function ($products): bool {
                $customProduct = $products->firstWhere('name', 'Custom Bouquet');

                return $customProduct['category'] === null && $customProduct['price'] === 50000.0;
            });
    }

    public function test_storefront_hides_custom_category_and_stock_quantity(): void
    {
        Produk::create([
            'nama_produk' => 'Custom Bouquet',
            'harga' => 45000,
            'kategori' => 'Fresh Flowers',
            'tipe_produk' => 'Custom',
            'jumlah_stok' => 12,
            'status_ketersediaan' => 'Tersedia',
        ]);

        $this->get(route('pelanggan.produk.index'))
            ->assertOk()
            ->assertSee('Custom Bouquet')
            ->assertSee('Mulai dari Rp50.000')
            ->assertSee('Tersedia')
            ->assertDontSee('Fresh Flowers')
            ->assertDontSee('Stok:');
    }

    public function test_custom_product_starts_at_fifty_thousand_without_a_category(): void
    {
        $this->actingAsAdmin();

        $payload = [
            'nama_produk' => 'Custom Bouquet',
            'harga' => 49999,
            'tipe_produk' => 'Custom',
            'jumlah_stok' => 0,
            'status_ketersediaan' => 'Tersedia',
        ];

        $this->postJson('/admin/katalog', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('harga');

        $this->assertDatabaseCount('produk', 0);

        $this->postJson('/admin/katalog', array_merge($payload, ['harga' => 50000]))
            ->assertCreated()
            ->assertJsonPath('product.price', 50000)
            ->assertJsonPath('product.category', null)
            ->assertJsonPath('product.available', true);

        $this->assertDatabaseHas('produk', [
            'nama_produk' => 'Custom Bouquet',
            'harga' => 50000,
            'kategori' => null,
            'id_kategori' => null,
        ]);
    }

    public function test_product_api_uses_validated_fields_and_custom_price_rules(): void
    {
        $this->postJson('/api/produk', [
            'nama_produk' => 'Custom Bouquet',
            'harga' => 49999,
            'tipe_produk' => 'Custom',
            'jumlah_stok' => 0,
            'kategori' => 'Fresh Flowers',
            'unexpected_attribute' => 'must not be persisted',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('harga');

        $this->postJson('/api/produk', [
            'nama_produk' => 'Custom Bouquet',
            'harga' => 50000,
            'tipe_produk' => 'Custom',
            'jumlah_stok' => 0,
            'kategori' => 'Fresh Flowers',
            'unexpected_attribute' => 'must not be persisted',
        ])
            ->assertCreated()
            ->assertJsonPath('data.kategori', null);

        $this->assertDatabaseHas('produk', [
            'nama_produk' => 'Custom Bouquet',
            'harga' => 50000,
            'kategori' => null,
        ]);
        $this->assertDatabaseMissing('produk', [
            'nama_produk' => 'Custom Bouquet',
            'unexpected_attribute' => 'must not be persisted',
        ]);
    }

    public function test_catalog_saves_and_replaces_product_photos(): void
    {
        $this->actingAsAdmin();
        Storage::fake('public');

        $response = $this->postJson('/admin/katalog', [
            'nama_produk' => 'Mawar Pink',
            'harga' => 125000,
            'kategori' => 'Fresh Flowers',
            'tipe_produk' => 'Ready-stock',
            'jumlah_stok' => 4,
            'deskripsi' => 'Buket mawar segar.',
            'status_ketersediaan' => 'Tersedia',
            'foto' => UploadedFile::fake()->image('mawar-lama.jpg'),
        ])->assertCreated();

        $productId = $response->json('product.id');
        $oldPhotoPath = Produk::findOrFail($productId)->foto;
        Storage::disk('public')->assertExists($oldPhotoPath);

        $this->put("/admin/katalog/{$productId}", [
            'nama_produk' => 'Mawar Pink',
            'harga' => 130000,
            'kategori' => 'Fresh Flowers',
            'tipe_produk' => 'Ready-stock',
            'jumlah_stok' => 5,
            'deskripsi' => 'Foto dan harga diperbarui.',
            'status_ketersediaan' => 'Tersedia',
            'foto' => UploadedFile::fake()->image('mawar-baru.png'),
        ])->assertOk();

        $updatedPhotoPath = Produk::findOrFail($productId)->foto;
        $this->assertNotSame($oldPhotoPath, $updatedPhotoPath);
        Storage::disk('public')->assertMissing($oldPhotoPath);
        Storage::disk('public')->assertExists($updatedPhotoPath);
        $this->assertDatabaseHas('produk', [
            'id_produk' => $productId,
            'harga' => 130000,
            'jumlah_stok' => 5,
            'deskripsi' => 'Foto dan harga diperbarui.',
        ]);
    }

    public function test_catalog_rejects_non_image_uploads(): void
    {
        $this->actingAsAdmin();
        Storage::fake('public');

        $this->postJson('/admin/katalog', [
            'nama_produk' => 'Mawar Pink',
            'harga' => 125000,
            'kategori' => 'Fresh Flowers',
            'tipe_produk' => 'Ready-stock',
            'jumlah_stok' => 4,
            'status_ketersediaan' => 'Tersedia',
            'foto' => UploadedFile::fake()->create('bukan-gambar.txt', 10, 'text/plain'),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('foto');

        $this->assertDatabaseCount('produk', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_catalog_availability_toggle_is_persisted_and_respects_stock(): void
    {
        $this->actingAsAdmin();

        $product = Produk::create([
            'nama_produk' => 'Bouquet Snack',
            'harga' => 60000,
            'kategori' => 'Bouquet Snack',
            'tipe_produk' => 'Ready-stock',
            'jumlah_stok' => 0,
            'status_ketersediaan' => 'Tidak Tersedia',
        ]);

        $this->patchJson("/admin/katalog/{$product->id_produk}/availability", [
            'available' => true,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('available');

        $this->assertDatabaseHas('produk', [
            'id_produk' => $product->id_produk,
            'status_ketersediaan' => 'Tidak Tersedia',
        ]);

        $product->update(['jumlah_stok' => 1]);
        $this->patchJson("/admin/katalog/{$product->id_produk}/availability", [
            'available' => true,
        ])
            ->assertOk()
            ->assertJsonPath('product.available', true);

        $this->assertDatabaseHas('produk', [
            'id_produk' => $product->id_produk,
            'status_ketersediaan' => 'Tersedia',
        ]);
    }

    private function actingAsAdmin(): void
    {
        $admin = Admin::create([
            'nama_admin' => 'Admin Test',
            'email' => uniqid('admin-', true).'@example.test',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($admin, 'admin');
    }
}
