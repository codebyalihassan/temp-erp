<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Commodity;
use OwenIt\Auditing\Contracts\Auditable;

class CustomInvoiceDetail extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;


    public function commodity(){
        return $this->belongsTo('App\Commodity');
    }

}
