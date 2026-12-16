<?php

namespace App\Services;

use App\Models\Merchant;
use App\Models\MerchantSettlement;
use App\Models\Order;
use App\Models\Transfer;
use App\Models\TreasuryTransaction;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MerchantSettlementService
{
    public function settle(Merchant $merchant, ?string $notes = null): MerchantSettlement
    {
        return DB::transaction(function () use ($merchant, $notes) {
            $orders = Order::query()
                ->where('merchant_id', $merchant->id)
                ->where('status', 'delivered')
                ->whereNull('settlement_id')
                ->lockForUpdate()
                ->get();

            if ($orders->isEmpty()) {
                throw new InvalidArgumentException('لا توجد طلبات مسلّمة غير مسوّاة لهذا التاجر.');
            }

            $collected = Money::sum($orders, 'collected_amount');
            $fees = Money::sum($orders, 'delivery_fee');
            $commission = Money::sum($orders, 'merchant_commission_amount');
            // Exact decimal subtraction of already-rounded amounts; no re-rounding.
            $net = Money::sub(Money::sub($collected, $fees), $commission);

            $settlement = MerchantSettlement::create([
                'merchant_id' => $merchant->id,
                'settlement_date' => now()->toDateString(),
                'orders_count' => $orders->count(),
                'collected_total' => $collected,
                'delivery_fees_total' => $fees,
                'commission_total' => $commission,
                'net_amount' => $net,
                'status' => 'completed',
                'notes' => $notes,
                'is_demo' => (bool) $merchant->is_demo,
            ]);

            Order::query()->whereIn('id', $orders->pluck('id'))->update([
                'settlement_id' => $settlement->id,
                'settled_at' => now(),
                'transfer_status' => 'completed',
            ]);

            $merchant->increment('paid_amount', $net);

            Transfer::create([
                'dedupe_key' => 'merchant_settlement:' . $settlement->id,
                'transfer_date' => now()->toDateString(),
                'transfer_time' => now()->format('H:i'),
                'invoice_number' => 'INV-' . str_pad((string) $settlement->id, 4, '0', STR_PAD_LEFT),
                'merchant_id' => $merchant->id,
                'amount' => $net,
                'from_account' => 'company',
                'to_account' => 'merchant',
                'status' => 'completed',
                'notes' => 'تسوية تاجر ' . $settlement->code,
                'is_demo' => (bool) $merchant->is_demo,
            ]);

            TreasuryTransaction::create([
                'dedupe_key' => 'merchant_settlement:' . $settlement->id,
                'transaction_date' => now()->toDateString(),
                'type' => 'expense',
                'category' => 'merchant_settlement',
                'amount' => $net,
                'payment_method' => 'bank_transfer',
                'merchant_id' => $merchant->id,
                'from_account' => 'company',
                'to_account' => 'merchant',
                'notes' => 'تسوية تاجر ' . $settlement->code,
                'is_demo' => (bool) $merchant->is_demo,
            ]);

            return $settlement;
        });
    }
}
