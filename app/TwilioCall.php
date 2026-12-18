<?php

namespace App;

use App\Events\AuditCreated;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Support\Facades\Log;
use OwenIt\Auditing\Contracts\Auditable;

class TwilioCall extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $guarded = [];

    protected $dispatchesEvents = [
        'created' => AuditCreated::class,
    ];


}
