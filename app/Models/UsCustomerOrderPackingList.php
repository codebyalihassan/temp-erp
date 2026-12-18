<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsCustomerOrderPackingList extends Model
{
    protected $table = 'us_customer_order_packing_lists';

    protected $fillable = [
        'us_customer_order_id',
        'packing_list_id',
    ];
}
