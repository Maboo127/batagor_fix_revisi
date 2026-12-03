@extends('layouts.internal')

@section('title', 'Dashboard Admin')
@section('page_title', 'Dashboard Operasional Admin')
@section('page_subtitle', 'Ringkasan aktivitas harian Batagor & Siomay Pak No')

@section('content')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Penjualan Hari Ini</p>
            <p class="mt-2 text-2xl font-bold text-blue-950 dark:text-white">Rp {{ number_format($todaySales, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $todayOrdersCount }} pesanan tercatat</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Antrean Aktif</p>
            <p class="mt-2 text-2xl font-bold text-orange-600 dark:text-orange-400">{{ $processingCount }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Menunggu bayar: {{ $waitingPaymentCount }} · Selesai: {{ $completedCount }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Pengeluaran Hari Ini</p>
            <p class="mt-2 text-2xl font-bold text-rose-600 dark:text-rose-400">Rp {{ number_format($todayExpenses, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">HPP hari ini: Rp {{ number_format($todayCogs, 0, ',', '.') }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Estimasi Laba Bersih Hari Ini</p>
            <p class="mt-2 text-2xl font-bold {{ $estimatedNetProfit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                Rp {{ number_format($estimatedNetProfit, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Produk aktif: {{ $activeProductsCount }} · Stok menipis: {{ $lowStockCount }}</p>
        </div>
    </div>

    <div class="mt-6 rounded-2xl border border-orange-200 bg-orange-50/70 p-5 dark:border-orange-900/60 dark:bg-orange-950/20">
        <h2 class="text-sm font-bold text-blue-950 dark:text-orange-200">Modul Operasional Aktif</h2>
        <p class="mt-1 text-xs text-slate-700 dark:text-slate-300">
            Gunakan menu di sisi kiri untuk mengelola antrean, memverifikasi bukti QRIS, memperbarui produk, menyesuaikan stok bahan baku, mencatat pengeluaran, dan melihat laporan operasional.
        </p>
    </div>
@endsection
