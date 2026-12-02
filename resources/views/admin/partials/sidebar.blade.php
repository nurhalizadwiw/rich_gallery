<aside class="w-60 bg-[#e44c7a] text-white flex flex-col justify-between p-4 shrink-0">
    <div>
        <p class="text-[10px] uppercase tracking-wider text-pink-200 font-semibold px-3 mb-3">Menu Utama</p>
        <nav class="space-y-1.5">
            <a href="{{ url('/admin/dashboard') }}" 
               class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition {{ Request::is('admin/dashboard') ? 'bg-white text-brand-600 font-semibold shadow-sm' : 'text-white hover:bg-white/10' }}">
                Dashboard
            </a>
            <a href="{{ url('/admin/pesanan') }}" 
               class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition {{ Request::is('admin/pesanan') ? 'bg-white text-brand-600 font-semibold shadow-sm' : 'text-white hover:bg-white/10' }}">
                Pesanan
            </a>
            <a href="{{ url('/admin/katalog') }}" 
               class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition {{ Request::is('admin/katalog') ? 'bg-white text-brand-600 font-semibold shadow-sm' : 'text-white hover:bg-white/10' }}">
                Katalog
            </a>
            <a href="{{ url('/admin/pembayaran') }}" 
               class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm transition {{ Request::is('admin/pembayaran') ? 'bg-white text-brand-600 font-semibold shadow-sm' : 'text-white hover:bg-white/10' }}">
                <span>Pembayaran</span>
                @if ($pendingPaymentCount > 0)
                    <span class="rounded-full bg-brand-100 px-2 py-0.5 text-xs font-bold text-brand-600">{{ $pendingPaymentCount }}</span>
                @endif
            </a>
        </nav>
    </div>

    <!-- Sidebar Footer -->
    <div class="space-y-3 pt-6 border-t border-pink-400/40">
        <a href="#" class="flex items-center gap-2 text-xs text-pink-100 hover:text-white px-2">Pusat bantuan</a>
        <a href="{{ url('/') }}" class="flex items-center gap-2 text-xs text-pink-100 hover:text-white px-2">Lihat storefront</a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="px-2 text-xs text-pink-100 hover:text-white">Keluar</button>
        </form>
        <div class="bg-white rounded-xl p-3 text-gray-800">
            <p class="text-xs font-bold">Jl. Olahraga No. 27 (Sport Center), Karanganyar, Indramayu</p>
            <p class="text-[11px] text-gray-500">Buka 09.00 – 18.00 WIB</p>
        </div>
    </div>
</aside>