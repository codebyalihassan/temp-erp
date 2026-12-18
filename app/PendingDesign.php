<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class PendingDesign extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function cad(){
        return $this->belongsTo('App\Pdf', 'cad_id');
    }
    public function material(){
        return $this->belongsTo('App\Models\UsOrderMaterial', 'material_id');
    }
}
