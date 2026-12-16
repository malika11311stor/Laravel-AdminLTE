<?php
namespace App\Models;
use App\Models\Concerns\Auditable; use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class TreasuryTransaction extends Model {
    use HasCode; use Auditable;
    public const CODE_PREFIX='TRX';
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean','amount'=>'decimal:2',];
    public function order(){return $this->belongsTo(Order::class);} public function merchant(){return $this->belongsTo(Merchant::class);} public function driver(){return $this->belongsTo(Driver::class);}
}
