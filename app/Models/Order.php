<?php
namespace App\Models;
use App\Models\Concerns\Auditable; use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class Order extends Model {
    use HasCode; use Auditable;
    public const CODE_PREFIX='ORD';
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean','order_value'=>'decimal:2','delivery_fee'=>'decimal:2','collected_amount'=>'decimal:2','merchant_commission_amount'=>'decimal:2','driver_commission_amount'=>'decimal:2',];
    public function merchant(){return $this->belongsTo(Merchant::class);} public function driver(){return $this->belongsTo(Driver::class);} public function zone(){return $this->belongsTo(Zone::class);} public function settlement(){return $this->belongsTo(MerchantSettlement::class,'settlement_id');} public function histories(){return $this->hasMany(OrderStatusHistory::class);} public function getNetProfitAttribute(): string { return \App\Support\Money::add(\App\Support\Money::sub($this->collected_amount, $this->order_value), $this->delivery_fee); }
}
