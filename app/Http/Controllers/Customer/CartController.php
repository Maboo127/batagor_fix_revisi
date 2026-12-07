<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCustomization;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = $request->session()->get('cart', []);
        $subtotal = collect($cart)->sum(fn (array $item) => (float) $item['line_total']);

        return view('customer.cart', compact('cart', 'subtotal'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'customizations' => ['sometimes', 'array'],
            'customizations.*' => ['integer'],
            'customization_quantities' => ['sometimes', 'array'],
            'customization_quantities.*' => ['integer', 'min:0', 'max:20'],
            'item_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $product = Product::query()
            ->whereKey($validated['product_id'])
            ->where('is_active', true)
            ->where('is_available', true)
            ->with(['variants', 'customizations'])
            ->firstOrFail();

        $variant = null;
        if (! empty($validated['variant_id'])) {
            $variant = $product->variants->firstWhere('id', (int) $validated['variant_id']);
            abort_if($variant === null || ! $variant->is_available, 422, 'Varian tidak tersedia.');
        }

        $customizationIds = collect($validated['customizations'] ?? [])->map(fn ($id) => (int) $id)->unique();
        $customizations = $product->customizations
            ->where('is_available', true)
            ->whereIn('id', $customizationIds);

        abort_if($customizations->count() !== $customizationIds->count(), 422, 'Pilihan kustomisasi tidak valid.');

        $groups = $product->customizations->where('is_available', true)->groupBy('group_name');
        foreach ($groups as $groupName => $options) {
            $selectedCount = $customizations->where('group_name', $groupName)->count();
            if ($options->first()->is_required && $selectedCount === 0) {
                return back()->withErrors(['customizations' => "Silakan pilih {$groupName}."])->withInput();
            }
            if ($options->first()->group_type === 'single' && $selectedCount > 1) {
                return back()->withErrors(['customizations' => "Pilih satu opsi untuk {$groupName}."])->withInput();
            }
        }

        $quantities = $validated['customization_quantities'] ?? [];
        $mappedCustomizations = $customizations->map(function ($option) use ($quantities): array {
            $qty = $option->group_type === 'multiple'
                ? max(1, min(20, (int) ($quantities[$option->id] ?? 1)))
                : 1;
            $extraPrice = (float) $option->extra_price * $qty;

            return [
                'id' => $option->id,
                'group_name' => $option->group_name,
                'option_name' => $qty > 1 ? "{$qty}× {$option->option_name}" : $option->option_name,
                'quantity' => $qty,
                'extra_price' => $extraPrice,
            ];
        })->values();

        $customizationTotal = (float) $mappedCustomizations->sum('extra_price');
        $unitPrice = (float) $product->price + (float) ($variant?->price_adjustment ?? 0) + $customizationTotal;
        $key = (string) Str::uuid();
        $cart = $request->session()->get('cart', []);
        $cart[$key] = [
            'key' => $key,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'variant_id' => $variant?->id,
            'variant_name' => $variant?->name,
            'quantity' => (int) $validated['quantity'],
            'base_price' => (float) $product->price,
            'variant_adjustment' => (float) ($variant?->price_adjustment ?? 0),
            'customizations' => $mappedCustomizations->all(),
            'customization_total' => $customizationTotal,
            'unit_price' => $unitPrice,
            'line_total' => $unitPrice * (int) $validated['quantity'],
            'item_notes' => $validated['item_notes'] ?? null,
        ];
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('status', 'Menu berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:50']]);
        $cart = $request->session()->get('cart', []);
        abort_unless(isset($cart[$key]), 404);
        $cart[$key]['quantity'] = (int) $validated['quantity'];
        $cart[$key]['line_total'] = $cart[$key]['unit_price'] * $cart[$key]['quantity'];
        $request->session()->put('cart', $cart);

        return back()->with('status', 'Jumlah pesanan diperbarui.');
    }

    public function destroy(Request $request, string $key): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$key]);
        $request->session()->put('cart', $cart);

        return back()->with('status', 'Menu dihapus dari keranjang.');
    }
}
