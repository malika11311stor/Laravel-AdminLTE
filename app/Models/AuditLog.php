<?php
namespace App\Models;
use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class AuditLog extends Model {
    use HasCode; 
    public const CODE_PREFIX='AUD';
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean'];
    public function user(){return $this->belongsTo(User::class);}
}
