<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class PaymentTransaction extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    use HasFactory;
    protected $appends = ['ref_xid'];
    public function getRefXidAttribute()
    {
        return "XID-".sprintf('%04d',$this->xid);
    }
    public function account(){
        return $this->hasOne(Account::class,'id','account_id');
    }
    public function general_expense(){
        return $this->hasOne(GeneralExpense::class,'id','reference_id')->with('expense_detail');
    }
    public function customer(){
        return $this->hasOne(Customer::class,'id','reference_id');
    }
    public function invoice(){
        return $this->hasOne(UsCustomerInvoice::class,'id','invoice_no');
    }
}
