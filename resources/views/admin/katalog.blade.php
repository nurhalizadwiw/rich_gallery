@extends('admin.layouts.app')

@section('title', 'Kelola Katalog - Rich Gallery')

@section('content')
<script id="katalog-products-data" type="application/json">@json($products, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>

<div x-data="katalogApp()" data-store-url="{{ route('admin.katalog.store') }}"
     data-availability-url="{{ url('/admin/katalog') }}" class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Kelola produk</h2>
            <p class="text-xs text-gray-500">Rawat koleksi buket, stok, dan ketersediaan katalog.</p>
        </div>
        <button type="button" @click="openEditModal(null)"
                class="rounded-xl bg-brand-500 px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-brand-600">
            + Tambah produk
        </button>
    </div>

    <p x-show="feedbackMessage" x-text="feedbackMessage" role="status"
       :class="feedbackIsError ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'"
       class="rounded-xl p-3 text-sm"></p>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="flex items-center gap-4 rounded-2xl border border-gray-100 bg-white p-4">
            <span class="text-2xl font-bold text-brand-600">{{ number_format($summary['total']) }}</span>
            <span class="text-xs text-gray-500">Total produk</span>
        </div>
        <div class="flex items-center gap-4 rounded-2xl border border-gray-100 bg-white p-4">
            <span class="text-2xl font-bold text-emerald-600">{{ number_format($summary['available']) }}</span>
            <span class="text-xs text-gray-500">Produk tersedia</span>
        </div>
        <div class="flex items-center gap-4 rounded-2xl border border-gray-100 bg-white p-4">
            <span class="text-2xl font-bold text-red-500">{{ number_format($summary['unavailable']) }}</span>
            <span class="text-xs text-gray-500">Tidak tersedia</span>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav aria-label="Filter kategori" class="flex flex-wrap gap-2">
            <a href="{{ route('admin.katalog.index', request()->except('category')) }}"
               @class([
                   'rounded-full border px-3.5 py-1.5 text-xs font-semibold',
                   'border-brand-500 bg-brand-500 text-white' => $filters['category'] === '',
                   'border-gray-200 bg-white text-gray-600' => $filters['category'] !== '',
               ])>Semua kategori</a>
            @foreach ($categories as $category)
                <a href="{{ route('admin.katalog.index', array_merge(request()->except('category'), ['category' => $category])) }}"
                   @class([
                       'rounded-full border px-3.5 py-1.5 text-xs',
                       'border-brand-500 bg-brand-500 font-semibold text-white' => $filters['category'] === $category,
                       'border-gray-200 bg-white font-medium text-gray-600' => $filters['category'] !== $category,
                   ])>{{ $category }}</a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.katalog.index') }}" class="flex gap-2">
            @if ($filters['category'] !== '')
                <input type="hidden" name="category" value="{{ $filters['category'] }}">
            @endif
            <label class="sr-only" for="catalog-search">Cari produk</label>
            <input id="catalog-search" type="search" name="q" value="{{ $filters['q'] }}"
                   placeholder="Cari nama atau deskripsi produk..."
                   class="w-64 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs focus:border-brand-500 focus:outline-none">
            <button type="submit"
                    class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold hover:bg-gray-50">
                Cari
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <template x-for="prod in products" :key="prod.id">
            <article class="flex flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                <div class="flex h-44 items-center justify-center overflow-hidden bg-pink-50 text-sm font-semibold text-brand-500">
                    <template x-if="prod.photoUrl">
                        <img :src="prod.photoUrl" :alt="prod.name" class="h-full w-full object-cover">
                    </template>
                    <span x-show="!prod.photoUrl">Foto Buket</span>
                </div>
                <div class="flex flex-1 flex-col justify-between p-5">
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2 text-[11px] text-gray-400">
                            <span x-show="prod.category" x-text="prod.category"></span>
                            <span class="ml-auto rounded-full bg-gray-100 px-2 py-0.5 font-medium text-gray-600"
                                  x-text="'• ' + prod.type"></span>
                        </div>
                        <h3 class="text-base font-bold text-gray-900" x-text="prod.name"></h3>
                        <p class="mt-0.5 text-sm font-bold text-brand-600"
                           x-text="(prod.type === 'Custom' ? 'Mulai dari ' : '') + formatMoney(prod.price)"></p>
                    </div>

                    <div class="mt-4 border-t border-gray-100 pt-3">
                        <div class="mb-3 flex items-center justify-between">
                            <p class="text-xs font-semibold"
                               :class="prod.available ? 'text-gray-800' : 'text-red-500'"
                               x-text="prod.available ? 'Tersedia' : 'Tidak tersedia'"></p>
                            <button type="button" @click="toggleAvailability(prod)" :disabled="prod.updating"
                                    :aria-label="prod.available ? 'Tandai tidak tersedia' : 'Tandai tersedia'"
                                    :aria-pressed="prod.available"
                                    :class="prod.available ? 'bg-brand-500' : 'bg-gray-300'"
                                    class="relative h-5 w-10 rounded-full transition disabled:opacity-60">
                                <span :class="prod.available ? 'translate-x-5' : 'translate-x-1'"
                                      class="absolute left-0 top-0.5 h-3.5 w-3.5 rounded-full bg-white transition"></span>
                            </button>
                        </div>
                        <button type="button" @click="openEditModal(prod)"
                                class="w-full rounded-xl border border-gray-200 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                            Edit produk
                        </button>
                    </div>
                </div>
            </article>
        </template>

        <div x-show="products.length === 0" class="col-span-full rounded-2xl border border-dashed border-gray-200 bg-white p-10 text-center">
            <p class="font-semibold text-gray-700">Produk tidak ditemukan</p>
            <p class="mt-1 text-xs text-gray-500">Coba kata kunci atau kategori lain.</p>
        </div>
    </div>

    <template x-teleport="body">
        <div x-show="modalProductOpen" x-cloak @keydown.escape.window="modalProductOpen = false"
             @click.self="modalProductOpen = false"
             class="fixed inset-0 z-50 flex h-screen w-screen items-center justify-center bg-black/40 p-4 backdrop-blur-sm">
            <form @submit.prevent="saveProduct"
                  class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl md:p-8">
                <div class="flex items-start justify-between border-b pb-4">
                    <div>
                        <span class="text-[11px] font-bold uppercase text-brand-500">Katalog produk</span>
                        <h3 class="text-xl font-bold text-gray-900" x-text="editingProduct.id ? 'Edit produk' : 'Tambah produk baru'"></h3>
                        <p class="text-xs text-gray-500">Perbarui detail buket yang tampil di katalog.</p>
                    </div>
                    <button type="button" @click="modalProductOpen = false" aria-label="Tutup form"
                            class="text-xl font-bold text-gray-400 hover:text-gray-700">✕</button>
                </div>

                <p x-show="formError" x-text="formError" role="alert"
                   class="mt-4 rounded-xl bg-red-50 p-3 text-xs text-red-700"></p>

                <div class="grid grid-cols-1 gap-6 py-5 text-xs md:grid-cols-12">
                    <div class="space-y-3 md:col-span-5">
                        <p class="font-bold text-gray-700">Foto produk</p>
                        <div class="flex h-56 items-center justify-center overflow-hidden rounded-2xl border border-pink-100 bg-pink-50 text-sm text-brand-500">
                            <template x-if="previewUrl">
                                <img :src="previewUrl" alt="Preview foto produk" class="h-full w-full object-cover">
                            </template>
                            <span x-show="!previewUrl">Preview Foto</span>
                        </div>
                        <label class="block cursor-pointer rounded-xl border-2 border-dashed border-brand-200 p-3 text-center hover:bg-brand-50/50">
                            <span class="block font-bold text-brand-600">Unggah / ganti foto</span>
                            <span class="text-[10px] text-gray-400">JPG, PNG, WEBP · maks. 5 MB</span>
                            <input type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                   @change="handlePhotoChange($event)" class="sr-only">
                        </label>
                    </div>

                    <div class="space-y-3.5 md:col-span-7">
                        <div>
                            <label for="product-name" class="mb-1 block font-bold text-gray-700">Nama produk *</label>
                            <input id="product-name" type="text" x-model="editingProduct.name" maxlength="255" required
                                   class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 font-medium">
                        </div>
                        <div>
                            <label for="product-price" class="mb-1 block font-bold text-gray-700"
                                   x-text="editingProduct.type === 'Custom' ? 'Harga mulai dari (Rp) *' : 'Harga (Rp) *'"></label>
                            <input id="product-price" type="number" x-model.number="editingProduct.price"
                                   :min="editingProduct.type === 'Custom' ? 50000 : 0"
                                   step="1000" required
                                   class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 font-medium">
                            <p x-show="editingProduct.type === 'Custom'" class="mt-1 text-[10px] text-gray-400">
                                Harga awal Custom Bouquet minimal Rp50.000.
                            </p>
                        </div>
                        <div x-show="editingProduct.type !== 'Custom'">
                            <label for="product-category" class="mb-1 block font-bold text-gray-700">Kategori *</label>
                            <select id="product-category" x-model="editingProduct.category"
                                    :required="editingProduct.type !== 'Custom'"
                                    class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5">
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category }}">{{ $category }}</option>
                                @endforeach
                                @if ($categories->isEmpty())
                                    <option value="Fresh Flowers">Fresh Flowers</option>
                                    <option value="Artificial Flowers">Artificial Flowers</option>
                                    <option value="Bouquet Snack">Bouquet Snack</option>
                                    <option value="Graduation">Graduation</option>
                                    <option value="Hot Air Balon">Hot Air Balon</option>
                                @endif
                            </select>
                        </div>
                        <div>
                            <span class="mb-1 block font-bold text-gray-700">Tipe produk *</span>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="setProductType('Ready-stock')"
                                        :class="editingProduct.type === 'Ready-stock' ? 'border-brand-500 bg-brand-50 font-bold text-brand-700' : 'border-gray-200'"
                                        class="rounded-xl border py-2 text-center">Ready-stock</button>
                                <button type="button" @click="setProductType('Custom')"
                                        :class="editingProduct.type === 'Custom' ? 'border-brand-500 bg-brand-50 font-bold text-brand-700' : 'border-gray-200'"
                                        class="rounded-xl border py-2 text-center">Custom</button>
                            </div>
                        </div>
                        <div>
                            <label for="product-stock" class="mb-1 block font-bold text-gray-700">Jumlah stok</label>
                            <input id="product-stock" type="number" x-model.number="editingProduct.stock"
                                   min="0" step="1" required
                                   class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5">
                        </div>
                        <div>
                            <label for="product-description" class="mb-1 block font-bold text-gray-700">Deskripsi singkat</label>
                            <textarea id="product-description" rows="2" x-model="editingProduct.description" maxlength="2000"
                                      class="w-full rounded-xl border border-gray-200 px-3.5 py-2"></textarea>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-2xl bg-brand-50 p-4">
                    <div>
                        <p class="text-xs font-bold text-gray-900">Tersedia di katalog</p>
                        <p class="text-[11px] text-gray-500">Atur apakah produk dapat dipilih pelanggan.</p>
                    </div>
                    <button type="button" @click="editingProduct.available = !editingProduct.available"
                            :class="editingProduct.available ? 'bg-brand-500' : 'bg-gray-300'"
                            :aria-pressed="editingProduct.available"
                            class="relative h-6 w-11 rounded-full transition">
                        <span :class="editingProduct.available ? 'translate-x-6' : 'translate-x-1'"
                              class="absolute left-0 top-1 h-4 w-4 rounded-full bg-white transition"></span>
                    </button>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                    <span class="text-[11px] text-gray-400">* Kolom wajib diisi</span>
                    <div class="flex gap-3">
                        <button type="button" @click="modalProductOpen = false"
                                class="rounded-xl border border-gray-200 px-5 py-2.5 text-xs font-semibold">Batal</button>
                        <button type="submit" :disabled="saving"
                                class="rounded-xl bg-brand-500 px-5 py-2.5 text-xs font-bold text-white hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60"
                                x-text="saving ? 'Menyimpan...' : '✓ Simpan produk'"></button>
                    </div>
                </div>
            </form>
        </div>
    </template>
