<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Enums\PaymentStatus;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function trackForm(): View
    {
        return view('customer.track-order');
    }

    public function track(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:80'],
            'customer_phone' => ['required', 'string', 'max:30'],
        ], [
            'order_number.required' => 'Nomor pesanan wajib diisi.',
            'customer_phone.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $order = Order::query()
            ->where('order_number', trim($validated['order_number']))
            ->where('customer_phone', trim($validated['customer_phone']))
            ->first();

        if (!$order) {
            return back()->withInput()->withErrors([
                'tracking' => 'Pesanan tidak ditemukan. Periksa kembali nomor pesanan dan nomor WhatsApp yang digunakan saat checkout.',
            ]);
        }

        return redirect()->route('order.show', $order->order_number);
    }

    public function payment(string $orderNumber): View|RedirectResponse
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with(['items.customizations', 'payments'])
            ->firstOrFail();

        if ($order->payment_method !== 'qris') {
            return redirect()->route('order.show', $order->order_number);
        }

        if ($order->payment_status->value === 'paid') {
            return redirect()->route('order.show', $order->order_number)
                ->with('status', 'Pembayaran pesanan ini sudah terverifikasi.');
        }

        $payment = $order->payments()->latest('id')->first();

        return view('customer.payment', compact('order', 'payment'));
    }

    public function uploadEvidence(Request $request, string $orderNumber): RedirectResponse
    {
        $validated = $request->validate([
            'customer_phone' => ['required', 'string', 'max:30'],
            'evidence' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'customer_note' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_phone.required' => 'Nomor WhatsApp wajib diisi untuk verifikasi pesanan.',
            'evidence.required' => 'Silakan pilih screenshot bukti pembayaran.',
            'evidence.image' => 'Bukti pembayaran harus berupa gambar.',
            'evidence.mimes' => 'Format bukti harus JPG, JPEG, PNG, atau WEBP.',
            'evidence.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->where('customer_phone', trim($validated['customer_phone']))
            ->with('payments')
            ->first();

        if (!$order) {
            return back()->withErrors(['customer_phone' => 'Nomor pesanan atau nomor WhatsApp tidak sesuai.']);
        }

        if ($order->payment_method !== 'qris') {
            return redirect()->route('order.show', $order->order_number)
                ->withErrors(['payment' => 'Unggah bukti hanya tersedia untuk pembayaran QRIS.']);
        }

        if ($order->payment_status === PaymentStatus::Paid) {
            return redirect()->route('order.show', $order->order_number)
                ->with('status', 'Pembayaran pesanan ini sudah terverifikasi.');
        }

        $payment = $order->payments()->latest('id')->first();
        if (!$payment) {
            return back()->withErrors(['payment' => 'Data pembayaran tidak ditemukan. Hubungi Pemilik Pak No.']);
        }
        if ($payment->status === 'paid') {
            return redirect()->route('order.show', $order->order_number);
        }

        $path = $request->file('evidence')->store('payment-evidence', 'local');
        if ($payment->evidence_path && Storage::disk('local')->exists($payment->evidence_path)) {
            Storage::disk('local')->delete($payment->evidence_path);
        }

        $payment->update([
            'evidence_path' => $path,
            'customer_note' => $validated['customer_note'] ?? null,
            'status' => 'pending_review',
        ]);

        $order->payment_status = PaymentStatus::Pending;
        $order->save();

        return redirect()->route('order.payment', $order->order_number)
            ->with('status', 'Bukti pembayaran berhasil dikirim. Tunggu verifikasi dari Pemilik Pak No.');
    }

    public function show(string $orderNumber): View
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with(['items.customizations'])
            ->firstOrFail();

        return view('customer.order', compact('order'));
    }

    public function receipt(string $orderNumber): View
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with(['items.customizations'])
            ->firstOrFail();

        return view('customer.receipt', compact('order'));
    }
}
