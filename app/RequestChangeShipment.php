<?php

namespace App;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class RequestChangeShipment extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
