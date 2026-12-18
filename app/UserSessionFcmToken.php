<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use OwenIt\Auditing\Contracts\Auditable;


class UserSessionFcmToken extends Model
{
    protected $guarded = [];
}
