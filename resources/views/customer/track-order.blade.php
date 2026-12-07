@extends('customer.layout')
@section('title', 'Lacak Pesanan | Pak No')
@section('content')
<div class="mx-auto max-w-xl">
    <a href="{{ route('menu.index') }}" class="text-sm font-bold text-orange-600">← Kembali ke menu</a>
    <div class="mt-5 rounded-3xl border border-orange-100 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8">
        <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-orange-100 text-2xl text-orange-600 dark:bg-orange-950/50">⌕</div>
        <h1 class="mt-4 text-center text-2xl font-black text-blue-950 dark:text-white">Lacak Status Pesanan</h1>
        <p class="mt-2 text-center text-sm leading-6 text-slate-500">Masukkan nomor antrean untuk melihat perkembangan pesanan kamu.</p>

        <form method="POST" action="{{ route('order.track.submit') }}" class="mt-7 space-y-5">
            @csrf
            <label class="block text-sm font-bold">Nomor antrean
                <input name="queue_number" required maxlength="20" value="{{ old('queue_number') }}" placeholder="Contoh: 001 atau 1" autocomplete="off" class="mt-2 w-full rounded-xl border border-slate-200 bg-transparent p-3 font-normal outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-100 dark:border-slate-700">
            </label>
            <button type="submit" class="w-full rounded-xl bg-orange-500 px-5 py-3 font-bold text-white transition hover:bg-orange-600">Lihat Status Pesanan</button>
        </form>
        <p class="mt-5 text-center text-xs text-slate-500">Cukup masukkan nomor antrean (misalnya 001, 002, atau 1, 2) tanpa perlu nomor WhatsApp.</p>
    </div>
</div>
@endsection
