@extends('layouts.internal')
@section('title', ucfirst($module).' | Pak No')
@section('page_title', match($module) {
    'orders' => 'Pemantauan Pesanan',
    'finance' => 'Keuangan & Laba Rugi',
    'audit' => 'Audit Log',
    'settings' => 'Pengaturan Usaha',
    default => 'Konsol Pemilik'
})
@section('page_subtitle', 'Konsol Pemilik · Batagor & Siomay Pak No')
@section('content')
<div class="space-y-6">
@if($module === 'orders')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="text-lg font-extrabold">Pesanan masuk</h2><p class="text-sm text-slate-500">Setiap kartu menampilkan nomor antrean dan menu yang dipesan.</p></div>
        <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-bold text-orange-700">{{ $orders->total() }} pesanan</span>
    </div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @forelse($orders as $order)
        <article class="order-bubble rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-2">
                <div><p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Nomor antrean</p><p class="mt-1 text-3xl font-black tracking-tight text-orange-600">{{ preg_match('/^\d+$/', (string)$order->queue_code) ? $order->queue_code : $order->queue_number }}</p></div>
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-800 dark:bg-blue-950 dark:text-blue-200">{{ $order->status->label() }}</span>
            </div>
            <div class="mt-3 border-t border-dashed border-slate-200 pt-3 dark:border-slate-700">
                <p class="text-sm font-bold">{{ $order->customer_name }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $order->created_at->format('d/m/Y H:i') }} · {{ $order->order_type === 'dine_in' ? 'Meja '.$order->table_number : 'Takeaway' }}</p>
                <p class="mt-3 text-[11px] font-bold uppercase tracking-wide text-slate-500">Menu dipesan</p>
                <ul class="mt-1 space-y-1 text-sm">
                    @foreach($order->items as $item)
                        <li class="flex justify-between gap-2"><span>{{ $item->quantity }}× {{ $item->product_name }}{{ $item->variant_name ? ' · '.$item->variant_name : '' }}</span><span class="shrink-0 font-semibold">Rp{{ number_format($item->line_subtotal,0,',','.') }}</span></li>
                    @endforeach
                </ul>
            </div>
            <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-slate-700">
                <div><p class="text-[10px] uppercase text-slate-500">Total</p><b>Rp{{ number_format($order->total_amount,0,',','.') }}</b></div>
                <span class="text-xs font-semibold {{ $order->payment_status === \App\Enums\PaymentStatus::Paid ? 'text-emerald-600' : 'text-amber-600' }}">{{ $order->payment_status->label() }}</span>
            </div>
            @if($order->payments->where('status','pending_review')->filter(fn ($payment) => filled($payment->evidence_path))->isNotEmpty())
                @foreach($order->payments->where('status','pending_review')->filter(fn ($payment) => filled($payment->evidence_path)) as $payment)
                    <div class="mt-3 rounded-xl bg-amber-50 p-3 dark:bg-amber-950/30">
                        <a target="_blank" class="text-xs font-bold text-orange-700 underline" href="{{ route('owner.payments.evidence',$payment) }}">Lihat bukti QRIS</a>
                        <form method="POST" action="{{ route('owner.payments.verify',$payment) }}" class="mt-2 flex gap-2">@csrf
                            <button name="decision" value="approve" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white">Setujui</button>
                            <button name="decision" value="reject" class="rounded-lg bg-rose-600 px-3 py-2 text-xs font-bold text-white">Tolak</button>
                        </form>
                    </div>
                @endforeach
            @endif
            @if($order->payment_method === 'qris' && $order->payments->where('status','pending_review')->filter(fn ($payment) => blank($payment->evidence_path))->isNotEmpty())
                <div class="mt-3 rounded-xl bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-950/30 dark:text-amber-200">Menunggu pelanggan mengunggah bukti pembayaran.</div>
            @endif
            @if($order->payment_method === 'cash' && $order->payment_status !== \App\Enums\PaymentStatus::Paid)
                <form method="POST" action="{{ route('owner.orders.cash-paid',$order) }}" class="mt-3">@csrf<button class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white">Tandai tunai lunas</button></form>
            @endif
            <form method="POST" action="{{ route('owner.orders.update',$order) }}" class="mt-3 flex gap-2">@csrf @method('PATCH')
                <select name="status" class="min-w-0 flex-1 rounded-lg border border-slate-200 bg-transparent px-2 py-2 text-xs dark:border-slate-700">
                    @foreach(['waiting_processing'=>'Menunggu diproses','preparing'=>'Sedang dibuat','ready_for_pickup'=>'Siap diambil','completed'=>'Selesai','cancelled'=>'Dibatalkan'] as $value=>$label)
                    <option value="{{ $value }}" @selected($order->status->value === $value)>{{ $label }}</option>
                    @endforeach
                </select><button class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white dark:bg-orange-600">Update</button>
            </form>
            @if($order->status === \App\Enums\OrderStatus::Cancelled)
                <form method="POST" action="{{ route('owner.orders.destroy', $order) }}" onsubmit="return confirm('Hapus permanen pesanan yang dibatalkan ini dari database?')" class="mt-2">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">Hapus Pesanan Dibatalkan</button>
                </form>
            @endif
        </article>
    @empty
        <div class="col-span-full rounded-2xl border border-dashed p-10 text-center text-sm text-slate-500">Belum ada pesanan masuk.</div>
    @endforelse
    </div>
    <div>{{ $orders->links() }}</div>
