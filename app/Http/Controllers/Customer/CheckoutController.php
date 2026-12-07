<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if ($cart === []) {
            return redirect()->route('menu.index')->with('status', 'Keranjang masih kosong.');
        }

        $subtotal = collect($cart)->sum(fn (array $item) => (float) $item['line_total']);

        return view('customer.checkout', compact('cart', 'subtotal'));
    }

    public function store(Request $request): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if ($cart === []) {
            return redirect()->route('menu.index')->withErrors(['cart' => 'Keranjang masih kosong.']);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'order_type' => ['required', 'in:dine_in,takeaway'],
            'table_number' => ['nullable', 'string', 'max:20', 'required_if:order_type,dine_in'],
            'customer_notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:cash,qris'],
        ]);

        $order = DB::transaction(function () use ($cart, $validated): Order {
            $queueDate = now()->toDateString();
            $lastQueue = Order::query()
                ->whereDate('queue_date', $queueDate)
                ->lockForUpdate()
                ->max('queue_number') ?? 0;
            $queueNumber = (int) $lastQueue + 1;
            $subtotal = 0.0;
            $estimatedCogs = 0.0;
            $resolvedItems = [];

            foreach ($cart as $item) {
                $product = Product::query()
                    ->whereKey($item['product_id'])
                    ->where('is_active', true)
                    ->where('is_available', true)
                    ->firstOrFail();

                $variant = null;
                if (!empty($item['variant_id'])) {
                    $variant = ProductVariant::query()
                        ->whereKey($item['variant_id'])
                        ->where('product_id', $product->id)
                        ->where('is_available', true)
                        ->firstOrFail();
                }

                $customizationQuantities = collect($item['customizations'] ?? [])
                    ->mapWithKeys(fn (array $choice): array => [
                        (int) $choice['id'] => max(1, min(20, (int) ($choice['quantity'] ?? 1))),
                    ]);
                $customizationIds = $customizationQuantities->keys();
                $customizations = $product->customizations()
                    ->whereIn('id', $customizationIds)
                    ->where('is_available', true)
                    ->get();

                if ($customizations->count() !== $customizationIds->count()) {
                    abort(422, 'Pilihan kustomisasi berubah. Periksa keranjang.');
                }

                $customizationTotal = (float) $customizations->sum(function ($customization) use ($customizationQuantities): float {
                    $qty = $customization->group_type === 'multiple'
                        ? ($customizationQuantities[$customization->id] ?? 1)
                        : 1;

                    return (float) $customization->extra_price * $qty;
                });
                $unitPrice = (float) $product->price
                    + (float) ($variant?->price_adjustment ?? 0)
                    + $customizationTotal;
                $lineTotal = $unitPrice * (int) $item['quantity'];
                $unitCogs = $product->computedUnitCogs();
                $subtotal += $lineTotal;
                $estimatedCogs += $unitCogs * (int) $item['quantity'];

                $resolvedItems[] = compact(
                    'product', 'variant', 'customizations', 'customizationQuantities', 'customizationTotal',
                    'unitPrice', 'lineTotal', 'unitCogs', 'item'
                );
            }

            $isQris = $validated['payment_method'] === 'qris';
            $initialStatus = $isQris
                ? OrderStatus::WaitingPayment
                : OrderStatus::WaitingProcessing;

            $order = Order::query()->create([
                'order_number' => 'PN-'.now()->format('ymd').'-'.Str::upper(Str::random(10)),
                'queue_date' => $queueDate,
                'queue_number' => $queueNumber,
                'queue_code' => str_pad((string) $queueNumber, 3, '0', STR_PAD_LEFT),
                'order_source' => 'web',
                'order_type' => $validated['order_type'],
                'table_number' => $validated['order_type'] === 'dine_in'
                    ? $validated['table_number']
                    : null,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'status' => $initialStatus,
                'payment_status' => $isQris ? PaymentStatus::Pending : PaymentStatus::Unpaid,
                'payment_method' => $validated['payment_method'],
                'subtotal' => $subtotal,
                'additional_fee' => 0,
                'discount_amount' => 0,
                'total_amount' => $subtotal,
                'estimated_cogs' => $estimatedCogs,
                'customer_notes' => $validated['customer_notes'] ?? null,
                'status_history' => [[
                    'status' => $initialStatus->value,
                    'label' => $initialStatus->label(),
                    'actor' => 'Pelanggan',
                    'note' => 'Pesanan dibuat melalui website.',
                    'at' => now()->toIso8601String(),
                ]],
            ]);

            foreach ($resolvedItems as $resolved) {
                $orderItem = $order->items()->create([
                    'product_id' => $resolved['product']->id,
                    'product_variant_id' => $resolved['variant']?->id,
                    'product_name' => $resolved['product']->name,
                    'variant_name' => $resolved['variant']?->name,
                    'quantity' => (int) $resolved['item']['quantity'],
                    'unit_price' => $resolved['unitPrice'],
                    'customization_total' => $resolved['customizationTotal'],
                    'unit_cogs' => $resolved['unitCogs'],
                    'line_subtotal' => $resolved['lineTotal'],
                    'item_notes' => $resolved['item']['item_notes'] ?? null,
                ]);

                foreach ($resolved['customizations'] as $customization) {
                    $qty = $customization->group_type === 'multiple'
                        ? ($resolved['customizationQuantities'][$customization->id] ?? 1)
                        : 1;
                    $orderItem->customizations()->create([
                        'product_customization_id' => $customization->id,
                        'group_name' => $customization->group_name,
                        'option_name' => $qty > 1 ? "{$qty}× {$customization->option_name}" : $customization->option_name,
                        'extra_price' => (float) $customization->extra_price * $qty,
                    ]);
                }
            }

            if ($isQris) {
                Payment::query()->create([
                    'order_id' => $order->id,
                    'payment_code' => 'PAY-'.Str::upper(Str::random(12)),
                    'gateway' => 'manual_qris',
                    'payment_method' => 'qris',
                    'payment_type' => 'full',
                    'expected_amount' => $subtotal,
                    'paid_amount' => 0,
                    'status' => 'pending_review',
                ]);
            }

            return $order;
        }, 3);

        $request->session()->forget('cart');

        if ($validated['payment_method'] === 'qris') {
            return redirect()->route('order.payment', $order->order_number)
                ->with('status', 'Pesanan berhasil dibuat. Silakan lanjutkan pembayaran QRIS.');
        }

        return redirect()->route('order.show', $order->order_number)
            ->with('status', 'Pesanan berhasil dibuat. Silakan lakukan pembayaran tunai di kasir.');
    }
}
