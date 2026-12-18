<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class ActivityLog extends Model implements Auditable
{
    protected $fillable = [
        'ip_address',
        'user_id',
        'username',
        'longitude',
        'latitude',
        'status',
        'comment',
    ];
    use \OwenIt\Auditing\Auditable;

}
