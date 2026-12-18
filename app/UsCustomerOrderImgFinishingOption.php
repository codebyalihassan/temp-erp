<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class UsCustomerOrderImgFinishingOption extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = [
        'us_customer_order_img_id',
        'finishing_option_id',
        'select_type',
    ];
    public function finish()
    {
        return $this->belongsTo(FinishingOption::class, 'finishing_option_id');
    }
}