@elseif($module === 'finance')
    @php $netProfit = $revenue - $expensesTotal - $cogs; $maxBar = max(1, ...$chartRevenue, ...$chartExpenses); @endphp
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([['Omzet terkonfirmasi',$revenue],['Pengeluaran',$expensesTotal],['Estimasi HPP',$cogs],['Estimasi laba bersih',$netProfit]] as $stat)
        <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900"><p class="text-xs font-semibold text-slate-500">{{ $stat[0] }}</p><p class="mt-2 text-xl font-black {{ $stat[0] === 'Estimasi laba bersih' ? ($stat[1] >= 0 ? 'text-emerald-600' : 'text-rose-600') : '' }}">Rp{{ number_format($stat[1],0,',','.') }}</p></div>
        @endforeach
    </div>
    <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-2"><div><h2 class="font-extrabold">Grafik omzet & pengeluaran</h2><p class="text-xs text-slate-500">7 hari terakhir · Rupiah</p></div><div class="flex gap-4 text-xs"><span class="flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-full bg-orange-500"></i>Omzet</span><span class="flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-full bg-blue-700"></i>Pengeluaran</span></div></div>
        <div class="mt-6 grid grid-cols-7 items-end gap-2 sm:gap-4" style="height:230px">
            @foreach($chartLabels as $i=>$label)
            <div class="flex h-full flex-col items-center justify-end gap-2">
                <div class="flex h-[185px] w-full items-end justify-center gap-1">
                    <div title="Omzet Rp{{ number_format($chartRevenue[$i],0,',','.') }}" class="w-1/2 max-w-8 rounded-t-md bg-orange-500" style="height:{{ max(2,($chartRevenue[$i]/$maxBar)*100) }}%"></div>
                    <div title="Pengeluaran Rp{{ number_format($chartExpenses[$i],0,',','.') }}" class="w-1/2 max-w-8 rounded-t-md bg-blue-700" style="height:{{ max(2,($chartExpenses[$i]/$maxBar)*100) }}%"></div>
                </div><span class="text-[10px] text-slate-500">{{ $label }}</span>
            </div>
            @endforeach
        </div>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900">
        <h2 class="font-extrabold">Transaksi terbaru</h2><p class="mt-1 text-xs text-slate-500">Total pesanan {{ $ordersCount }} · Pesanan lunas {{ $paidCount }}</p>
        <div class="mt-4 overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="text-left text-xs text-slate-500"><th class="p-2">Tanggal</th><th class="p-2">Nomor antrean</th><th class="p-2">Pelanggan</th><th class="p-2">Pembayaran</th><th class="p-2">Total</th></tr></thead><tbody>@foreach($recentOrders as $o)<tr class="border-t dark:border-slate-700"><td class="p-2">{{ $o->created_at->format('d/m/Y') }}</td><td class="p-2 font-bold">{{ $o->queue_number }}</td><td class="p-2">{{ $o->customer_name }}</td><td class="p-2">{{ $o->payment_status->label() }}</td><td class="p-2">Rp{{ number_format($o->total_amount,0,',','.') }}</td></tr>@endforeach</tbody></table></div>
    </section>
@elseif($module === 'audit')
    <div class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900">
        <h2 class="font-extrabold">Riwayat aktivitas sistem</h2>
        @forelse($logs as $log)
        <div class="border-b py-3 text-sm dark:border-slate-700"><div class="flex flex-wrap justify-between gap-3"><b>{{ $log->description }}</b><span class="text-xs text-slate-500">{{ $log->created_at?->format('d/m/Y H:i') }}</span></div><p class="text-xs text-slate-500">{{ $log->action }} · {{ $log->user?->name ?? 'Sistem' }} · {{ $log->role_name }}</p></div>
        @empty <p class="py-8 text-center text-sm text-slate-500">Belum ada aktivitas tercatat.</p>
        @endforelse
        <div class="mt-3">{{ $logs->links() }}</div>
    </div>
