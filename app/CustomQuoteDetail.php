<?php

namespace App;

use App\Models\UsCustomerOrderLatestDetails;
use Composer\DependencyResolver\Request;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class CustomQuoteDetail extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            $order->order_no = static::getMaxOrderId();
//            dd($order);
        });
    }
    public static function getMaxOrderId()
    {
        $query_max_orderid = UsCustomerOrderLatestDetails::max('order_no');
//        dd($query_max_orderid);
        if ($query_max_orderid == null) {
            $query_max_orderid = static::max('id');
        }


        return $query_max_orderid + 1;
    }


}
