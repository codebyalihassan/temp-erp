<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class InvoiceWeeklyPoCopy extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'invoice_weekly_pos_copy';

    protected $appends = ['ref_no'];

    public function getRefNoAttribute()
    {
        return "P".$this->ref_id;
    }

    protected $guarded = [];

    public function details()
    {
        return $this->hasMany(InvoiceWeeklyPoDetailCopy::class, 'invoice_weekly_po_id');
    }

    public function getTotalAttribute()
    {
        return $this->details()->sum('line_total');
    }

    public function getTypeAttribute()
    {
        // Assuming type is stored in details, get the first type or most common
        $type = $this->details()->first();
        $type = @$type->type;
        return $type ? ($type == 1 ? 'Type 1' : 'Type 2') : 'N/A';
    }
}
