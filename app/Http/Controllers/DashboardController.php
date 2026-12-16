<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\TreasuryTransaction;
use App\Support\DriverScope;
use App\Support\Erp;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $driverOnly = DriverScope::isDriverOnly($user);
        $orders = fn () => DriverScope::scopeOrders(Order::query(), $user);
        $total = $orders()->count();
        $delivered = $orders()->where('status', 'delivered')->count();
        $returned = $orders()->where('status', 'returned')->count();
        $kpis = [
            'total_orders' => $total,
            'delivered' => $delivered,
            'delivery_rate' => $total ? round($delivered / $total * 100, 1) : 0,
            'returned' => $returned,
            'revenue' => Money::normalize((string) $orders()->sum('collected_amount')),
            'expenses' => Money::normalize((string) Expense::when($driverOnly, fn ($q) => $q->where('driver_id', $user->driver_id ?? 0))->sum('amount')),
            'open_alerts' => $driverOnly ? 0 : Alert::where('status', 'open')->count(),
            'treasury_net' => Money::sub(
                (string) TreasuryTransaction::when($driverOnly, fn ($q) => $q->where('driver_id', $user->driver_id ?? 0))->where('type', 'income')->sum('amount'),
                (string) TreasuryTransaction::when($driverOnly, fn ($q) => $q->where('driver_id', $user->driver_id ?? 0))->where('type', 'expense')->sum('amount')
            ),
        ];
        $kpis['net_profit'] = Money::sub($kpis['revenue'], $kpis['expenses']);

        $statusCounts = $orders()->select('status', DB::raw('COUNT(*) as c'))->groupBy('status')->pluck('c', 'status');
        $statusChart = [
            'labels' => array_values(Erp::orderStatuses()),
            'data' => array_map(fn ($k) => (int) ($statusCounts[$k] ?? 0), array_keys(Erp::orderStatuses())),
        ];

        $paymentCounts = $orders()->select('payment_method', DB::raw('COUNT(*) as c'))->groupBy('payment_method')->pluck('c', 'payment_method');
        $paymentChart = [
            'labels' => array_values(Erp::paymentMethods()),
            'data' => array_map(fn ($k) => (int) ($paymentCounts[$k] ?? 0), array_keys(Erp::paymentMethods())),
        ];

        $days = collect(range(6, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $daily = $orders()->select(DB::raw('DATE(order_date) as d'), DB::raw('COUNT(*) as c'), DB::raw('SUM(collected_amount) as rev'))
            ->where('order_date', '>=', now()->subDays(6)->toDateString())
            ->groupBy('d')->get()->keyBy('d');
        $dailyExpenses = Expense::when($driverOnly, fn ($q) => $q->where('driver_id', $user->driver_id ?? 0))
            ->select(DB::raw('DATE(expense_date) as d'), DB::raw('SUM(amount) as total'))
            ->where('expense_date', '>=', now()->subDays(6)->toDateString())
            ->groupBy('d')->pluck('total', 'd');
        $weekChart = [
            'labels' => $days->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d/m'))->all(),
            'orders' => $days->map(fn ($d) => (int) ($daily[$d]->c ?? 0))->all(),
            // Display-only float for Chart.js; exact sums, never reused in money math.
            'revenue' => $days->map(fn ($d) => (float) Money::normalize((string) ($daily[$d]->rev ?? 0)))->all(),
            'expenses' => $days->map(fn ($d) => (float) Money::normalize((string) ($dailyExpenses[$d] ?? 0)))->all(),
        ];

        $drivers = Driver::when($driverOnly, fn ($q) => $q->where('id', $user->driver_id ?? 0))->withCount([
            'orders',
            'orders as delivered_count' => fn ($q) => $q->where('status', 'delivered'),
            'orders as returned_count' => fn ($q) => $q->where('status', 'returned'),
        ])->withSum('orders as collected_sum', 'collected_amount')
            ->orderByDesc('orders_count')->limit(10)->get();

        $merchants = Merchant::when($driverOnly, fn ($q) => $q->whereHas('orders', fn ($o) => $o->where('driver_id', $user->driver_id ?? 0)))->withCount([
            'orders' => fn ($q) => $driverOnly ? $q->where('driver_id', $user->driver_id ?? 0) : $q,
            'orders as delivered_count' => fn ($q) => $q->where('status', 'delivered')->when($driverOnly, fn ($x) => $x->where('driver_id', $user->driver_id ?? 0)),
            'orders as returned_count' => fn ($q) => $q->where('status', 'returned')->when($driverOnly, fn ($x) => $x->where('driver_id', $user->driver_id ?? 0)),
        ])->withSum(['orders as revenue_sum' => fn ($q) => $driverOnly ? $q->where('driver_id', $user->driver_id ?? 0) : $q], 'order_value')
            ->orderByDesc('orders_count')->limit(10)->get();

        $demoMode = Order::where('is_demo', true)->exists();

        return view('dashboard.index', compact('kpis', 'statusChart', 'paymentChart', 'weekChart', 'drivers', 'merchants', 'demoMode'));
    }
}
