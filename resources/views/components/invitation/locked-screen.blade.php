@props(['invitation'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $invitation->title }} &mdash; Undangan Privat</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="flex min-h-screen items-center justify-center bg-gray-50 px-4 py-12 text-gray-900">
        <main class="flex w-full max-w-md flex-col gap-4 rounded-xl border border-gray-200 bg-white p-6 text-center shadow-sm">
            <p class="text-xs font-medium tracking-widest text-gray-500 uppercase">Undangan Privat</p>
            <h1 class="text-xl font-semibold">{{ $invitation->title }}</h1>
            <p class="text-sm text-gray-600">
                Halaman ini dilindungi oleh Guest Lock. Silakan buka tautan undangan pribadi Anda atau masukkan kode akses tamu.
            </p>

            <form method="GET" action="{{ url()->current() }}" class="flex flex-col gap-3 text-left">
                <label for="guest-access-token" class="text-sm font-medium text-gray-700">Kode Akses Tamu</label>
                <input
                    id="guest-access-token"
                    type="text"
                    name="k"
                    required
                    maxlength="24"
                    placeholder="Masukkan kode tamu"
                    class="min-h-11 rounded-md border border-gray-300 px-3 py-2 text-sm"
                >
                <button
                    type="submit"
                    class="min-h-11 rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white"
                >
                    Buka Undangan Privat
                </button>
            </form>
        </main>
    </body>
</html>
