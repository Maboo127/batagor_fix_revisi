@extends('customer.layout')

@section('title', 'Menu | Batagor & Siomay Pak No')

@section('content')
<section class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-[#102B50] via-[#173d69] to-slate-950 px-6 py-10 text-white shadow-xl sm:px-10 sm:py-14">
    <div class="absolute -right-12 -top-16 h-64 w-64 rounded-full bg-orange-500/20 blur-2xl"></div>
    <div class="absolute right-0 top-0 hidden h-full w-1/2 overflow-hidden lg:block">
        <img src="{{ asset('images/menu/hero-pak-no.jpg') }}" alt="Batagor dan siomay Pak No dengan bumbu kacang" class="h-full w-full object-cover opacity-30">
    </div>
    <div class="relative max-w-2xl">
        <span class="inline-flex rounded-full border border-orange-300/30 bg-orange-500/15 px-3 py-1 text-xs font-bold uppercase tracking-[.18em] text-orange-200">Rasa favorit keluarga</span>
        <h1 class="mt-5 text-3xl font-black leading-tight sm:text-5xl">Batagor & Siomay <span class="text-orange-400">Pak No</span></h1>
        <p class="mt-4 max-w-xl text-sm leading-7 text-blue-100 sm:text-base">Pilih menu favoritmu, atur tambahan sesuai selera, lalu pesan tanpa perlu membuat akun. Nomor antrean akan diberikan setelah pesanan berhasil dibuat.</p>
        <a href="#daftar-menu" class="mt-7 inline-flex rounded-xl bg-orange-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-orange-950/30 transition hover:-translate-y-0.5 hover:bg-orange-400">Lihat Menu <span class="ml-2">↓</span></a>
    </div>
</section>

<section id="daftar-menu" class="mt-10">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-bold uppercase tracking-[.18em] text-orange-600">Pilihan hari ini</p>
            <h2 class="mt-1 text-2xl font-black text-blue-950 dark:text-white">Menu Pak No</h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Harga sesuai daftar menu di gerobak Pak No.</p>
        </div>

        <form method="GET" action="{{ route('menu.index') }}" class="flex w-full gap-2 sm:w-auto">
            @if(request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <input name="q" value="{{ request('q') }}" placeholder="Cari batagor atau siomay..." class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-100 sm:w-72 dark:border-slate-700 dark:bg-slate-900">
            <button type="submit" class="rounded-xl bg-[#102B50] px-5 py-3 text-sm font-bold text-white transition hover:bg-blue-900">Cari</button>
        </form>
    </div>

    <div class="mt-5 flex flex-wrap gap-2">
        <a href="{{ route('menu.index', request()->only('q')) }}" class="rounded-full px-4 py-2 text-xs font-bold {{ request('category') ? 'border border-slate-200 bg-white text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' : 'bg-orange-500 text-white' }}">Semua Menu</a>
        @foreach($categories as $category)
            @if($category->products_count > 0)
                <a href="{{ route('menu.index', array_merge(request()->only('q'), ['category' => $category->slug])) }}" class="rounded-full px-4 py-2 text-xs font-bold {{ request('category') === $category->slug ? 'bg-orange-500 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:border-orange-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300' }}">{{ $category->name }}</a>
            @endif
        @endforeach
    </div>
</section>

@if($products->isEmpty())
    <div class="mt-7 rounded-3xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900">
        <div class="text-5xl">🥟</div>
        <h3 class="mt-4 font-bold text-slate-800 dark:text-white">Menu belum ditemukan</h3>
        <p class="mt-2 text-sm text-slate-500">Coba kata kunci lain atau tampilkan semua menu.</p>
        <a href="{{ route('menu.index') }}" class="mt-4 inline-flex rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white">Tampilkan Semua Menu</a>
    </div>
@else
    <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach($products as $product)
            <article class="group overflow-hidden rounded-3xl border border-orange-100 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl dark:border-slate-800 dark:bg-slate-900">
                <a href="{{ route('menu.show', $product->slug) }}" class="block aspect-[4/3] overflow-hidden bg-orange-50 dark:bg-slate-800">
                    @if($product->image_path)
                        <img src="{{ asset('images/'.$product->image_path) }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                    @else
                        <div class="grid h-full place-items-center text-6xl">🥟</div>
                    @endif
                </a>
                <div class="p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-orange-600">{{ $product->category?->name }}</p>
                            <h3 class="mt-1 text-lg font-extrabold text-blue-950 dark:text-white">{{ $product->name }}</h3>
                        </div>
                        @if($product->is_popular)
                            <span class="shrink-0 rounded-full bg-orange-100 px-2.5 py-1 text-[10px] font-bold text-orange-700 dark:bg-orange-950 dark:text-orange-300">Favorit</span>
                        @endif
                    </div>
                    <p class="mt-2 min-h-10 line-clamp-2 text-sm leading-5 text-slate-500 dark:text-slate-400">{{ $product->description }}</p>
                    <div class="mt-4 flex items-center justify-between gap-3">
                        <strong class="text-lg font-black text-blue-950 dark:text-white">Rp{{ number_format((float)$product->price, 0, ',', '.') }}</strong>
                        <a href="{{ route('menu.show', $product->slug) }}" class="rounded-xl bg-orange-500 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-orange-600">Pilih Menu</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
