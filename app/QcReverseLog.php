<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;


use OwenIt\Auditing\Contracts\Auditable;

class QcReverseLog extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    public function pdf(){
        return $this->belongsTo(Pdf::class);
    }
    
    public function user(){
        return $this->belongsTo(User::class);
    }
}
