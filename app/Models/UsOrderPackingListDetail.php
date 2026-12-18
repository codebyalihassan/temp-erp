<?php

namespace App\Models;

use App\OrderSkuName;
use App\SkuPackingListDetail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class  UsOrderPackingListDetail extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use HasFactory;

    public function pakinglist(){
        return $this->hasone(UsOrderPackingList::class,'id','us_packing_list_id');
    }
    public function skus(){
        return $this->hasMany(SkuPackingListDetail::class,'detail_id');
    }
    public function getQtytotalAttribute()
    {
        $qty = $this->qty;
        if(is_string($qty)){
            $qty = json_decode($qty);
        }
        if($qty){
            return array_sum($qty);
        }
        return 0;
    }

    public function getNewproductAttribute()
    {
//dd('as');

            $commodity = json_decode($this->commodity);
            $qty = json_decode($this->qty);
            $newProduct = [];
            foreach ($commodity as $key => $single) {
                $newProduct[$key] = $single . " || " . $qty[$key];
            }
            return $newProduct;

    }



}