</div>
@endsection

@push('scripts')
<script>
    function katalogApp() {
        return {
            products: [],
            storeUrl: '',
            availabilityUrl: '',
            modalProductOpen: false,
            editingProduct: {},
            selectedPhoto: null,
            previewUrl: null,
            saving: false,
            formError: '',
            feedbackMessage: '',
            feedbackIsError: false,
            init() {
                this.products = JSON.parse(document.getElementById('katalog-products-data').textContent);
                this.storeUrl = this.$el.dataset.storeUrl;
                this.availabilityUrl = this.$el.dataset.availabilityUrl;
            },
            openEditModal(product) {
                this.editingProduct = product
                    ? { ...product }
                    : {
                        id: null,
                        name: '',
                        price: 50000,
                        category: this.products.find(item => item.category)?.category || '',
                        type: 'Ready-stock',
                        stock: 1,
                        available: true,
                        description: '',
                        photoUrl: null
                    };
                this.selectedPhoto = null;
                this.previewUrl = this.editingProduct.photoUrl;
                this.formError = '';
                this.modalProductOpen = true;
            },
            setProductType(type) {
                this.editingProduct.type = type;
                if (type === 'Custom') {
                    this.editingProduct.category = null;
                    this.editingProduct.price = Math.max(Number(this.editingProduct.price) || 0, 50000);
                } else if (!this.editingProduct.category) {
                    this.editingProduct.category = this.products.find(item => item.category)?.category || '';
                }
            },
            handlePhotoChange(event) {
                const file = event.target.files[0];
                if (!file) return;

                this.formError = '';
                this.selectedPhoto = file;
                const reader = new FileReader();
                reader.onload = () => {
                    this.previewUrl = reader.result;
                };
                reader.onerror = () => {
                    this.formError = 'Foto tidak dapat dibaca. Coba pilih file lain.';
                };
                reader.readAsDataURL(file);
            },
            formatMoney(value) {
                return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
            },
            async toggleAvailability(product) {
                const desiredAvailability = !product.available;
                if (desiredAvailability && product.type !== 'Custom' && product.stock < 1) {
                    this.feedbackMessage = 'Isi jumlah stok terlebih dahulu sebelum menandai produk tersedia.';
                    this.feedbackIsError = true;
                    return;
                }

                product.updating = true;
                this.feedbackMessage = '';
                try {
                    const response = await fetch(`${this.availabilityUrl}/${product.id}/availability`, {
                        method: 'PATCH',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ available: desiredAvailability })
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        const validationMessage = Object.values(result.errors || {}).flat()[0];
                        throw new Error(validationMessage || result.message || 'Ketersediaan produk gagal diperbarui.');
                    }

                    product.available = result.product.available;
                    this.feedbackMessage = result.message;
                    this.feedbackIsError = false;
                } catch (error) {
                    this.feedbackMessage = error.message || 'Ketersediaan produk gagal diperbarui.';
                    this.feedbackIsError = true;
                } finally {
                    product.updating = false;
                }
            },
            async saveProduct() {
                if (this.saving) return;

                this.saving = true;
                this.formError = '';
                const formData = new FormData();
                formData.append('nama_produk', this.editingProduct.name);
                formData.append('harga', this.editingProduct.price);
                formData.append('kategori', this.editingProduct.type === 'Custom' ? '' : (this.editingProduct.category || ''));
                formData.append('tipe_produk', this.editingProduct.type);
                formData.append('jumlah_stok', this.editingProduct.stock);
                formData.append('deskripsi', this.editingProduct.description || '');
                formData.append('status_ketersediaan', this.editingProduct.available ? 'Tersedia' : 'Tidak Tersedia');
                if (this.selectedPhoto) formData.append('foto', this.selectedPhoto);

                const isUpdate = Boolean(this.editingProduct.id);
                const url = isUpdate ? `${this.storeUrl}/${this.editingProduct.id}` : this.storeUrl;
                if (isUpdate) formData.append('_method', 'PUT');

                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: formData
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        const validationMessage = Object.values(result.errors || {}).flat()[0];
                        throw new Error(validationMessage || result.message || 'Produk gagal disimpan.');
                    }

                    window.location.reload();
                } catch (error) {
                    this.formError = error.message || 'Produk gagal disimpan.';
                } finally {
                    this.saving = false;
                }
            }
        };
    }
</script>
@endpush