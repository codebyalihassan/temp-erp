<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsQueryToQuotation extends Model
{
    protected $table = 'us_query_to_quotation';
    protected $appends = ['quot_ref'];

    public function getQuotRefAttribute()
    {
        return sprintf('%04d',$this->id).date('-Y-m',strtotime($this->job_date));
    }
    public function quotation_detail(){
        return $this->hasMany(UsQueryToQuotationDetails::class,'us_query_to_quotation_id','id');
    }
    public function customer(){
        return $this->hasOne(Customer::class,'id','customer_id');
    }
    public function representative(){
        return $this->hasOne(Representative::class,'id','sale_representative_id');
    }
    public function us_query_id(){
        return $this->hasOne(UsCustomerOrderLastest::class,'id','ref_order_id');
    }
    use HasFactory;
}
