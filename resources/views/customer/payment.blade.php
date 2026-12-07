@extends('customer.layout')
@section('title', 'Pembayaran QRIS | Pak No')
@section('content')
<div class="mx-auto max-w-2xl">
    <a href="{{ route('order.show', $order->order_number) }}" class="text-sm font-bold text-orange-600">← Kembali ke detail pesanan</a>
    <div class="mt-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900">
        <div class="text-center">
            <span class="inline-flex rounded-full bg-orange-100 px-3 py-1 text-xs font-bold text-orange-800">PEMBAYARAN QRIS</span>
            <h1 class="mt-3 text-2xl font-black text-blue-950 dark:text-white">Scan QRIS Pak No</h1>
            <p class="mt-2 text-sm text-slate-500">Buka aplikasi pembayaran kamu, lalu scan kode QR di bawah ini.</p>
        </div>

        @if (session('status'))
            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800"><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700">
            <img src="{{ asset('images/qris-pakno.png') }}" alt="QRIS resmi Batagor dan Siomay Pak No" class="mx-auto max-h-[420px] max-w-full object-contain" onerror="this.classList.add('hidden'); document.getElementById('qrisMissing').classList.remove('hidden');">
            <div id="qrisMissing" class="hidden rounded-xl bg-amber-50 p-5 text-center text-sm text-amber-900"><strong>Gambar QRIS belum ditemukan.</strong><p class="mt-2">Pastikan gambar tersedia di public/images/qris-pakno.png.</p></div>
        </div>

        <div class="mt-5 rounded-2xl bg-slate-50 p-4 dark:bg-slate-800">
            <div class="flex justify-between gap-3 text-sm"><span>Nomor pesanan</span><strong>{{ $order->order_number }}</strong></div>
            <div class="mt-2 flex justify-between gap-3 text-sm"><span>Nomor antrean</span><strong>{{ $order->queue_code }}</strong></div>
            <div class="mt-3 flex justify-between gap-3 border-t border-slate-200 pt-3 dark:border-slate-700"><span class="font-bold">Total pembayaran</span><strong class="text-xl text-orange-600">Rp{{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong></div>
        </div>

        @if ($payment && $payment->status === 'pending_review' && $payment->evidence_path)
            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"><strong>Bukti pembayaran sudah terkirim.</strong><p class="mt-1">Pemilik sedang memeriksa bukti pembayaran kamu. Status akan berubah setelah diverifikasi.</p></div>
        @elseif ($payment && $payment->status === 'rejected')
            <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800"><strong>Bukti pembayaran sebelumnya ditolak.</strong><p class="mt-1">Silakan periksa pembayaran dan unggah ulang screenshot bukti yang benar.</p></div>
        @else
            <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Setelah membayar, unggah screenshot bukti transaksi di bawah ini. Pembayaran baru dianggap lunas setelah diverifikasi Pemilik.</div>
        @endif

        @if (!$payment || $payment->status !== 'pending_review' || !$payment->evidence_path)
            <form method="POST" action="{{ route('order.payment.evidence', $order->order_number) }}" enctype="multipart/form-data" class="mt-5 rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                @csrf
                <h2 class="font-extrabold text-blue-950 dark:text-white">Unggah bukti pembayaran</h2>
                <p class="mt-1 text-xs text-slate-500">Format JPG, PNG, atau WEBP · Maksimal 5 MB.</p>
                <label class="mt-4 block text-sm font-semibold">Nomor WhatsApp saat memesan
                    <input type="tel" name="customer_phone" value="{{ old('customer_phone') }}" required autocomplete="tel" class="mt-1 w-full rounded-xl border border-slate-300 p-3 dark:border-slate-700 dark:bg-slate-950" placeholder="Masukkan nomor WhatsApp checkout">
                </label>
                <label class="mt-3 block text-sm font-semibold">Screenshot bukti transfer / QRIS
                    <input type="file" name="evidence" required accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="mt-1 block w-full rounded-xl border border-slate-300 p-3 text-sm dark:border-slate-700">
                </label>
                <label class="mt-3 block text-sm font-semibold">Catatan (opsional)
                    <textarea name="customer_note" rows="2" maxlength="500" class="mt-1 w-full rounded-xl border border-slate-300 p-3 text-sm dark:border-slate-700 dark:bg-slate-950" placeholder="Contoh: pembayaran dari aplikasi DANA / m-banking">{{ old('customer_note') }}</textarea>
                </label>
                <button type="submit" class="mt-4 w-full rounded-xl bg-orange-500 px-5 py-3 font-bold text-white hover:bg-orange-600">Kirim Bukti Pembayaran</button>
            </form>
        @endif
        <div class="mt-5 flex flex-col gap-3">
            <a href="{{ route('order.show', $order->order_number) }}" class="block text-center text-sm font-bold text-orange-600">Lihat status pesanan</a>
            <form method="POST" action="{{ route('order.cancel', $order->order_number) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini? Pesanan akan dihapus dari sistem.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full rounded-xl border border-rose-200 bg-rose-50 px-5 py-3 text-sm font-bold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">Batalkan Pesanan</button>
            </form>
        </div>
    </div>
</div>
@endsection
