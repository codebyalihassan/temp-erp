<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class InvoiceWeeklyPoDetail extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    use HasFactory;

    protected $guarded = [];

    public function weeklyPo()
    {
        return $this->belongsTo(InvoiceWeeklyPo::class, 'invoice_weekly_po_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function invoiceDetail()
    {
        return $this->belongsTo(\App\Models\InvoiceDetail::class, 'detail_id');
    }
}
