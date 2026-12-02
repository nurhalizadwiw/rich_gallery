
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Rich Gallery')</title>

    <style>
        :root {
            --customer-brand: #e14b7b;
            --customer-brand-dark: #c93664;
            --customer-brand-deep: #a3264d;
            --customer-pink-50: #fdf2f6;
            --customer-pink-100: #fce7ef;
            --customer-pink-200: #fbcfe0;
            --customer-background: #fcf8f9;
            --customer-text: #1f2937;
            --customer-muted: #64748b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: var(--customer-background);
            color: var(--customer-text);
            line-height: 1.6;
        }

        a {
            text-decoration: none;
        }

        img {
            max-width: 100%;
        }

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
        }

        .btn-primary {
            display: inline-block;
            background-color: var(--customer-brand);
            color: white;
            padding: 12px 24px;
            border-radius: 25px;
            transition: 0.3s;
        }

        .btn-primary:hover {
            background-color: var(--customer-brand-dark);
        }
    </style>

    @stack('styles')
</head>
<body>

    {{-- Navbar --}}
    @include('pelanggan.layouts.nav')

    {{-- Konten halaman --}}
    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    @include('pelanggan.layouts.footer')

    @stack('scripts')
</body>
</html>