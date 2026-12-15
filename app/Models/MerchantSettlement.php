<?php
namespace App\Models;
use App\Models\Concerns\Auditable; use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class MerchantSettlement extends Model {
    use HasCode; use Auditable;
    public const CODE_PREFIX='SET';
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean'];
    public function merchant(){return $this->belongsTo(Merchant::class);} public function orders(){return $this->hasMany(Order::class,'settlement_id');}
}
