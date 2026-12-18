<?php

namespace App;

use App\Models\CustomerShipTo;
use App\Models\UsCustomerOrderLatestDetails;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class CommercialOrderDetail extends Model implements Auditable
{
    use HasFactory,  \OwenIt\Auditing\Auditable;

    protected $appends = ["all_qty", "finishes"];

    public function subcategory()
    {
        return $this->hasOne('App\CommercialOrderCategory', 'id', 'sub_category_id')->with("detail");
    }

    public function customer_ship_to()
    {
        return $this->belongsTo(CustomerShipTo::class, 'shipping_id', 'id');
    }

    public function product()
    {
        return $this->belongsTo(CommercialOrderProduct::class, 'board_id', 'sinalite_id');
    }

    public function getAllQtyAttribute()
    {
        $sku_qty1 = json_decode($this->sku_qty1);
        $sku_qty2 = json_decode($this->sku_qty2);
        $sku_qty3 = json_decode($this->sku_qty3);

        return [$sku_qty1, $sku_qty2, $sku_qty3];
    }

    public function getFinishesAttribute()
    {
        $finishes = [];
        $printingOptions = json_decode($this->printing_option_check);
        $productData = get_object_vars(json_decode($this->product_data));
        foreach ($printingOptions as $printingOption) {
            foreach ($productData as $productDataKey => $pr_data) {
                $pr_data = get_object_vars($pr_data);
                foreach ($pr_data as $pr_data_key => $pr_data_val) {
                    if ($printingOption == $pr_data_key) {
                        $finishes[ucfirst($productDataKey)] = ["id" => $printingOption, "name" => $pr_data_val];;
                    }
                }
            }
        }
        return $finishes;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            $order->order_no = static::getMaxOrderId();
        });
    }

    public static function getMaxOrderId()
    {
        $commercial_max_orderid  = static::max('order_no');
        if ($commercial_max_orderid == null) {
            $commercial_max_orderid = static::max('id');
        }
        $query_max_orderid = UsCustomerOrderLatestDetails::max('order_no');
        if ($query_max_orderid == null) {
            $query_max_orderid = UsCustomerOrderLatestDetails::max('id');
        }
        if ((int)$commercial_max_orderid > (int)$query_max_orderid) {
            $lastOrderId = (int)$commercial_max_orderid;
        } else {
            $lastOrderId = (int)$query_max_orderid;
        }
        return $lastOrderId + 1;
    }


}
