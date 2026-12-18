<?php
namespace App\Observers;

use App\Models\Audit;
use App\Models\Product;

class AuditObserver
{
    public function created(Audit $audit)
    {
//        if ($audit->auditable_type === Product::class) {
            // Call the function on the Product model.
            \Log::info(' Audits Audits Audits Audits Audits Audits Audits ');
//        }
    }
}
