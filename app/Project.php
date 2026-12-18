<?php

namespace App;

use App\Models\Customer;

use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Project extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
//    protected $appends = ['queries_summary', 'invoices_summary'];

    public function user()
    {
        return $this->belongsTo(User::class, "user_id");
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, "customer_id", "zoho_ref_id")->where("status_active", 1)->with("customer_ship_to");
    }

    public function zohoCustomers()
    {
        return $this->hasMany(Customer::class, "zoho_ref_id","customer_id")->where("status_active", 1);
    }

    public function queries()
    {
        return $this->hasMany(UsCustomerOrderLastest::class, "project_id");
    }

    public function commercialOrders()
    {
        return $this->hasMany(CommercialOrder::class, "project_id");
    }

    public function getQueriesSummaryAttribute()
    {
        $statusQueries = $this->queries->pluck("status_order")->toArray();
        $statusCommercials = $this->commercialOrders->pluck("status")->toArray();

        $statuses = array_merge($statusQueries, $statusCommercials);

        $approve = count(array_filter($statuses, function ($item) {
            return $item >= 4 && $item !== 6;
        }));
        $pending = count(array_filter($statuses, function ($item) {
            return $item < 4;
        }));
        $cancel = count(array_filter($statuses, function ($item) {
            return $item === 6;
        }));
        $data = [];
        if ($approve) {
            $data[] = "<span style='color:green;'>$approve</span>";
        }
        if ($pending) {
            $data[] = "<span style='color:#1217f3;'>$pending</span>";
        }
        if ($cancel) {
            $data[] = "<span style='color:red;'>$cancel</span>";
        }
        if ($data) {
            $status = implode(" - ", $data);
            return "<br>Queries: $status";
        }
        return "";
    }

    public function getInvoicesSummaryAttribute()
    {
        $queries = $this->queries->merge($this->commercialOrders);
        $invoice_statuses = [];
        foreach ($queries as $query) {
            $invoice_statuses = array_merge($invoice_statuses, $query->main_invoices->pluck("inv_status")->toArray());
        }
        $approve = $pending = $cancel = 0;
        if (count($invoice_statuses)) {

            $approve = count(array_filter($invoice_statuses, function ($item) {
                return $item == 1;
            }));
            $pending = count(array_filter($invoice_statuses, function ($item) {
                return $item == 0;
            }));
            $cancel = count(array_filter($invoice_statuses, function ($item) {
                return $item == 4;
            }));
        }
        $data = [];
        if ($approve) {
            $data[] = "<span style='color:green;'>$approve</span>";
        }
        if ($pending) {
            $data[] = "<span style='color:#1217f3;'>$pending</span>";
        }
        if ($cancel) {
            $data[] = "<span style='color:red;'>$cancel</span>";
        }
        if ($data) {
            $status = implode(" - ", $data);
            return "<br>Invoice: $status";
        }
        return "";
    }
}
