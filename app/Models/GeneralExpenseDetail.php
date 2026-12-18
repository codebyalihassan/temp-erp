<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class GeneralExpenseDetail extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function expense_head()
    {
        return $this->hasOne(ExpenseHead::class,'account','expense_id');
    }
}
