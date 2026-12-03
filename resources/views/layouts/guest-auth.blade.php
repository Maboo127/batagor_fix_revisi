@php
    $defaultTheme = \App\Models\BusinessSetting::getValue('default_theme', 'light');
    $businessName = \App\Models\BusinessSetting::getValue('business_name', 'Batagor & Siomay Pak No');
@endphp
<!DOCTYPE html>
<html lang="id" data-default-theme="{{ $defaultTheme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi') — {{ $businessName }}</title>
    <script>
        (function () {
            const def = document.documentElement.dataset.defaultTheme || 'light';
            const saved = localStorage.getItem('pakno_theme') || def;
            if (saved === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div class="flex min-h-screen flex-col justify-between p-4 sm:p-6">
        <div class="mx-auto flex w-full max-w-md items-center justify-between">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-950 hover:text-orange-600 dark:text-slate-200 dark:hover:text-orange-400">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-600 font-bold text-white shadow-sm">PN</span>
                <span>{{ $businessName }}</span>
            </a>
            <button type="button" onclick="window.PakNoTheme.toggle()"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 shadow-xs transition hover:border-orange-400 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                <span data-theme-icon="moon">🌙</span>
                <span data-theme-icon="sun" class="hidden">☀️</span>
                <span data-theme-label>Light Mode</span>
            </button>
        </div>

        <main class="mx-auto my-8 w-full max-w-md">
            @yield('content')
        </main>

        <footer class="text-center text-xs text-slate-500 dark:text-slate-400">
            &copy; {{ date('Y') }} {{ $businessName }}. Sistem Internal Terproteksi.
        </footer>
    </div>
</body>
</html>
