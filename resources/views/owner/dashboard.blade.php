@extends('layouts.internal')

@section('title', 'Dashboard Pemilik')
@section('page_title', 'Dashboard Eksekutif Pemilik')
@section('page_subtitle', 'Pengawasan bisnis & keuangan Batagor & Siomay Pak No')

@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Omzet Terkonfirmasi</p>
            <p class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Total pesanan: {{ $totalOrders }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pengeluaran & HPP</p>
            <p class="mt-2 text-2xl font-bold text-rose-600 dark:text-rose-400">Rp {{ number_format($totalExpenses + $totalCogs, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Biaya: Rp {{ number_format($totalExpenses, 0, ',', '.') }} · HPP: Rp {{ number_format($totalCogs, 0, ',', '.') }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Estimasi Laba Bersih</p>
            <p class="mt-2 text-2xl font-bold {{ $netProfit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                Rp {{ number_format($netProfit, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Antrean berjalan hari ini: {{ $activeQueueCount }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Akun Admin & Bahan Menipis</p>
            <p class="mt-2 text-2xl font-bold text-orange-600 dark:text-orange-400">{{ $adminCount }} Admin</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Peringatan stok menipis: {{ $lowStockIngredients->count() }} bahan</p>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-bold text-blue-950 dark:text-white">Audit Log Terbaru</h2>
            <div class="mt-3 divide-y divide-slate-100 text-xs dark:divide-slate-800">
                @forelse ($recentLogs as $log)
                    <div class="flex items-start justify-between gap-3 py-2.5">
                        <div>
                            <p class="font-semibold text-slate-800 dark:text-slate-200">{{ $log->description }}</p>
                            <p class="text-slate-500 dark:text-slate-400">{{ $log->action }} · {{ $log->user?->name ?? 'Sistem' }}</p>
                        </div>
                        <span class="shrink-0 text-slate-400">{{ $log->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="py-4 text-slate-500 dark:text-slate-400">Belum ada aktivitas tercatat.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-bold text-blue-950 dark:text-white">Peringatan Stok Bahan Baku</h2>
            <div class="mt-3 divide-y divide-slate-100 text-xs dark:divide-slate-800">
                @forelse ($lowStockIngredients as $ingredient)
                    <div class="flex items-center justify-between py-2.5">
                        <span class="font-medium text-slate-800 dark:text-slate-200">{{ $ingredient->name }}</span>
                        <span class="rounded-full bg-rose-100 px-2.5 py-0.5 font-semibold text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                            {{ number_format((float) $ingredient->current_stock, 2) }} {{ $ingredient->unit }} (Min: {{ number_format((float) $ingredient->minimum_stock, 2) }})
                        </span>
                    </div>
                @empty
                    <p class="py-4 text-emerald-600 dark:text-emerald-400">Seluruh stok bahan baku berada di atas batas minimum.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
