<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MylarProductionCombinationDetail extends Model
{
    use HasFactory;

    protected $table = 'mylar_bag_production_combination_details';

    public function mylarProduction()
    {
        return $this->belongsTo(MylarProductionCombination::class, 'combination_id', 'id');
    }

    public function usCustomerOrder()
    {
        return $this->belongsTo(UsCustomerOrder::class, 'order_id', 'id');
    }


}
