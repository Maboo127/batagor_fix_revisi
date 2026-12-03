@extends('customer.layout')
@section('title', 'Struk '.$order->order_number.' | Pak No')
@section('content')
<div class="mx-auto max-w-xl">
    <div class="mb-5 flex items-center justify-between print:hidden">
        <a href="{{ route('order.show', $order->order_number) }}" class="text-sm font-bold text-orange-600">← Status pesanan</a>
        <button onclick="window.print()" class="rounded-xl bg-blue-950 px-4 py-2 text-sm font-bold text-white">Cetak / Simpan PDF</button>
    </div>
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900 print:border-0 print:shadow-none">
        <div class="text-center">
            <div class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-orange-500 font-black text-white">PN</div>
            <h1 class="mt-3 text-xl font-black text-blue-950 dark:text-white">BATAGOR & SIOMAY PAK NO</h1>
            <p class="mt-1 text-xs text-slate-500">Jl. Karangrejo Raya No. 84, RT.02/RW.02</p>
            <p class="mt-5 border-y border-dashed border-slate-300 py-3 text-sm font-bold dark:border-slate-700">STRUK PEMESANAN</p>
        </div>
        <div class="mt-4 space-y-1 text-xs">
            <div class="flex justify-between"><span>No. Transaksi</span><strong>{{ $order->order_number }}</strong></div>
            <div class="flex justify-between"><span>No. Antrean</span><strong>{{ $order->queue_code }}</strong></div>
            <div class="flex justify-between"><span>Tanggal</span><strong>{{ $order->created_at->format('d/m/Y H:i') }}</strong></div>
            <div class="flex justify-between"><span>Pemesan</span><strong>{{ $order->customer_name }}</strong></div>
        </div>
        <div class="my-4 border-y border-dashed border-slate-300 py-4 dark:border-slate-700">
            @foreach ($order->items as $item)
                <div class="mb-3 text-sm">
                    <div class="flex justify-between gap-3"><span>{{ $item->product_name }} × {{ $item->quantity }}</span><strong>Rp{{ number_format((float) $item->line_subtotal, 0, ',', '.') }}</strong></div>
                    @if ($item->variant_name)<p class="text-xs text-slate-500">{{ $item->variant_name }}</p>@endif
                    @foreach ($item->customizations as $choice)<p class="text-xs text-slate-500">+ {{ $choice->group_name }}: {{ $choice->option_name }}</p>@endforeach
                </div>
            @endforeach
        </div>
        <div class="space-y-2 text-sm">
            <div class="flex justify-between"><span>Subtotal</span><span>Rp{{ number_format((float) $order->subtotal, 0, ',', '.') }}</span></div>
            <div class="flex justify-between text-lg font-black"><span>TOTAL</span><span>Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}</span></div>
            <div class="flex justify-between text-xs"><span>Metode pembayaran</span><span>{{ $order->payment_method === 'qris' ? 'QRIS' : 'Tunai di tempat' }}</span></div>
            <div class="flex justify-between text-xs"><span>Status pembayaran</span><span>{{ $order->payment_status?->label() ?? 'Belum dibayar' }}</span></div>
        </div>
        <p class="mt-6 text-center text-xs text-slate-500">Terima kasih telah memesan di Batagor & Siomay Pak No.</p>
    </div>
</div>
@endsection
