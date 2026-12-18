<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class ZohoScope extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
}
