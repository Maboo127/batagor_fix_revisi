<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();

        $todaySales = (float) Sale::query()->whereDate('sale_date', $today)->sum('net_revenue');
        $todayOrdersCount = Order::query()->whereDate('queue_date', $today)->count();
        $processingCount = Order::query()
            ->whereDate('queue_date', $today)
            ->whereIn('status', [
                OrderStatus::PaymentSuccess->value,
                OrderStatus::WaitingProcessing->value,
                OrderStatus::Preparing->value,
            ])->count();
        $completedCount = Order::query()
            ->whereDate('queue_date', $today)
            ->where('status', OrderStatus::Completed->value)
            ->count();
        $waitingPaymentCount = Order::query()
            ->whereDate('queue_date', $today)
            ->where('status', OrderStatus::WaitingPayment->value)
            ->count();
        $todayExpenses = (float) Expense::query()->whereDate('expense_date', $today)->sum('amount');
        $todayCogs = (float) Sale::query()->whereDate('sale_date', $today)->sum('cogs_amount');
        $estimatedNetProfit = $todaySales - $todayCogs - $todayExpenses;
        $lowStockCount = Ingredient::query()->where('is_active', true)->whereColumn('current_stock', '<=', 'minimum_stock')->count();
        $activeProductsCount = Product::query()->where('is_active', true)->count();

        return view('admin.dashboard', compact(
            'todaySales',
            'todayOrdersCount',
            'processingCount',
            'completedCount',
            'waitingPaymentCount',
            'todayExpenses',
            'todayCogs',
            'estimatedNetProfit',
            'lowStockCount',
            'activeProductsCount'
        ));
    }
}
