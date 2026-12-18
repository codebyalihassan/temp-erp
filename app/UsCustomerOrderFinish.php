<?php

namespace App;

use App\Models\UsCustomerOrder;
use Illuminate\Database\Eloquent\Model;


class UsCustomerOrderFinish extends Model
{
    protected $table = 'us_customer_order_finishs';

    protected $fillable = ['order_id', 'finish_id'];

    public function order()
    {
        return $this->belongsTo(UsCustomerOrder::class, 'order_id');
    }

    public function finish()
    {
        return $this->belongsTo(FinishingOption::class, 'finish_id');
    }
}
