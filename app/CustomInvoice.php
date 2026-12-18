<?php

namespace App;

use App\Models\CustomCompanyDetail;
use App\Models\CustomerShipTo;
use Illuminate\Database\Eloquent\Model;
use App\Models\Customer;
use App\CustomInvoiceDetail;
use OwenIt\Auditing\Contracts\Auditable;

class CustomInvoice extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    public function customer()
    {
        return $this->hasOne(CustomerShipTo::class, 'id', 'to');
    }
    public function company_detail(){
        return $this->hasOne(CustomCompanyDetail::class, 'id', 'from');
    }
    public function details()
    {
        return $this->hasMany(CustomInvoiceDetail::class, 'p_id', 'id');
    }


}
