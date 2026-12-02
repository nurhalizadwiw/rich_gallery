<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KatalogController extends Controller
{
    public function home(): View
    {
        $featuredProducts = $this->availableProducts()
            ->latest()
            ->limit(3)
            ->get();

        $this->addPhotoUrls($featuredProducts);

        return view('pelanggan.home', [
            'categories' => $this->categoryNames(),
            'featuredProducts' => $featuredProducts,
        ]);
    }

    public function categories(): View
    {
        return view('pelanggan.kategori', [
            'categories' => $this->categoryNames(),
        ]);
    }

    public function products(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:100'],
        ]);

        $query = $this->availableProducts()->orderBy('nama_produk');

        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('nama_produk', 'like', $term)
                    ->orWhere('deskripsi', 'like', $term);
            });
        }

        if (! empty($filters['kategori'])) {
            $category = $filters['kategori'];

            $query->whereRaw('LOWER(tipe_produk) != ?', ['custom'])
                ->where(function (Builder $builder) use ($category): void {
                    $builder->where('kategori', $category)
                        ->orWhereHas('relasiKategori', function (Builder $categoryQuery) use ($category): void {
                            $categoryQuery->where('nama_kategori', $category);
                        });
                });
        }

        $products = $query->paginate(12)->withQueryString();
        $this->addPhotoUrls($products->getCollection());

        return view('pelanggan.produk', [
            'produks' => $products,
            'categories' => $this->categoryNames(),
            'filters' => [
                'q' => trim($filters['q'] ?? ''),
                'kategori' => $filters['kategori'] ?? '',
            ],
        ]);
    }

    private function availableProducts(): Builder
    {
        return Produk::query()
            ->where('status_ketersediaan', 'Tersedia')
            ->where(function (Builder $builder): void {
                $builder->whereRaw('LOWER(tipe_produk) = ?', ['custom'])
                    ->orWhere('jumlah_stok', '>', 0);
            });
    }

    private function categoryNames(): Collection
    {
        $productCategories = Produk::query()
            ->whereNotNull('kategori')
            ->where('kategori', '<>', '')
            ->whereRaw('LOWER(tipe_produk) != ?', ['custom'])
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        return Kategori::query()
            ->orderBy('nama_kategori')
            ->pluck('nama_kategori')
            ->merge($productCategories)
            ->filter()
            ->unique()
            ->sort()
            ->values();
    }

    private function addPhotoUrls(iterable $products): void
    {
        foreach ($products as $product) {
            $product->setAttribute('photo_url', $this->photoUrl($product->foto));
        }
    }

    private function photoUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        return asset('images/produk/'.basename($path));
    }
}
