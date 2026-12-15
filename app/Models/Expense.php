<?php
namespace App\Models;
use App\Models\Concerns\Auditable; use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class Expense extends Model {
    use HasCode; use Auditable;
    public const CODE_PREFIX='EXP';
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean'];
    public function driver(){return $this->belongsTo(Driver::class);} public function vehicle(){return $this->belongsTo(Vehicle::class);}
}
