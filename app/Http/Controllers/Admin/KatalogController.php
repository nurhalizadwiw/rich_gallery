<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class KatalogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
        ]);
        $query = Produk::query()->orderBy('nama_produk');

        if (! empty($filters['q'])) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('nama_produk', 'like', $term)
                    ->orWhere('deskripsi', 'like', $term);
            });
        }

        if (! empty($filters['category'])) {
            $query->where('kategori', $filters['category'])
                ->whereRaw('LOWER(tipe_produk) != ?', ['custom']);
        }

        $products = $query->get();
        $categories = Produk::query()
            ->whereNotNull('kategori')
            ->where('kategori', '<>', '')
            ->whereRaw('LOWER(tipe_produk) != ?', ['custom'])
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori')
            ->merge(Kategori::query()->orderBy('nama_kategori')->pluck('nama_kategori'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $catalogProducts = $products->map(fn (Produk $product) => $this->productData($product))->values();
        $availableCount = Produk::query()
            ->where('status_ketersediaan', 'Tersedia')
            ->where(function (Builder $builder): void {
                $builder->whereRaw('LOWER(tipe_produk) = ?', ['custom'])
                    ->orWhere('jumlah_stok', '>', 0);
            })
            ->count();

        return view('admin.katalog', [
            'products' => $catalogProducts,
            'categories' => $categories,
            'filters' => [
                'q' => trim($filters['q'] ?? ''),
                'category' => $filters['category'] ?? '',
            ],
            'summary' => [
                'total' => Produk::query()->count(),
                'available' => $availableCount,
                'unavailable' => Produk::query()->count() - $availableCount,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedProduct($request);
        $photoPath = $this->storePhoto($request);

        try {
            $product = DB::transaction(function () use ($validated, $photoPath): Produk {
                $product = new Produk;
                $this->fillProduct($product, $validated, $photoPath);
                $product->save();

                return $product;
            });
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Produk berhasil ditambahkan.',
            'product' => $this->productData($product),
        ], 201);
    }

    public function update(Request $request, Produk $produk): JsonResponse
    {
        $validated = $this->validatedProduct($request);
        $photoPath = $this->storePhoto($request);
        $oldPhotoPath = $photoPath !== null ? $produk->foto : null;

        try {
            $product = DB::transaction(function () use ($produk, $validated, $photoPath): Produk {
                $product = Produk::query()
                    ->whereKey($produk->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->fillProduct($product, $validated, $photoPath);
                $product->save();

                return $product;
            });
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }

        if ($oldPhotoPath !== null && ! Storage::disk('public')->delete($oldPhotoPath)) {
            Log::warning('Produk berhasil diperbarui, tetapi foto lama tidak dapat dihapus.', [
                'product_id' => $product->id_produk,
                'photo_path' => $oldPhotoPath,
            ]);
        }

        return response()->json([
            'message' => 'Produk berhasil diperbarui.',
            'product' => $this->productData($product),
        ]);
    }

    public function updateAvailability(Request $request, Produk $produk): JsonResponse
    {
        $validated = $request->validate([
            'available' => ['required', 'boolean'],
        ]);

        $available = (bool) $validated['available'];
        if ($available && ! $this->isCustom($produk) && $produk->jumlah_stok < 1) {
            throw ValidationException::withMessages([
                'available' => 'Stok harus lebih dari 0 agar produk ready-stock dapat ditampilkan sebagai tersedia.',
            ]);
        }

        $produk->update([
            'status_ketersediaan' => $available ? 'Tersedia' : 'Tidak Tersedia',
        ]);

        return response()->json([
            'message' => 'Ketersediaan produk berhasil diperbarui.',
            'product' => $this->productData($produk->refresh()),
        ]);
    }

    private function validatedProduct(Request $request): array
    {
        $type = $request->input('tipe_produk');

        $validated = $request->validate([
            'nama_produk' => ['required', 'string', 'max:255'],
            'harga' => [
                'required',
                'numeric',
                'min:0',
                Rule::when($type === 'Custom', ['min:50000']),
            ],
            'kategori' => [
                Rule::requiredIf($type !== 'Custom'),
                'nullable',
                'string',
                'max:100',
            ],
            'tipe_produk' => ['required', Rule::in(['Ready-stock', 'Custom'])],
            'jumlah_stok' => ['required', 'integer', 'min:0', 'max:1000000'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'status_ketersediaan' => ['required', Rule::in(['Tersedia', 'Tidak Tersedia'])],
            'foto' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        if ($validated['tipe_produk'] === 'Ready-stock'
            && $validated['status_ketersediaan'] === 'Tersedia'
            && $validated['jumlah_stok'] < 1) {
            throw ValidationException::withMessages([
                'jumlah_stok' => 'Stok harus lebih dari 0 agar produk ready-stock dapat ditampilkan sebagai tersedia.',
            ]);
        }

        return $validated;
    }

    private function fillProduct(Produk $product, array $validated, ?string $photoPath): void
    {
        $isCustom = $validated['tipe_produk'] === 'Custom';
        $category = $isCustom ? null : $validated['kategori'];

        $product->fill([
            'id_kategori' => $category
                ? Kategori::query()->where('nama_kategori', $category)->value('id_kategori')
                : null,
            'nama_produk' => $validated['nama_produk'],
            'harga' => $validated['harga'],
            'kategori' => $category,
            'tipe_produk' => $validated['tipe_produk'],
            'jumlah_stok' => $validated['jumlah_stok'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'status_ketersediaan' => $validated['status_ketersediaan'],
        ]);

        if ($photoPath !== null) {
            $product->foto = $photoPath;
        }
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('foto')) {
            return null;
        }

        $path = $request->file('foto')->store('products', 'public');
        if ($path === false) {
            throw new \RuntimeException('Foto produk tidak dapat disimpan. Periksa izin folder penyimpanan.');
        }

        return $path;
    }

    private function productData(Produk $product): array
    {
        $isCustom = $this->isCustom($product);
        $available = $product->status_ketersediaan === 'Tersedia'
            && ($isCustom || $product->jumlah_stok > 0);

        return [
            'id' => $product->id_produk,
            'name' => $product->nama_produk,
            'price' => $isCustom ? (float) max(50000, (float) $product->harga) : (float) $product->harga,
            'category' => $isCustom ? null : $product->kategori,
            'type' => $isCustom ? 'Custom' : 'Ready-stock',
            'stock' => (int) $product->jumlah_stok,
            'available' => $available,
            'description' => $product->deskripsi,
            'photoUrl' => $this->photoUrl($product->foto),
        ];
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

    private function isCustom(Produk $product): bool
    {
        return Str::lower($product->tipe_produk) === 'custom';
    }
}
