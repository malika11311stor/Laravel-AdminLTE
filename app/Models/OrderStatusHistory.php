<?php
namespace App\Models;
use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class OrderStatusHistory extends Model {
    use HasCode; 
    
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean'];
    public function order(){return $this->belongsTo(Order::class);}
}
