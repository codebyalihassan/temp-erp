<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Customer;
use App\Models\UsCustomerOrder;
use OwenIt\Auditing\Contracts\Auditable;

class DqrDynamicQrCode extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
