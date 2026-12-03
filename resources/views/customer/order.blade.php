@extends('customer.layout')
@section('title', 'Status Pesanan '.$order->order_number.' | Pak No')
@section('content')
@php
    $currentStatus = $order->status->value;
    $steps = [
        ['value' => 'waiting_payment', 'label' => 'Menunggu Pembayaran', 'description' => 'Selesaikan pembayaran atau tunggu konfirmasi pembayaran.'],
        ['value' => 'payment_success', 'label' => 'Pembayaran Dikonfirmasi', 'description' => 'Pembayaran telah dikonfirmasi oleh petugas.'],
        ['value' => 'waiting_processing', 'label' => 'Menunggu Diproses', 'description' => 'Pesanan masuk antrean dapur.'],
        ['value' => 'preparing', 'label' => 'Sedang Dibuat', 'description' => 'Pesanan sedang disiapkan.'],
        ['value' => 'ready_for_pickup', 'label' => 'Siap Diambil', 'description' => 'Pesanan siap disajikan atau diambil.'],
        ['value' => 'completed', 'label' => 'Selesai', 'description' => 'Pesanan telah selesai.'],
    ];
    $stepIndex = collect($steps)->search(fn ($step) => $step['value'] === $currentStatus);
    $isCancelled = $currentStatus === 'cancelled';
    $paymentMethodLabel = $order->payment_method === 'qris' ? 'QRIS' : 'Tunai';
@endphp
<div class="mx-auto max-w-3xl">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('menu.index') }}" class="text-sm font-bold text-orange-600">← Kembali ke menu</a>
        <button type="button" onclick="window.location.reload()" class="rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold dark:border-slate-700">↻ Perbarui status</button>
    </div>

    <div class="mt-5 overflow-hidden rounded-3xl bg-gradient-to-br from-blue-950 to-slate-900 p-6 text-center text-white sm:p-8">
        <p class="text-xs font-bold uppercase tracking-[.25em] text-blue-200">Nomor antrean</p>
        <p class="mt-2 text-6xl font-black tracking-tight text-orange-400">{{ $order->queue_code }}</p>
        <p class="mt-3 text-sm text-blue-100">{{ $order->created_at->format('d M Y, H:i') }}</p>
        <div class="mt-5 inline-flex rounded-full bg-white/10 px-4 py-2 text-sm font-bold text-white">{{ $order->status->label() }}</div>
    </div>

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div><h1 class="text-xl font-black text-blue-950 dark:text-white">Status Pesanan</h1><p class="mt-1 text-sm text-slate-500">Halo, {{ $order->customer_name }}. Pantau perkembangan pesananmu di sini.</p></div>
            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
        </div>

        @if ($isCancelled)
            <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-200">Pesanan ini telah dibatalkan. Silakan hubungi pihak Pak No jika membutuhkan informasi lebih lanjut.</div>
        @else
            <ol class="mt-6 space-y-5">
                @foreach ($steps as $index => $step)
                    @php $isDone = $stepIndex !== false && $index <= $stepIndex; $isCurrent = $step['value'] === $currentStatus; @endphp
                    <li class="flex gap-4">
                        <div class="flex flex-col items-center">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm font-black {{ $isDone ? 'bg-orange-500 text-white' : 'bg-slate-100 text-slate-400 dark:bg-slate-800' }}">{{ $isDone ? '✓' : $index + 1 }}</span>
                            @if (!$loop->last)<span class="mt-1 min-h-5 w-0.5 flex-1 {{ $isDone && !$isCurrent ? 'bg-orange-300' : 'bg-slate-200 dark:bg-slate-700' }}"></span>@endif
                        </div>
                        <div class="pb-2">
                            <p class="font-bold {{ $isCurrent ? 'text-orange-600' : ($isDone ? 'text-slate-800 dark:text-slate-100' : 'text-slate-400') }}">{{ $step['label'] }} @if($isCurrent)<span class="ml-1 text-xs font-semibold">· Status saat ini</span>@endif</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $step['description'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
        <p class="mt-3 rounded-xl bg-orange-50 p-3 text-xs leading-5 text-orange-800 dark:bg-orange-950/30 dark:text-orange-200">Status diperbarui oleh petugas Pak No. Halaman ini memeriksa pembaruan secara otomatis setiap 20 detik.</p>
    </section>

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <h2 class="font-extrabold text-blue-950 dark:text-white">Rincian Pesanan</h2>
        <div class="mt-4 space-y-4">
            @foreach ($order->items as $item)
                <div class="flex justify-between gap-4 text-sm">
                    <div><strong>{{ $item->quantity }}× {{ $item->product_name }}</strong>
                        @if ($item->variant_name)<p class="text-xs text-slate-500">{{ $item->variant_name }}</p>@endif
                        @foreach ($item->customizations as $choice)<p class="text-xs text-slate-500">{{ $choice->group_name }}: {{ $choice->option_name }}</p>@endforeach
                        @if ($item->item_notes)<p class="text-xs italic text-slate-500">{{ $item->item_notes }}</p>@endif
                    </div>
                    <strong class="shrink-0">Rp{{ number_format((float) $item->line_subtotal, 0, ',', '.') }}</strong>
                </div>
            @endforeach
        </div>
        <div class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm dark:border-slate-800">
            <div class="flex justify-between"><span>Metode pembayaran</span><strong>{{ $paymentMethodLabel }}</strong></div>
            <div class="flex justify-between"><span>Status pembayaran</span><strong>{{ $order->payment_status->label() }}</strong></div>
            <div class="flex justify-between text-lg font-black"><span>Total</span><span class="text-orange-600">Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}</span></div>
        </div>
        <div class="mt-5 grid gap-3 sm:grid-cols-2">
            <a href="{{ route('order.receipt', $order->order_number) }}" class="rounded-xl border border-orange-500 px-4 py-3 text-center text-sm font-bold text-orange-600 hover:bg-orange-50 dark:hover:bg-orange-950/30">Lihat Struk Digital</a>
            <a href="{{ route('order.track.form') }}" class="rounded-xl bg-orange-500 px-4 py-3 text-center text-sm font-bold text-white hover:bg-orange-600">Lacak Pesanan Lain</a>
        </div>
    </section>
