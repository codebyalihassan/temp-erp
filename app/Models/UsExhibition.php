<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class UsExhibition extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    public function exhibition_leads(){
        return $this->hasMany(UsExhibitionLead::class,'exhibition_id','id');
    }
}
