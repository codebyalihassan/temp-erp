<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class ExpenseHead extends Model implements Auditable

{
    use \OwenIt\Auditing\Auditable;

    public function expense_detail(){
        return $this->hasMany(GeneralExpenseDetail::class,'expense_id','account');
    }

}
