<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderActionController extends Controller
{
    public function status(Request $request, Order $order, OrderService $service)
    {
        abort_unless(auth()->user()->hasAnyRole(['Admin', 'Ops', 'Manager', 'Driver']), 403);
        if (auth()->user()->hasRole('Driver') && auth()->user()->driver_id !== $order->driver_id) {
            abort(403);
        }
        $data = $request->validate([
            'status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        try {
            $service->changeStatus($order, $data['status'], auth()->id(), $data['notes'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }
        return back()->with('success', 'تم تحديث حالة الطلب.');
    }
}
