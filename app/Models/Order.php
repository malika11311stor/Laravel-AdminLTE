<?php
namespace App\Models;
use App\Models\Concerns\Auditable; use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class Order extends Model {
    use HasCode; use Auditable;
    public const CODE_PREFIX='ORD';
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean'];
    public function merchant(){return $this->belongsTo(Merchant::class);} public function driver(){return $this->belongsTo(Driver::class);} public function zone(){return $this->belongsTo(Zone::class);} public function settlement(){return $this->belongsTo(MerchantSettlement::class,'settlement_id');} public function histories(){return $this->hasMany(OrderStatusHistory::class);} public function getNetProfitAttribute(){return (float)$this->collected_amount-(float)$this->order_value+(float)$this->delivery_fee;}
}
