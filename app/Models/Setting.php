<?php
namespace App\Models;
use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
class Setting extends Model {
    use HasCode; 
    
    protected $guarded=[];
    protected $casts=['is_demo'=>'boolean','is_active'=>'boolean'];
    
}
