<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class ColorwingPouchLabourTime extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
}
