<!doctype html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Batagor & Siomay Pak No')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: "class" };</script>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@500;600;700;800&family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('pakno_theme') || 'light';
                document.documentElement.classList.toggle('dark', saved === 'dark');
            } catch (error) {
                document.documentElement.classList.remove('dark');
            }

            window.PakNoTheme = {
                toggle() {
                    const dark = !document.documentElement.classList.contains('dark');
                    document.documentElement.classList.toggle('dark', dark);
                    try { localStorage.setItem('pakno_theme', dark ? 'dark' : 'light'); } catch (error) {}
                }
            };
        })();
    </script>
    <style>
        body { font-family: 'Nunito', ui-sans-serif, system-ui, sans-serif; }\n        h1,h2,h3,.brand-heading { font-family: 'Baloo 2', 'Nunito', sans-serif; }
        .dark { color-scheme: dark; }
    </style>
    @stack('head')
</head>
<body class="min-h-screen bg-[#fffaf4] text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-100">
    <header class="sticky top-0 z-30 border-b border-orange-100 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/logo-pak-no.webp') }}" alt="Logo Batagor & Siomay Pak No" class="h-12 w-12 shrink-0 rounded-xl">
                <span class="min-w-0">
                    <strong class="block truncate text-base font-extrabold tracking-tight text-blue-950 dark:text-white">Batagor & Siomay Pak No</strong>
                    <small class="block text-xs text-slate-500 dark:text-slate-400">Rasa favorit keluarga</small>
                </span>
            </a>

            <nav class="flex shrink-0 items-center gap-2 sm:gap-3">
                <a href="{{ route('menu.index') }}" class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-orange-50 hover:text-orange-700 sm:inline dark:text-slate-300 dark:hover:bg-slate-800">Menu</a>
                <a href="{{ route('order.track.form') }}" class="rounded-xl px-2 py-2 text-xs font-bold text-blue-950 hover:bg-orange-50 hover:text-orange-700 sm:px-3 sm:text-sm dark:text-slate-200 dark:hover:bg-slate-800">Lacak Pesanan</a>
                <a href="{{ route('cart.index') }}" class="rounded-xl bg-orange-500 px-3 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600">
                    Keranjang <span class="ml-1 rounded-full bg-white/20 px-1.5">{{ collect(session('cart', []))->sum('quantity') }}</span>
                </a>
                <button type="button" onclick="window.PakNoTheme.toggle()" class="rounded-xl border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" aria-label="Ganti tema" title="Ganti tema">◐</button>
            </nav>
        </div>
    </header>

    <main class="mx-auto min-h-[70vh] max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-12 border-t border-orange-100 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-6 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <span>© {{ date('Y') }} Batagor & Siomay Pak No</span>
            <span>Jl. Karangrejo Raya No. 84, RT.02/RW.02</span>
        </div>
    </footer>
</body>
</html>
