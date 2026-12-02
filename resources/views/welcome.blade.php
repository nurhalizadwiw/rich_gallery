<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Rich Gallery</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        <!-- Styles / Scripts (Terhubung ke Vite) -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-50 text-gray-900 antialiased flex items-center justify-center min-h-screen">

        <div class="text-center p-8 bg-white shadow-md rounded-xl max-w-lg w-full border border-gray-200">
            <h1 class="text-3xl font-bold text-indigo-600 mb-2">Rich Gallery</h1>
            <p class="text-gray-600 mb-6">Frontend dan Backend Laravel Anda sudah berhasil tersambung dengan sempurna!</p>
            
            <a href="#" class="inline-block bg-indigo-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-indigo-700 transition">
                Mulai
            </a>
        </div>

    </body>
</html>