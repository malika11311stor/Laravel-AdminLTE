<?php
namespace App\Models;
use App\Models\Concerns\Auditable; use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class Merchant extends Model {
    use HasCode; use Auditable;
    public const CODE_PREFIX='MCH';
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean'];
    public function orders(){return $this->hasMany(Order::class);} public function settlements(){return $this->hasMany(MerchantSettlement::class);}
}
