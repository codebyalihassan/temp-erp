<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
use App\Audit;

class OrderPrint247 extends Model implements Auditable
{
use \OwenIt\Auditing\Auditable;

    use HasFactory;
    protected $table = 'order_print247';
    public function detail(){
    return $this->hasOne(Audit::class,'auditable_id','id')->where('auditable_type','App\Models\OrderPrint247');
}
}
