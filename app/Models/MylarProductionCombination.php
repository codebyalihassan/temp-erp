<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MylarProductionCombinationDetail;

class MylarProductionCombination extends Model
{
    use HasFactory;
    protected $table='mylar_bag_production_combinations';


    public function productionDetail()
    {
      return  $this->hasMany(MylarProductionCombinationDetail::class,'id','combination_id');
    }


}
