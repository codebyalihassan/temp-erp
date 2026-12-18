<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PartnerApiKey extends Model
{
    use SoftDeletes;

    protected $table = 'partner_api_keys';

    protected $fillable = [
        'domain',
        'app_name',
        'app_key',
        'api_key',
    ];
}
