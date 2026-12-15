<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\TreasuryTransaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    public const TRANSITIONS = [
        'new' => ['preparing', 'out_for_delivery', 'postponed', 'rejected'],
        'preparing' => ['out_for_delivery', 'postponed', 'rejected'],
        'out_for_delivery' => ['delivered', 'no_answer', 'postponed', 'rejected', 'returned'],
        'no_answer' => ['out_for_delivery', 'postponed', 'returned'],
        'postponed' => ['preparing', 'out_for_delivery', 'rejected', 'returned'],
        'delivered' => ['returned'],
        'rejected' => ['returned'],
        'returned' => [],
    ];

    public function changeStatus(Order $order, string $newStatus, ?int $userId = null, ?string $notes = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $userId, $notes) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $old = $order->status;
            if ($old === $newStatus) {
                return $order;
            }
            if ($order->settled_at) {
                throw new InvalidArgumentException('لا يمكن تغيير حالة طلب تمت تسويته.');
            }
            if (!in_array($newStatus, self::TRANSITIONS[$old] ?? [], true)) {
                throw new InvalidArgumentException("انتقال غير مسموح من {$old} إلى {$newStatus}.");
            }

            $order->status = $newStatus;
            if (in_array($newStatus, ['no_answer', 'postponed', 'rejected'], true)) {
                $order->attempts = (int) $order->attempts + 1;
            }
            if ($newStatus === 'delivered') {
                if ((float) $order->collected_amount <= 0) {
                    $order->collected_amount = (float) $order->order_value + (float) $order->delivery_fee;
                }
                $merchant = $order->merchant;
                $order->merchant_commission_amount = $merchant->commission_type === 'percent'
                    ? round((float) $order->order_value * (float) $merchant->commission_value / 100, 2)
                    : (float) $merchant->commission_value;
                $order->driver_commission_amount = (float) ($order->driver?->commission_per_delivery ?? 0);
            }
            if ($newStatus === 'returned') {
                $order->return_status = 'returned';
            }
            $order->save();

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'old_status' => $old,
                'new_status' => $newStatus,
                'user_id' => $userId,
                'notes' => $notes,
                'is_demo' => (bool) $order->is_demo,
            ]);

            if ($newStatus === 'delivered' && (float) $order->collected_amount > 0) {
                TreasuryTransaction::firstOrCreate(
                    ['order_id' => $order->id, 'category' => 'cash_collection'],
                    [
                        'transaction_date' => now()->toDateString(),
                        'type' => 'income',
                        'amount' => $order->collected_amount,
                        'payment_method' => $order->payment_method === 'partial' ? 'cash' : $order->payment_method,
                        'merchant_id' => $order->merchant_id,
                        'driver_id' => $order->driver_id,
                        'from_account' => 'driver',
                        'to_account' => 'treasury',
                        'notes' => 'تحصيل طلب ' . $order->code,
                        'is_demo' => (bool) $order->is_demo,
                    ]
                );
            }

            return $order->fresh();
        });
    }
}
