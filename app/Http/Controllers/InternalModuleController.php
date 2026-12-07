<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\AuditLog;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\IngredientPurchase;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InternalModuleController extends Controller
{
    public function owner(string $module): View
    {
        abort_unless(in_array($module, ['orders','finance','audit','settings'], true), 404);
        return $this->renderModule('owner', $module);
    }

    private function renderModule(string $area, string $module): View
    {
        $data = ['area' => $area, 'module' => $module];

        if ($module === 'orders') {
            $data['orders'] = Order::with(['items', 'payments'])->latest()->paginate(30);
        } elseif ($module === 'finance') {
            $data['revenue'] = Order::where('payment_status', 'paid')->sum('total_amount');
            $data['expensesTotal'] = Expense::sum('amount');
            $data['cogs'] = Order::where('payment_status', 'paid')->sum('estimated_cogs');
            $data['ordersCount'] = Order::count();
            $data['paidCount'] = Order::where('payment_status', 'paid')->count();
            $data['recentOrders'] = Order::latest()->limit(15)->get();
            $data['recentExpenses'] = Expense::latest('expense_date')->limit(10)->get();
            $days = collect(range(6, 0))->map(fn ($i) => today()->subDays($i));
            $data['chartLabels'] = $days->map(fn ($day) => $day->format('d/m'))->all();
            $data['chartRevenue'] = $days->map(fn ($day) => (float) Order::whereDate('created_at', $day)->where('payment_status', 'paid')->sum('total_amount'))->all();
            $data['chartExpenses'] = $days->map(fn ($day) => (float) Expense::whereDate('expense_date', $day)->sum('amount'))->all();
        } elseif ($module === 'audit') {
            $data['logs'] = AuditLog::with('user')->latest('created_at')->paginate(30);
        } elseif ($module === 'settings') {
            $data['settings'] = BusinessSetting::orderBy('group')->orderBy('key')->get();
            $data['products'] = Product::with('category')->orderBy('sort_order')->get();
            $data['categories'] = Category::where('is_active', true)->orderBy('name')->get();
        }

        return view('internal.module', $data);
    }

    public function updateOrder(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['status'=>['required','in:waiting_processing,preparing,ready_for_pickup,completed,cancelled']]);
        $old = $order->status?->value ?? (string)$order->status;
        $status = OrderStatus::from($data['status']);
        $order->status = $status;
        if ($status === OrderStatus::ReadyForPickup) $order->ready_at = now();
        if ($status === OrderStatus::Completed) $order->completed_at = now();
        if ($status === OrderStatus::Cancelled) $order->cancelled_at = now();
        $order->appendStatusHistory($status, auth()->user()->name, 'Status diperbarui oleh petugas.');
        $order->save();
        AuditLog::record('order.status_updated','Status pesanan '.$order->order_number.' diperbarui.',$order,['status'=>$old],['status'=>$status->value]);
        return back()->with('status','Status pesanan berhasil diperbarui.');
    }

    public function destroyOrder(Order $order): RedirectResponse
    {
        abort_unless(
            $order->status === OrderStatus::Cancelled,
            422,
            'Hanya pesanan yang sudah dibatalkan yang dapat dihapus.'
        );

        $orderNumber = $order->order_number;

        DB::transaction(function () use ($order): void {
            $order->loadMissing('payments');
            foreach ($order->payments as $payment) {
                if ($payment->evidence_path && Storage::disk('local')->exists($payment->evidence_path)) {
                    Storage::disk('local')->delete($payment->evidence_path);
                }
            }

            $order->delete();
        });

        AuditLog::record('order.deleted', 'Pesanan dibatalkan '.$orderNumber.' dihapus dari database.');

        return back()->with('status', 'Pesanan '.$orderNumber.' berhasil dihapus.');
    }


    public function paymentEvidence(Payment $payment)
    {
        abort_unless(auth()->user()->isOwner(), 403);
        abort_unless($payment->evidence_path && Storage::disk('local')->exists($payment->evidence_path), 404);
        return response()->file(Storage::disk('local')->path($payment->evidence_path));
    }


    public function markCashPaid(Order $order): RedirectResponse
    {
        abort_unless($order->payment_method === 'cash', 422, 'Metode pembayaran pesanan ini bukan tunai.');
        abort_if($order->payment_status === PaymentStatus::Paid, 422, 'Pesanan sudah lunas.');
        $order->payment_status = PaymentStatus::Paid;
        $order->paid_at = now();
        if ($order->status === OrderStatus::WaitingPayment) $order->status = OrderStatus::PaymentSuccess;
        $order->appendStatusHistory($order->status, auth()->user()->name, 'Pembayaran tunai diterima petugas.');
        $order->save();
        AuditLog::record('payment.cash_received','Pembayaran tunai pesanan '.$order->order_number.' diterima.',$order);
        return back()->with('status','Pembayaran tunai ditandai lunas.');
    }

    public function verifyPayment(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate(['decision'=>['required','in:approve,reject']]);
        if ($payment->status !== 'pending_review') return back()->withErrors(['payment'=>'Pembayaran ini sudah diproses.']);
        $order = $payment->order;
        if (!$order) return back()->withErrors(['payment'=>'Pesanan tidak ditemukan.']);
        if ($data['decision'] === 'approve') {
            DB::transaction(function() use($payment,$order) {
                $payment->update(['status'=>'paid','paid_amount'=>$payment->expected_amount,'paid_at'=>now(),'verified_by'=>auth()->id()]);
                $order->payment_status = PaymentStatus::Paid;
                $order->paid_at = now();
                $order->status = OrderStatus::PaymentSuccess;
                $order->appendStatusHistory(OrderStatus::PaymentSuccess,auth()->user()->name,'Pembayaran QRIS diverifikasi.');
                $order->save();
            });
            AuditLog::record('payment.qris_approved','Bukti QRIS pesanan '.$order->order_number.' disetujui.',$payment);
            return back()->with('status','Pembayaran QRIS disetujui.');
        }
        $payment->update(['status'=>'rejected','verified_by'=>auth()->id()]);
        $order->payment_status = PaymentStatus::Failed;
        $order->status = OrderStatus::WaitingPayment;
        $order->save();
        AuditLog::record('payment.qris_rejected','Bukti QRIS pesanan '.$order->order_number.' ditolak.',$payment);
        return back()->with('status','Bukti QRIS ditolak. Pelanggan perlu menghubungi kasir.');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $v=$request->validate(['title'=>['required','string','max:160'],'category'=>['required','string','max:80'],'amount'=>['required','numeric','min:1'],'expense_date'=>['required','date'],'notes'=>['nullable','string','max:1000']]);
        $expense=Expense::create(['expense_number'=>'EXP-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),'title'=>$v['title'],'category'=>$v['category'],'amount'=>$v['amount'],'expense_date'=>$v['expense_date'],'notes'=>$v['notes']??null,'created_by'=>auth()->id()]);
        AuditLog::record('expense.created','Pengeluaran '.$expense->title.' dicatat.',$expense);
        return back()->with('status','Pengeluaran berhasil dicatat.');
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:160'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        $imagePath = null;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = 'product-'.Str::uuid().'.'.$file->getClientOriginalExtension();
            $file->move(public_path('images/menu'), $filename);
            $imagePath = 'menu/'.$filename;
        }
        $product = Product::create([
            'category_id' => $v['category_id'], 'name' => $v['name'],
            'slug' => Str::slug($v['name']).'-'.Str::lower(Str::random(5)),
            'price' => $v['price'], 'cost_price' => $v['cost_price'] ?? 0,
            'description' => $v['description'] ?? null, 'image_path' => $imagePath,
            'is_available' => true, 'is_active' => true,
        ]);
        AuditLog::record('product.created', 'Produk '.$product->name.' ditambahkan.', $product);
        return back()->with('status', 'Produk berhasil ditambahkan.');
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        $old = $product->only(['name', 'price', 'cost_price', 'category_id', 'description', 'image_path']);
        $imagePath = $product->image_path;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = 'product-'.Str::uuid().'.'.$file->getClientOriginalExtension();
            $file->move(public_path('images/menu'), $filename);
            $imagePath = 'menu/'.$filename;
        }
        $product->update([
            'name' => $v['name'], 'slug' => Str::slug($v['name']).'-'.$product->id,
            'price' => $v['price'], 'cost_price' => $v['cost_price'] ?? 0,
            'category_id' => $v['category_id'], 'description' => $v['description'] ?? null,
            'image_path' => $imagePath,
        ]);
        AuditLog::record('product.updated', 'Produk '.$product->name.' diperbarui.', $product, $old, $product->only(['name', 'price', 'cost_price', 'category_id', 'description', 'image_path']));
        return back()->with('status', 'Data menu berhasil diperbarui.');
    }

    public function toggleProduct(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active, 'is_available' => ! $product->is_active]);
        AuditLog::record('product.toggled', 'Status menu '.$product->name.' diubah.', $product);
        return back()->with('status', 'Status menu diperbarui.');
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $v=$request->validate(['business_name'=>['required','string','max:160'],'business_phone'=>['nullable','string','max:30'],'business_address'=>['nullable','string','max:500'],'default_theme'=>['nullable','in:light,dark']]);
        foreach($v as $key=>$value) { if ($value !== null) BusinessSetting::setValue($key,$value,'string','general',$key); }
        AuditLog::record('settings.updated','Pengaturan usaha diperbarui.');
        return back()->with('status','Pengaturan usaha berhasil disimpan.');
    }
}
