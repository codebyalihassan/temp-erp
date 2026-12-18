<?php

namespace App;

use App\Models\UsCustomerOrderLatestDetails;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class QueryDetailFinishing extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['query_detail_id', 'finishing_id', 'value'];

    public function finish_name()
    {
        if(strpos(request()->url(),"calculate_price")){
            return $this->belongsTo(FinishingOption::class,"finishing_id")->with('finishing_source_prices');
        }else{
            return $this->belongsTo(FinishingOption::class,"finishing_id");

        }


    }
}
