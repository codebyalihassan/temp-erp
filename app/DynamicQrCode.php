<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Customer;
use App\Models\UsCustomerOrder;
use OwenIt\Auditing\Contracts\Auditable;

class DynamicQrCode extends Model implements Auditable
{
    use SoftDeletes, \OwenIt\Auditing\Auditable;

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function order()
    {
        return $this->belongsTo(UsCustomerOrder::class,'order_id');
    }

    public function sku()
    {
        return $this->belongsTo(OrderSkuName::class,'sku_id');
    }
}
