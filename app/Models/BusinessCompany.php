<?php

namespace App\Models;

use App\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;

class BusinessCompany extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable, SoftDeletes;
}
