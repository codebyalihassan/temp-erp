<?php

namespace App;


use App\Models\UsCustomerOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;


class Combination extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use SoftDeletes;
    protected $appends = ['combination_ref', 'view_order_ref'];

    protected $table = 'combinations';


    public function getViewOrderRefAttribute()
    {
        $order = UsCustomerOrder::wherein('id', json_decode($this->order_id))->get()->pluck('order_ref')->toArray();
        $order = implode(", ", $order);
        return $order;
    }


    public function getCombinationRefAttribute()
    {
        return sprintf('%04d', $this->id) . date('-Y-m', strtotime($this->date));
    }

    public function combination_detail()
    {
        return $this->hasMany('App\CombinationDetail', 'combination_id', 'id')->with('combination_detail_item');
    }

    public function orders()
    {
        return $this->hasMany('App\Models\UsCustomerOrder');
    }

    public function firstOrder()
    {
        return $this->hasOne('App\Models\UsCustomerOrder')->orderBy('id', 'asc');
    }

    public function customer()
    {
        return $this->hasOne('App\Models\Customer', 'id', 'customer_id');
    }


}