</div>

@if ($isCancelled)
    <div id="orderRejectedModal" class="fixed inset-0 z-[100] flex hidden items-center justify-center bg-slate-950/75 p-4" role="alertdialog" aria-modal="true" aria-labelledby="orderRejectedTitle">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 text-center shadow-2xl dark:bg-slate-900">
            <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-rose-100 text-3xl font-black text-rose-600 dark:bg-rose-950/60 dark:text-rose-300">!</div>
            <h2 id="orderRejectedTitle" class="mt-4 text-xl font-black text-slate-900 dark:text-white">Pesanan Ditolak</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">
                Mohon maaf, pesanan <strong>{{ $order->order_number }}</strong> (antrean <strong>{{ $order->queue_code }}</strong>) telah ditolak atau dibatalkan oleh Pemilik Pak No.
            </p>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Silakan hubungi pihak Pak No untuk mengetahui informasi lebih lanjut mengenai pesanan dan pembayaran.</p>
            <a href="{{ route('menu.index') }}" class="mt-6 block rounded-xl bg-orange-500 px-5 py-3 font-bold text-white hover:bg-orange-600">Kembali ke Menu</a>
            <button type="button" onclick="document.getElementById('orderRejectedModal').classList.add('hidden')" class="mt-3 w-full rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700 dark:border-slate-700 dark:text-slate-200">Tutup Peringatan</button>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('orderRejectedModal')?.classList.remove('hidden');
        });
    </script>
@else
    <script>
        window.setTimeout(() => window.location.reload(), 10000);
    </script>
@endif
@endsection
