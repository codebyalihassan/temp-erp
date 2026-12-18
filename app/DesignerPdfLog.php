<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class DesignerPdfLog extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function pdf()
    {
        return $this->belongsTo('App\Pdf', 'pdf_id');
    }
}
