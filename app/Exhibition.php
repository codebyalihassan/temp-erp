<?php

namespace App;

use App\Models\UsCustomerOrderDetails;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Exhibition extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;


    public function ex_product_category(){
        return $this->hasOne(ExhibitionProductCategory::class,'id','cat_id');
}

    public function ex_product(){
        return $this->hasMany(ExhibitionProduct::class,'category_id','cat_id');
    }
    public function ex_visitors(){
        return $this->hasMany(ExhibitionDetail::class,'p_id','id');
    }

    public function total_lead(){
        return $this->hasMany(ExhibitionDetail::class,'p_id','id')->orderBy("id","DESC");
    }



}
