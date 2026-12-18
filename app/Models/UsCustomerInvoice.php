<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class UsCustomerInvoice extends Model implements Auditable
{
    protected $table = 'us_customer_invoice';
    use HasFactory;
    use \OwenIt\Auditing\Auditable;


    protected $appends = ['inv_ref'];

    public function getinvRefAttribute()
    {
        return sprintf('%04d',$this->id).date('-Y-m',strtotime($this->date));
    }
    public function invoice_detail(){
        return $this->hasMany(UsCustomerInvoiceDetail::class,'invoice_id','id');
    }
    public function customer(){
        return $this->hasOne(Customer::class,'id','customer_id');
    }
    public function customer_ship_to(){
        return $this->hasOne(CustomerShipTo::class,'id','ship_to');
    }
}
