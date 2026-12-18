<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


use OwenIt\Auditing\Contracts\Auditable;

class LogsPdf extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    public function pdf(){
        return $this->belongsTo(Pdf::class)->with('customer','sale');
    }
}
