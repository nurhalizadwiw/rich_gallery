<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Workspace - Rich Gallery')</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        serif: ['"Playfair Display"', 'serif'],
                    },
                    colors: {
                        brand: {
                            50: '#fdf2f6',
                            100: '#fce7ef',
                            200: '#fbcfe0',
                            500: '#e14b7b',
                            600: '#c93664',
                            700: '#a3264d',
                            800: '#882242',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#fcf8f9] text-gray-800 font-sans antialiased">

    <div class="min-h-screen flex flex-col">
        @php($currentAdmin = Auth::guard('admin')->user())
        <!-- TOP NAVBAR -->
        <header class="bg-white border-b border-pink-100 h-16 px-6 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-3 w-60">
                <img src="{{ asset('images/logo.png') }}" alt="Logo Rich Gallery"
                     class="w-9 h-9 rounded-full object-contain bg-white">
                <div>
                    <h1 class="font-bold text-gray-900 leading-none">Rich Gallery</h1>
                    <span class="text-[10px] tracking-wider text-gray-400 uppercase font-semibold">Admin Workspace</span>
                </div>
            </div>

            <!-- Search Bar -->
            <div id="admin-search-container" class="flex-1 max-w-md mx-4 relative">
                <div class="relative">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input id="admin-search" type="search" autocomplete="off" placeholder="Cari pesanan, produk, atau pelanggan..."
                           aria-label="Cari pesanan, produk, atau pelanggan"
                           class="w-full pl-10 pr-4 py-2 text-sm bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:border-brand-500">
                </div>
                <div id="admin-search-results" role="listbox"
                     class="hidden absolute top-full left-0 right-0 mt-2 max-h-80 overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-lg z-50"></div>
            </div>

            <!-- Profile Info -->
            <div class="flex items-center gap-4">
                <div id="admin-notification-container" class="relative">
                    <button id="admin-notification-button" type="button" aria-label="Notifikasi" aria-controls="admin-notification-panel" aria-expanded="false"
                            class="relative rounded-lg p-2 text-gray-500 hover:bg-pink-50 hover:text-brand-500">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                        <span id="admin-notification-count" aria-live="polite"
                              class="hidden absolute -right-0.5 -top-0.5 min-w-4 rounded-full bg-red-500 px-1 text-[10px] font-bold leading-4 text-white"></span>
                    </button>
                    <div id="admin-notification-panel" class="hidden absolute right-0 top-full z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl">
                        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                            <h2 class="text-sm font-bold text-gray-800">Notifikasi</h2>
                            <span id="admin-notification-summary" class="text-[11px] text-gray-500">Memuat...</span>
                        </div>
                        <div id="admin-notification-list" class="max-h-96 overflow-y-auto"></div>
                        <p id="admin-notification-error" role="alert" class="hidden px-4 py-3 text-xs text-red-600"></p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full bg-pink-100 text-brand-700 flex items-center justify-center text-xs font-bold">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($currentAdmin->nama_admin, 0, 1)) }}
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-800">{{ $currentAdmin->nama_admin }}</p>
                        <p class="text-[10px] text-gray-400">{{ ucfirst($currentAdmin->role) }}</p>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex flex-1">
            @include('admin.partials.sidebar')

            <main class="flex-1 min-w-0 p-6 lg:p-8">
                @yield('content')
            </main>
        </div>
    </div>
    <script>
        (() => {
            const input = document.getElementById('admin-search');
            const results = document.getElementById('admin-search-results');
            const container = document.getElementById('admin-search-container');
            let timeout;
            let requestNumber = 0;

            if (!input || !results || !container) return;

            const showMessage = (message) => {
                results.replaceChildren();
                const item = document.createElement('p');
                item.className = 'px-4 py-3 text-sm text-gray-500';
                item.textContent = message;
                results.appendChild(item);
                results.classList.remove('hidden');
            };

            input.addEventListener('input', () => {
                window.clearTimeout(timeout);
                const query = input.value.trim();

                if (query.length < 2) {
                    results.classList.add('hidden');
                    results.replaceChildren();
                    return;
                }

                const currentRequest = ++requestNumber;
                timeout = window.setTimeout(async () => {
                    showMessage('Mencari...');

                    try {
                        const response = await fetch(`{{ route('admin.search') }}?q=${encodeURIComponent(query)}`, {
                            headers: { Accept: 'application/json' }
                        });

                        if (!response.ok) {
                            throw new Error(`Pencarian gagal (${response.status}).`);
                        }

                        const items = await response.json();
                        if (currentRequest !== requestNumber) return;

                        results.replaceChildren();
                        if (items.length === 0) {
                            showMessage('Tidak ada hasil yang cocok.');
                            return;
                        }

                        items.forEach((result) => {
                            const link = document.createElement('a');
                            link.href = result.url;
                            link.className = 'block border-b border-gray-100 px-4 py-3 last:border-0 hover:bg-pink-50';

                            const label = document.createElement('p');
                            label.className = 'text-sm font-semibold text-gray-800';
                            label.textContent = result.label;

                            const detail = document.createElement('p');
                            detail.className = 'mt-0.5 text-xs text-gray-500';
                            detail.textContent = `${result.type} · ${result.detail}`;

                            link.append(label, detail);
                            results.appendChild(link);
                        });
                        results.classList.remove('hidden');
                    } catch (error) {
                        if (currentRequest === requestNumber) {
                            showMessage(error.message || 'Pencarian gagal. Coba lagi.');
                        }
                    }
                }, 250);
            });

            document.addEventListener('click', (event) => {
                if (!container.contains(event.target)) {
                    results.classList.add('hidden');
                }
            });

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    results.classList.add('hidden');
                }
            });
        })();
    </script>
    <script>
        (() => {
            const container = document.getElementById('admin-notification-container');
            const button = document.getElementById('admin-notification-button');
            const panel = document.getElementById('admin-notification-panel');
            const badge = document.getElementById('admin-notification-count');
            const summary = document.getElementById('admin-notification-summary');
            const list = document.getElementById('admin-notification-list');
            const error = document.getElementById('admin-notification-error');
            let requestNumber = 0;

            if (!container || !button || !panel || !badge || !summary || !list || !error) return;

            function formatTimestamp(value) {
                return new Intl.DateTimeFormat('id-ID', {
                    dateStyle: 'medium',
                    timeStyle: 'short'
                }).format(new Date(value));
            }

            function renderNotifications(data) {
                const total = Number(data.total);
                badge.textContent = total > 99 ? '99+' : String(total);
                badge.classList.toggle('hidden', total === 0);
                button.setAttribute('aria-label', total ? `Notifikasi, ${total} belum ditangani` : 'Notifikasi, tidak ada yang menunggu');
                summary.textContent = `${total} perlu ditangani`;
                list.replaceChildren();

                if (!data.items.length) {
                    const empty = document.createElement('p');
                    empty.className = 'px-4 py-6 text-center text-sm text-gray-500';
                    empty.textContent = 'Tidak ada notifikasi yang perlu ditangani.';
                    list.appendChild(empty);
                    return;
                }

                data.items.forEach((notification) => {
                    const link = document.createElement('a');
                    link.href = notification.url;
                    link.className = 'block border-b border-gray-100 px-4 py-3 last:border-0 hover:bg-pink-50';

                    const title = document.createElement('p');
                    title.className = 'text-xs font-semibold text-gray-800';
                    title.textContent = notification.title;

                    const message = document.createElement('p');
                    message.className = 'mt-1 text-xs text-gray-600';
                    message.textContent = notification.message;

                    const timestamp = document.createElement('p');
                    timestamp.className = 'mt-1 text-[10px] text-gray-400';
                    timestamp.textContent = formatTimestamp(notification.timestamp);

                    link.append(title, message, timestamp);
                    list.appendChild(link);
                });
            }

            async function loadNotifications() {
                const currentRequest = ++requestNumber;
                error.textContent = '';
                error.classList.add('hidden');

                try {
                    const response = await fetch('{{ route('admin.notifications') }}', {
                        headers: { Accept: 'application/json' }
                    });
                    if (!response.ok) {
                        throw new Error(`Notifikasi gagal dimuat (${response.status}).`);
                    }

                    const data = await response.json();
                    if (currentRequest === requestNumber) renderNotifications(data);
                } catch (loadError) {
                    if (currentRequest === requestNumber) {
                        error.textContent = loadError.message || 'Notifikasi gagal dimuat.';
                        error.classList.remove('hidden');
                        summary.textContent = 'Gagal dimuat';
                    }
                }
            }

            button.addEventListener('click', () => {
                const isOpen = !panel.classList.contains('hidden');
                panel.classList.toggle('hidden', isOpen);
                button.setAttribute('aria-expanded', String(!isOpen));
                if (!isOpen) loadNotifications();
            });

            document.addEventListener('click', (event) => {
                if (!container.contains(event.target)) {
                    panel.classList.add('hidden');
                    button.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    panel.classList.add('hidden');
                    button.setAttribute('aria-expanded', 'false');
                }
            });

            loadNotifications();
            window.setInterval(loadNotifications, 60000);
        })();
    </script>
    @stack('scripts')
</body>
</html>