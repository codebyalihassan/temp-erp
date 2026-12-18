<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


use OwenIt\Auditing\Contracts\Auditable;

class PrintingDie extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    // Explicit table: Laravel/Doctrine can pluralize "Die" as "dice" → printing_dice
    protected $table = 'printing_dies';
}
