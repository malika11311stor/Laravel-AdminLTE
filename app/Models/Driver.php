<?php
namespace App\Models;
use App\Models\Concerns\Auditable; use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class Driver extends Model {
    use HasCode; use Auditable;
    public const CODE_PREFIX='DRV';
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean','commission_per_delivery'=>'decimal:2','commission_amount'=>'decimal:2','advances'=>'decimal:2'];
    public function orders(){return $this->hasMany(Order::class);} public function vehicles(){return $this->hasMany(Vehicle::class);} public function user(){return $this->belongsTo(User::class);}
}
