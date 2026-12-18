<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UsQueryToQuotationDetails extends Model
{
    protected $table = 'us_query_to_quotation_details';

    use HasFactory;
    public function material(){
        return $this->hasOne(UsOrderMaterial::class,'id','board_id');
    }
    public function usOrderdelImg(){
        return $this->hasOne(UsCustomerOrderImg::class,'id','image');
    }
}
