<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class InvoicePayment extends Model implements  Auditable
{
    use \OwenIt\Auditing\Auditable;


}
