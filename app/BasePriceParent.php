<?php

namespace App;

use App\Models\BasePrice;
use App\Models\FileType;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class BasePriceParent extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillables = [ 'id'];

    public function fileType(){
        return $this->hasOne(FileType::class,'id','type');
    }

    public function basePrice()
    {
        return $this->hasMany(BasePrice::class,'p_id','id');
    }

}
