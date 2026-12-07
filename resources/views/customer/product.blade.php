@extends('customer.layout')
@section('title', $product->name.' | Pak No')
@section('content')
<a href="{{ route('menu.index') }}" class="text-sm font-bold text-orange-600">← Kembali ke menu</a>
<div class="mx-auto mt-5 grid max-w-4xl gap-8 md:grid-cols-2">
    <div class="grid min-h-72 place-items-center overflow-hidden rounded-3xl bg-gradient-to-br from-orange-100 to-amber-50 text-8xl dark:from-slate-800 dark:to-slate-900">@if ($product->image_path)<img src="{{ asset('images/'.$product->image_path) }}" alt="{{ $product->name }}" class="h-full w-full object-cover">@else🥟@endif</div>
    <div><p class="text-sm font-bold text-orange-600">{{ $product->category?->name }}</p><h1 class="mt-2 text-3xl font-black text-blue-950 dark:text-white">{{ $product->name }}</h1><p class="mt-3 text-slate-600 dark:text-slate-300">{{ $product->description }}</p><p class="mt-5 text-2xl font-black text-blue-950 dark:text-white">Rp{{ number_format((float) $product->price, 0, ',', '.') }}</p>
        <form method="POST" action="{{ route('cart.store') }}" class="mt-6 space-y-5" id="productForm">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}">
            @if ($product->variants->where('is_available', true)->isNotEmpty())<fieldset><legend class="mb-2 text-sm font-bold">Pilihan ukuran / varian</legend><div class="space-y-2">@foreach ($product->variants->where('is_available', true) as $variant)<label class="flex items-center justify-between rounded-xl border border-slate-200 p-3 text-sm dark:border-slate-700"><span><input type="radio" name="variant_id" value="{{ $variant->id }}" @checked($variant->is_default || (!$product->variants->contains(fn ($v) => $v->is_default) && $loop->first))> {{ $variant->name }}</span><span> @if ((float) $variant->price_adjustment > 0)+@endif Rp{{ number_format((float) $variant->price_adjustment, 0, ',', '.') }}</span></label>@endforeach</div></fieldset>@endif
            @foreach ($customizationGroups as $groupName => $options)
                <fieldset>
                    <legend class="mb-2 text-sm font-bold">{{ $groupName }} @if ($options->first()->is_required)<span class="text-rose-500">*</span>@else <span class="font-normal text-slate-400">(opsional)</span>@endif</legend>
                    <div class="space-y-2">
                        @foreach ($options as $option)
                            @if ($option->group_type === 'multiple')
                                <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3 text-sm dark:border-slate-700">
                                    <div>
                                        <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $option->option_name }}</span>
                                        <span class="ml-2 text-xs text-slate-500">@if ((float) $option->extra_price > 0)+ Rp{{ number_format((float) $option->extra_price, 0, ',', '.') }}@else Gratis @endif</span>
                                    </div>
                                    <div class="inline-flex items-center overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
                                        <button type="button" data-addon-minus="{{ $option->id }}" aria-label="Kurangi {{ $option->option_name }}" class="px-3 py-1.5 text-base font-black text-slate-700 transition hover:bg-orange-50 hover:text-orange-600 dark:text-slate-200 dark:hover:bg-slate-800">−</button>
                                        <input type="number" min="0" max="20" value="0" readonly data-addon-qty="{{ $option->id }}" class="w-10 border-x border-slate-200 bg-transparent py-1.5 text-center text-sm font-bold outline-none dark:border-slate-700">
                                        <button type="button" data-addon-plus="{{ $option->id }}" aria-label="Tambah {{ $option->option_name }}" class="px-3 py-1.5 text-base font-black text-slate-700 transition hover:bg-orange-50 hover:text-orange-600 dark:text-slate-200 dark:hover:bg-slate-800">+</button>
                                    </div>
                                </div>
                            @else
                                <label class="flex items-center justify-between rounded-xl border border-slate-200 p-3 text-sm dark:border-slate-700">
                                    <span><input type="radio" name="custom_group_{{ $loop->parent->index }}" data-customization="{{ $option->id }}" value="{{ $option->id }}"> {{ $option->option_name }}</span>
                                    <span class="text-slate-500">@if ((float) $option->extra_price > 0)+ Rp{{ number_format((float) $option->extra_price, 0, ',', '.') }}@else Gratis @endif</span>
                                </label>
                            @endif
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <label class="block text-sm font-bold">Catatan khusus<textarea name="item_notes" rows="2" maxlength="500" placeholder="Contoh: saus dipisah..." class="mt-2 w-full rounded-xl border border-slate-200 bg-white p-3 text-sm dark:border-slate-700 dark:bg-slate-900"></textarea></label>
            <div>
                <label for="quantityInput" class="block text-sm font-bold">Jumlah</label>
                <div class="mt-2 inline-flex items-center overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
                    <button type="button" id="qtyMinus" aria-label="Kurangi jumlah" class="px-4 py-3 text-lg font-black text-slate-700 transition hover:bg-orange-50 hover:text-orange-600 dark:text-slate-200 dark:hover:bg-slate-800">−</button>
                    <input id="quantityInput" type="number" name="quantity" min="1" max="50" value="1" required class="w-16 border-x border-slate-200 bg-transparent py-3 text-center font-bold outline-none dark:border-slate-700">
                    <button type="button" id="qtyPlus" aria-label="Tambah jumlah" class="px-4 py-3 text-lg font-black text-slate-700 transition hover:bg-orange-50 hover:text-orange-600 dark:text-slate-200 dark:hover:bg-slate-800">+</button>
                </div>
            </div>
            <button class="w-full rounded-xl bg-orange-500 px-5 py-3 font-bold text-white hover:bg-orange-600">Tambah ke Keranjang</button>
        </form>
        <script>
            document.getElementById('productForm').addEventListener('submit', function () {
                this.querySelectorAll('input[name="customizations[]"], input[name^="customization_quantities["]').forEach((el) => el.remove());

                this.querySelectorAll('[data-customization]:checked').forEach((el) => {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'customizations[]';
                    hidden.value = el.dataset.customization;
                    this.appendChild(hidden);
                });

                this.querySelectorAll('[data-addon-qty]').forEach((input) => {
                    const qty = parseInt(input.value, 10) || 0;
                    if (qty > 0) {
                        const id = input.dataset.addonQty;
                        const hiddenId = document.createElement('input');
                        hiddenId.type = 'hidden';
                        hiddenId.name = 'customizations[]';
                        hiddenId.value = id;
                        this.appendChild(hiddenId);

                        const hiddenQty = document.createElement('input');
                        hiddenQty.type = 'hidden';
                        hiddenQty.name = `customization_quantities[${id}]`;
                        hiddenQty.value = qty;
                        this.appendChild(hiddenQty);
                    }
                });
            });
            (() => {
                document.querySelectorAll('[data-addon-minus]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const input = document.querySelector(`[data-addon-qty="${btn.dataset.addonMinus}"]`);
                        input.value = Math.max(0, (parseInt(input.value, 10) || 0) - 1);
                    });
                });
                document.querySelectorAll('[data-addon-plus]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const input = document.querySelector(`[data-addon-qty="${btn.dataset.addonPlus}"]`);
                        input.value = Math.min(20, (parseInt(input.value, 10) || 0) + 1);
                    });
                });

                const input = document.getElementById('quantityInput');
                const clamp = (val) => Math.min(50, Math.max(1, val || 1));
                document.getElementById('qtyMinus').addEventListener('click', () => {
                    input.value = clamp(parseInt(input.value, 10) - 1);
                });
                document.getElementById('qtyPlus').addEventListener('click', () => {
                    input.value = clamp(parseInt(input.value, 10) + 1);
                });
            })();
        </script>
    </div>
</div>
@endsection
