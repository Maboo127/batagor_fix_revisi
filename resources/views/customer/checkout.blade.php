@extends('customer.layout')
@section('title', 'Checkout | Pak No')
@section('content')
<a href="{{ route('cart.index') }}" class="text-sm font-bold text-orange-600">← Kembali ke keranjang</a>
<h1 class="mt-3 text-3xl font-black text-blue-950 dark:text-white">Checkout Pesanan</h1>
<p class="mt-2 text-sm text-slate-500">Isi data pesanan dan pilih metode pembayaran. QRIS akan ditampilkan di halaman berikutnya.</p>

<div class="mt-7 grid gap-6 lg:grid-cols-[1fr_340px]">
    <form method="POST" action="{{ route('checkout.store') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-7 dark:border-slate-800 dark:bg-slate-900">
        @csrf
        <label class="block text-sm font-bold">Nama pemesan
            <input name="customer_name" required maxlength="120" value="{{ old('customer_name') }}" class="mt-2 w-full rounded-xl border border-slate-200 bg-transparent p-3 font-normal dark:border-slate-700" placeholder="Nama kamu">
        </label>
        <label class="block text-sm font-bold">Nomor WhatsApp
            <input name="customer_phone" required maxlength="30" value="{{ old('customer_phone') }}" class="mt-2 w-full rounded-xl border border-slate-200 bg-transparent p-3 font-normal dark:border-slate-700" placeholder="08xxxxxxxxxx">
        </label>
        <fieldset>
            <legend class="mb-2 text-sm font-bold">Jenis pesanan</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="rounded-xl border border-slate-200 p-3 text-sm dark:border-slate-700"><input type="radio" name="order_type" value="dine_in" checked> Makan di tempat</label>
                <label class="rounded-xl border border-slate-200 p-3 text-sm dark:border-slate-700"><input type="radio" name="order_type" value="takeaway"> Dibawa pulang</label>
            </div>
        </fieldset>
        <label id="tableField" class="block text-sm font-bold">Nomor meja
            <input name="table_number" maxlength="20" value="{{ old('table_number') }}" class="mt-2 w-full rounded-xl border border-slate-200 bg-transparent p-3 font-normal dark:border-slate-700" placeholder="Contoh: 04">
        </label>
        <label class="block text-sm font-bold">Catatan pesanan
            <textarea name="customer_notes" rows="3" maxlength="1000" class="mt-2 w-full rounded-xl border border-slate-200 bg-transparent p-3 font-normal dark:border-slate-700">{{ old('customer_notes') }}</textarea>
        </label>
        <fieldset>
            <legend class="mb-2 text-sm font-bold">Metode pembayaran</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="cursor-pointer rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                    <input type="radio" name="payment_method" value="cash" checked>
                    <strong>Tunai</strong><p class="mt-1 text-xs text-slate-500">Bayar langsung di kasir.</p>
                </label>
                <label class="cursor-pointer rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                    <input type="radio" name="payment_method" value="qris">
                    <strong>QRIS</strong><p class="mt-1 text-xs text-slate-500">Lanjut ke halaman QRIS setelah pesanan dibuat.</p>
                </label>
            </div>
        </fieldset>
        <button class="w-full rounded-xl bg-orange-500 px-5 py-3 font-bold text-white hover:bg-orange-600">Buat Pesanan</button>
    </form>

    <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <h2 class="font-extrabold">Ringkasan pesanan</h2>
        <div class="mt-4 space-y-3">
            @foreach ($cart as $item)
                <div class="flex justify-between gap-3 text-sm">
                    <span>{{ $item['quantity'] }}× {{ $item['product_name'] }}</span>
                    <strong>Rp{{ number_format($item['line_total'], 0, ',', '.') }}</strong>
                </div>
            @endforeach
        </div>
        <div class="mt-4 flex justify-between border-t border-slate-100 pt-4 font-extrabold dark:border-slate-800">
            <span>Total</span><span class="text-orange-600">Rp{{ number_format($subtotal, 0, ',', '.') }}</span>
        </div>
    </aside>
</div>

<script>
const orderTypeRadios = document.querySelectorAll('input[name="order_type"]');
const tableField = document.getElementById('tableField');
function syncTableField() {
    const dineIn = document.querySelector('input[name="order_type"]:checked')?.value === 'dine_in';
    tableField.classList.toggle('hidden', !dineIn);
    tableField.querySelector('input').required = dineIn;
}
orderTypeRadios.forEach((radio) => radio.addEventListener('change', syncTableField));
syncTableField();
</script>
@endsection