@elseif($module === 'settings')
    <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900">
        <h2 class="font-extrabold">Identitas & preferensi usaha</h2>
        <form method="POST" action="{{ route('owner.settings.save') }}" class="mt-4 grid gap-3 md:grid-cols-2">@csrf
            <label class="text-sm font-semibold">Nama usaha<input name="business_name" required value="{{ \App\Models\BusinessSetting::getValue('business_name','Batagor & Siomay Pak No') }}" class="mt-1 w-full rounded-xl border p-3 dark:bg-slate-950"></label>
            <label class="text-sm font-semibold">Nomor telepon<input name="business_phone" value="{{ \App\Models\BusinessSetting::getValue('business_phone','') }}" class="mt-1 w-full rounded-xl border p-3 dark:bg-slate-950"></label>
            <label class="text-sm font-semibold md:col-span-2">Alamat<input name="business_address" value="{{ \App\Models\BusinessSetting::getValue('business_address','') }}" class="mt-1 w-full rounded-xl border p-3 dark:bg-slate-950"></label>
            <label class="text-sm font-semibold">Tema default<select name="default_theme" class="mt-1 w-full rounded-xl border p-3 dark:bg-slate-950"><option value="light" @selected(\App\Models\BusinessSetting::getValue('default_theme','light')==='light')>Terang</option><option value="dark" @selected(\App\Models\BusinessSetting::getValue('default_theme','light')==='dark')>Gelap</option></select></label>
            <button class="self-end rounded-xl bg-orange-500 p-3 font-bold text-white">Simpan pengaturan</button>
        </form>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="font-extrabold">Kelola semua menu</h2><p class="text-xs text-slate-500">Edit nama, kategori, harga, deskripsi, foto, dan ketersediaan menu.</p></div><span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-bold text-orange-700">{{ $products->count() }} menu</span></div>
        <form method="POST" enctype="multipart/form-data" action="{{ route('owner.products.store') }}" class="mt-5 grid gap-3 rounded-xl bg-slate-50 p-4 dark:bg-slate-950 md:grid-cols-2">@csrf
            <h3 class="font-bold md:col-span-2">Tambah menu baru</h3>
            <input name="name" required placeholder="Nama menu" class="rounded-lg border p-3 dark:bg-slate-900">
            <select name="category_id" required class="rounded-lg border p-3 dark:bg-slate-900"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
            <input type="number" min="0" name="price" required placeholder="Harga jual" class="rounded-lg border p-3 dark:bg-slate-900">
            <input type="number" min="0" name="cost_price" placeholder="HPP" class="rounded-lg border p-3 dark:bg-slate-900">
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="rounded-lg border p-3 text-sm md:col-span-2">
            <textarea name="description" placeholder="Deskripsi menu" class="rounded-lg border p-3 dark:bg-slate-900 md:col-span-2"></textarea>
            <button class="rounded-lg bg-orange-500 p-3 font-bold text-white md:col-span-2">Tambah menu</button>
        </form>
        <div class="mt-4 grid gap-4 xl:grid-cols-2">
        @foreach($products as $product)
            <article class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <form method="POST" enctype="multipart/form-data" action="{{ route('owner.products.update',$product) }}" class="grid gap-3 sm:grid-cols-[100px_1fr]">@csrf @method('PATCH')
                    <div class="overflow-hidden rounded-lg bg-slate-100 dark:bg-slate-800">
                        @if($product->image_path)<img src="{{ asset('images/'.$product->image_path) }}" alt="{{ $product->name }}" class="h-24 w-full object-cover">@else<div class="grid h-24 place-items-center text-3xl">🥟</div>@endif
                    </div>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <input name="name" required value="{{ $product->name }}" class="rounded-lg border p-2 text-sm dark:bg-slate-950">
                        <select name="category_id" class="rounded-lg border p-2 text-sm dark:bg-slate-950">@foreach($categories as $category)<option value="{{ $category->id }}" @selected($product->category_id===$category->id)>{{ $category->name }}</option>@endforeach</select>
                        <input type="number" min="0" name="price" value="{{ $product->price }}" required class="rounded-lg border p-2 text-sm dark:bg-slate-950">
                        <input type="number" min="0" name="cost_price" value="{{ $product->cost_price }}" class="rounded-lg border p-2 text-sm dark:bg-slate-950">
                    </div>
                    <textarea name="description" placeholder="Deskripsi" class="rounded-lg border p-2 text-sm dark:bg-slate-950 sm:col-span-2">{{ $product->description }}</textarea>
                    <label class="text-xs text-slate-500 sm:col-span-2">Ganti foto (opsional)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full rounded-lg border p-2 text-sm"></label>
                    <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-bold text-white dark:bg-orange-600 sm:col-span-2">Simpan perubahan</button>
                </form>
                <form method="POST" action="{{ route('owner.products.toggle',$product) }}" class="mt-2">@csrf @method('PATCH')<button class="text-xs font-bold {{ $product->is_active ? 'text-rose-600' : 'text-emerald-600' }}">{{ $product->is_active ? 'Nonaktifkan menu' : 'Aktifkan menu' }}</button><span class="ml-2 text-xs text-slate-500">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</span></form>
            </article>
        @endforeach
        </div>
    </section>
@endif
</div>
@endsection
