<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class PendingVerificationNfc extends Model implements Auditable
{

    use \OwenIt\Auditing\Auditable;

    public function usCustomerOrder()
    {
        return $this->belongsTo('App\Models\UsCustomerOrder','order_id');
    }

    public function user()
    {
        return $this->belongsTo('App\Models\User','verify_by');
    }

}
