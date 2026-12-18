<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class BasePrice extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $table='base_prices';
    protected $fillables = [ 'id'];
}
