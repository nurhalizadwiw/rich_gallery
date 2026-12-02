<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Rich Gallery</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        serif: ['"Playfair Display"', 'serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-[#f9eff2] text-gray-800 font-sans antialiased min-h-screen flex items-center justify-center p-6">
    <div class="max-w-4xl w-4xl w-full grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
        <!-- Kiri: Logo & Nama Toko -->
        <div class="flex flex-col items-center text-center">
            <img src="{{ asset('images/logo.png') }}" alt="Logo Rich Gallery"
                 class="w-48 h-48 rounded-full object-contain bg-white shadow-lg mb-6 p-4">
            <h1 class="font-serif text-4xl text-gray-900 leading-tight">Toko Buket<br>Rich Gallery</h1>
        </div>

        <!-- Kanan: Form Login Admin -->
        <div class="bg-[#d65a7b] rounded-[2rem] p-8 md:p-10 text-white shadow-xl">
            <h2 class="font-serif text-3xl text-center font-bold mb-2">Login</h2>
            <p class="text-center text-pink-100 text-sm mb-8">Silahkan Masuk untuk Melanjutkan.</p>

            <form method="POST" action="{{ route('admin.login.store') }}">
                @csrf
                <div class="mb-4 relative">
                    <span class="absolute inset-y-0 left-4 flex items-center text-gray-700">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/></svg>
                    </span>
                    <input type="text" name="username" value="{{ old('username') }}" placeholder="Masukan Username / Email..." required autofocus
                           aria-label="Username atau email"
                           class="w-full rounded-full border border-gray-900/40 bg-white/20 py-3.5 pl-12 pr-4 text-white placeholder-pink-100 focus:bg-white/30 focus:outline-none">
                </div>

                <div class="mb-2 relative">
                    <span class="absolute inset-y-0 left-4 flex items-center text-gray-700">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                    </span>
                    <input type="password" name="password" placeholder="Password..." required
                           aria-label="Password"
                           class="w-full rounded-full border border-gray-900/40 bg-white/20 py-3.5 pl-12 pr-4 text-white placeholder-pink-100 focus:bg-white/30 focus:outline-none">
                </div>
                @error('username')
                    <p role="alert" class="mb-4 text-center text-sm text-white">{{ $message }}</p>
                @enderror

                <div class="mt-8 text-center">
                    <button type="submit" class="rounded-full bg-[#8e2d48] px-12 py-3 font-serif text-lg text-white shadow-md transition hover:bg-[#732138]">
                        Masuk
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>