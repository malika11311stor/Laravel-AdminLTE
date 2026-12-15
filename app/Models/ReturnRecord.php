<?php
namespace App\Models;
use App\Models\Concerns\Auditable; use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class ReturnRecord extends Model {
    use HasCode; use Auditable;
    public const CODE_PREFIX='RET';
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean'];
    protected $table='returns'; public function order(){return $this->belongsTo(Order::class);} public function merchant(){return $this->belongsTo(Merchant::class);} public function driver(){return $this->belongsTo(Driver::class);}
}
