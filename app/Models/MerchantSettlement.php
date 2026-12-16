<?php
namespace App\Models;
use App\Models\Concerns\Auditable; use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class MerchantSettlement extends Model {
    use HasCode; use Auditable;
    public const CODE_PREFIX='SET';
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean','collected_total'=>'decimal:2','delivery_fees_total'=>'decimal:2','commission_total'=>'decimal:2','net_amount'=>'decimal:2',];
    public function merchant(){return $this->belongsTo(Merchant::class);} public function orders(){return $this->hasMany(Order::class,'settlement_id');}
}
