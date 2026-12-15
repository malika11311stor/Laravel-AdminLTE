<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\TreasuryTransaction;
use App\Support\Erp;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $total = Order::count();
        $delivered = Order::where('status', 'delivered')->count();
        $returned = Order::where('status', 'returned')->count();
        $kpis = [
            'total_orders' => $total,
            'delivered' => $delivered,
            'delivery_rate' => $total ? round($delivered / $total * 100, 1) : 0,
            'returned' => $returned,
            'revenue' => (float) Order::sum('collected_amount'),
            'expenses' => (float) Expense::sum('amount'),
            'open_alerts' => Alert::where('status', 'open')->count(),
            'treasury_net' => (float) TreasuryTransaction::where('type', 'income')->sum('amount')
                - (float) TreasuryTransaction::where('type', 'expense')->sum('amount'),
        ];
        $kpis['net_profit'] = $kpis['revenue'] - $kpis['expenses'];

        $statusCounts = Order::select('status', DB::raw('COUNT(*) as c'))->groupBy('status')->pluck('c', 'status');
        $statusChart = [
            'labels' => array_values(Erp::orderStatuses()),
            'data' => array_map(fn ($k) => (int) ($statusCounts[$k] ?? 0), array_keys(Erp::orderStatuses())),
        ];

        $paymentCounts = Order::select('payment_method', DB::raw('COUNT(*) as c'))->groupBy('payment_method')->pluck('c', 'payment_method');
        $paymentChart = [
            'labels' => array_values(Erp::paymentMethods()),
            'data' => array_map(fn ($k) => (int) ($paymentCounts[$k] ?? 0), array_keys(Erp::paymentMethods())),
        ];

        $days = collect(range(6, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $daily = Order::select(DB::raw('DATE(order_date) as d'), DB::raw('COUNT(*) as c'), DB::raw('SUM(collected_amount) as rev'))
            ->where('order_date', '>=', now()->subDays(6)->toDateString())
            ->groupBy('d')->get()->keyBy('d');
        $dailyExpenses = Expense::select(DB::raw('DATE(expense_date) as d'), DB::raw('SUM(amount) as total'))
            ->where('expense_date', '>=', now()->subDays(6)->toDateString())
            ->groupBy('d')->pluck('total', 'd');
        $weekChart = [
            'labels' => $days->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d/m'))->all(),
            'orders' => $days->map(fn ($d) => (int) ($daily[$d]->c ?? 0))->all(),
            'revenue' => $days->map(fn ($d) => (float) ($daily[$d]->rev ?? 0))->all(),
            'expenses' => $days->map(fn ($d) => (float) ($dailyExpenses[$d] ?? 0))->all(),
        ];

        $drivers = Driver::withCount([
            'orders',
            'orders as delivered_count' => fn ($q) => $q->where('status', 'delivered'),
            'orders as returned_count' => fn ($q) => $q->where('status', 'returned'),
        ])->withSum('orders as collected_sum', 'collected_amount')
            ->orderByDesc('orders_count')->limit(10)->get();

        $merchants = Merchant::withCount([
            'orders',
            'orders as delivered_count' => fn ($q) => $q->where('status', 'delivered'),
            'orders as returned_count' => fn ($q) => $q->where('status', 'returned'),
        ])->withSum('orders as revenue_sum', 'order_value')
            ->orderByDesc('orders_count')->limit(10)->get();

        $demoMode = Order::where('is_demo', true)->exists();

        return view('dashboard.index', compact('kpis', 'statusChart', 'paymentChart', 'weekChart', 'drivers', 'merchants', 'demoMode'));
    }
}
