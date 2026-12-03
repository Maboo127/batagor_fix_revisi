<?php

namespace App\Http\Controllers\Owner;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalRevenue = (float) Sale::query()->sum('net_revenue');
        $totalCogs = (float) Sale::query()->sum('cogs_amount');
        $totalExpenses = (float) Expense::query()->sum('amount');
        $netProfit = $totalRevenue - $totalCogs - $totalExpenses;
        $totalOrders = Order::query()->count();
        $activeQueueCount = Order::query()
            ->whereDate('queue_date', now()->toDateString())
            ->whereIn('status', [
                OrderStatus::WaitingPayment->value,
                OrderStatus::PaymentSuccess->value,
                OrderStatus::WaitingProcessing->value,
                OrderStatus::Preparing->value,
                OrderStatus::ReadyForPickup->value,
            ])->count();

        $adminCount = User::query()
            ->whereHas('role', fn ($q) => $q->where('name', 'admin'))
            ->count();
        $lowStockIngredients = Ingredient::query()
            ->where('is_active', true)
            ->whereColumn('current_stock', '<=', 'minimum_stock')
            ->get();
        $recentLogs = AuditLog::query()->with('user')->latest('created_at')->limit(8)->get();

        return view('owner.dashboard', compact(
            'totalRevenue',
            'totalCogs',
            'totalExpenses',
            'netProfit',
            'totalOrders',
            'activeQueueCount',
            'adminCount',
            'lowStockIngredients',
            'recentLogs'
        ));
    }
}
