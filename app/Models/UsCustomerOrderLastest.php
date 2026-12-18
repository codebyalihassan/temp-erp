<?php

namespace App\Models;

use App\Audit;
use App\Pdf;
use App\PendingApproval;
use App\Jobs\FetchCustomer360ForQuoteJob;
use App\Services\ApprovalAppNotificationService;
use App\Services\Customer360Service;
use App\Services\Odoo\ResPartnerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;
use App\Models\UsEstimateInvoice;

class UsCustomerOrderLastest extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $table = 'us_customer_order_latests';

    protected $appends = ['order_ref'];

    /** Set in updating when this save moves the quote onto Pending Manager. */
    public bool $queueCustomer360Analysis = false;
    protected static function booted()
    {
        //        if(@auth()->user()->id==54) {
        //            static::addGlobalScope('company', function (Builder $query) {
        //                if (app()->bound('company_id') && !app()->runningInConsole()) {
        //                    // customer ke through filter karo
        //                    $query->whereHas('customer', function (Builder $q) {
        //                        $q->where('company_id', app('company_id'));
        //                    });
        //                }
        //            });
        //        }
    }

    public function getOrderRefAttribute()
    {
        return sprintf('%04d', $this->ref_order_id) . date('-Y-m', strtotime($this->job_date));
    }
    //    public function getJobNameAttribute()
    //    {
    //        return implode($this->order_Detail->pluck("job_name")->toArray());
    //    }

    public function revision_comments()
    {
        return $this->hasMany('App\PendingApproval', 'module_id')
            ->where("module", "query")
            ->orderBy("id", "desc")
            ->select(
                "id",
                "module_id",
                "user_id",
                "action_by",
                "read_users",
                "comments",
                "approver_comments",
                "approver_user_id",
                "status_name",
                "status",
                "is_reprint_approval",
                "reprint_fault_group",
                "reprint_faults",
                "created_at",
                "updated_at"
            )
            ->with(['user:id,name', 'actionBy:id,name']);
    }

    public function customer()
    {
        return $this->belongsTo('App\Models\Customer')->withoutGlobalScope('is_dispute');
    }

    public function order_Detail()
    {
        if (strpos(request()->url(), "calculate_price")) {
            return $this->hasMany(UsCustomerOrderLatestDetails::class, 'us_customer_order_id', 'id')->with('material', 'all_finishing');
        } else {
            return $this->hasMany(UsCustomerOrderLatestDetails::class, 'us_customer_order_id', 'id')->with('material', 'usOrderdelImg', 'sku_all');
        }
    }
    public function quotation_detail()
    {
        return $this->hasMany(UsCustomerOrderLatestDetails::class, 'us_customer_order_id', 'id')->with('material', 'usOrderdelImg', 'sku_all');
    }

    //
    public function sale_represent()
    {
        return $this->hasOne('App\Models\User', 'id', 'sale_representative_id')->withoutGlobalScope(ActiveScope::class);
    }

    public function quote_by_name()
    {
        return $this->hasOne('App\Models\User', 'id', 'quote_by');
    }

    public function usOrderImg()
    {
        return $this->hasOne('App\Models\UsCustomerOrderImg', 'id', 'image');
    }

    public function invoices()
    {
        return $this->hasMany('App\Models\UsEstimateInvoice', 'po_num', 'id')->where("invoice_type", 0);
    }

    public function estimate_invoices()
    {
        return $this->hasMany('App\Models\UsEstimateInvoice', 'po_num', 'id')->orderBy("id");
    }

    public function main_invoices()
    {
        return $this->hasMany('App\Models\Invoice', 'po_num', 'id')->where("invoice_type", 0);
    }


    public function activeInvoices()
    {
        return $this->hasMany('App\Models\Invoice', 'po_num')->where("invoice_type", 0)
            ->where("status", "!=", 1);
    }

    public function activeInvoice()
    {
        return $this->hasOne('App\Models\Invoice', 'po_num')->where("invoice_type", 0)
            ->where("status", "!=", 1);
    }


    public function activeEstimates()
    {
        return $this->hasMany('App\Models\UsEstimateInvoice', 'po_num')->where("invoice_type", 0)
            ->where("status", "!=", 1);
    }

    public function blocksCreateEstimateInvoice(): bool
    {
        if (isset($this->pending_estimates_count) && isset($this->approved_invoices_count)) {
            return (int) $this->pending_estimates_count > 0 || (int) $this->approved_invoices_count > 0;
        }

        return $this->estimate_invoices()->where('status', 0)->exists()
            || $this->main_invoices()->where('status', 2)->exists();
    }


    public function shipment_address()
    {
        return $this->hasOne('App\Models\CustomerShipTo', 'id', 'shipment_id');
    }

    public function getIsCalculateAttribute()
    {
        $detailTypes = $this->order_Detail->pluck("type")->toArray();
        $definedTypes = [1, 2, 3, 4];
        return !empty(array_intersect($detailTypes, $definedTypes)) ? 0 : 1;
    }

    public function plans()
    {
        return $this->hasMany('App\ProjectCalculation', 'query_id');
    }

    public function xmlLayouts()
    {
        return $this->hasMany('App\XmlLayout', 'query_id');
    }

    public function project()
    {
        return $this->belongsTo('App\Project', 'project_id');
    }

    public function pendingRequest()
    {
        return $this->hasOne(PendingApproval::class, 'module_id')->where("module", "query")->where("status", 0);
    }

    public function refInvoice()
    {
        return $this->belongsTo(Invoice::class, 'ref_invoice');
    }

    public function quoteRef()
    {
        return $this->belongsTo(self::class, 'quote_ref_id')
            ->whereIn('status_order', [4, 5]);
    }

    public function linkedSupervisorQuote()
    {
        return $this->belongsTo(self::class, 'linked_supervisor_quote_id');
    }

    function getDieLineCompleteStatusAttribute()
    {
        $details = $this->order_Detail;
        $text = "";
        $firstDetail = $details->first();
        if ($firstDetail) {
            if ($firstDetail->type < 5 && $firstDetail->pdf_id) {
                $total = $details->count();
                $completeStatus = 0;
                foreach ($details as $detail) {
                    if (@$detail->pdf->send_to_dieline >= 3) {
                        $completeStatus++;
                    }
                }
                $text = "$completeStatus/$total";
            }
        }

        return $text;
    }

    function getIsQueryReversedAttribute()
    {
        $audit = Audit::where("auditable_type", "App\Models\UsCustomerOrderLastest")
            ->where("auditable_id", $this->id)
            ->whereJsonContains("new_values->status_order", 4)
            ->orderBy("id", "desc")->first();
        return (bool)$audit;
    }

    public function getLogsTimeAttribute()
    {
        $audits = Audit::where('auditable_type', 'App\Models\UsCustomerOrderLastest')
            ->where('auditable_id', $this->id)
            ->where('new_values', 'like', '%status_order%')
            ->orderBy("id")
            ->get();

        $statusesData = [
            "Created",
            "Processing",
            "Manager Approval",
            "CEO Approval",
            "Quote Created",
            "Estimate",
            "Cancel"
        ];
        $statusesData[-3] = "Soft Edit";

        $status = [];
        $previousAuditTime = $this->created_at;


        //        dd($users);

        foreach ($audits as $key => $audit) {
            $old_values = json_decode($audit->old_values, true);
            $new_values = json_decode($audit->new_values, true);

            $newValue = "Created";
            $oldValue = "";

            if ($audit->event !== "created") {
                if (
                    isset($old_values["status_order"], $statusesData[$old_values["status_order"]]) &&
                    isset($new_values["status_order"], $statusesData[$new_values["status_order"]])
                ) {
                    $oldValue = $statusesData[$old_values["status_order"]];
                    $newValue = $statusesData[$new_values["status_order"]];
                } else {
                    continue;
                }
            }
            $user = @$audit->user_name;
            if (!$user && Auth::user()->id == 43) {
                $designer_id = @$new_values["designer_id"];
                $user = User::find($designer_id);
            }


            //            ddWithUserId(43,@$audit->user_name->profile_color_and_icon);
            $iconNameAndColorOfString = @$user->profile_color_and_icon;

            $status[] = [
                "actual_dif" => timeDifferenceForLogs($previousAuditTime, $audit->created_at),
                "new_values" => $newValue,
                "old_values" => $oldValue,
                "user" => @$iconNameAndColorOfString["name"] ?? "",
                "color" => @$iconNameAndColorOfString["color"] ?? "",
                "complete_name" => @$iconNameAndColorOfString["complete_name"] ?? "",
                "whatsapp" => @$user->whatsapp ?? ""
            ];

            $previousAuditTime = $audit->created_at; // Update the previous time for the next iteration.
        }

        return $status;
    }


    protected static function boot()
    {
        parent::boot();
        static::updating(function ($modal) {
            $modal->queueCustomer360Analysis = $modal->isDirty('status_order')
                && (int) $modal->status_order === 2
                && (int) $modal->getOriginal('status_order') !== 2;
        });
        // Mobile push: only Pending Supervisor (2) + Pending CEO (3) for now.
        static::updated(function ($modal) {
            $changes = $modal->getDirty();
            if (array_key_exists("status_order", $changes) || $modal->wasChanged('status_order')) {
                $oldStatus = $modal->getOriginal("status_order");
                RefreshQueryListing($modal, $oldStatus);
                if ($modal->zoho_sync == 0) {
                    DB::table("us_customer_order_latests")->where("id", $modal->id)->update(["zoho_sync" => 1]);
                }

                $newStatus = (int) $modal->status_order;
                $previousStatus = (int) $oldStatus;
                try {
                    if ($newStatus === 2 && $previousStatus !== 2) {
                        ApprovalAppNotificationService::notifyQuote($modal, 'pending_supervisor');
                    } elseif ($newStatus === 3 && $previousStatus !== 3) {
                        ApprovalAppNotificationService::notifyQuote($modal, 'pending_ceo');
                    }
                } catch (\Throwable $e) {
                    \Log::warning('Mobile quote notification (status) failed: ' . $e->getMessage());
                }

                if ($modal->queueCustomer360Analysis) {
                    static::queueCustomer360Analysis($modal);
                }
            }
        });
        //on created 
        static::created(function ($modal) {
            if ((int) $modal->status_order === 2) {
                static::queueCustomer360Analysis($modal);
            }
            // if(checkUserRoles("developer")) {
            //     try {
            //         Customer360Service::pingNewQuote($modal);
            //     } catch (\Throwable $e) {
            //         \Log::warning('Customer 360 ping failed: ' . $e->getMessage());
            //     }
            // }
        });
        static::saved(function ($modal) {});
    }

    protected static function queueCustomer360Analysis($modal): void
    {
        static $queued = [];
        $id = (int) $modal->id;
        if (isset($queued[$id])) {
            return;
        }
        $queued[$id] = true;

        try {
            FetchCustomer360ForQuoteJob::dispatch($id)
                ->afterCommit()
                ->afterResponse();
        } catch (\Throwable $e) {
            \Log::warning('Customer 360 pending-manager dispatch failed: ' . $e->getMessage());
        }
    }

    public function querytag()
    {
        return $this->belongsTo('App\QueryTag', 'tag');
    }

    public function leadSource()
    {
        return $this->belongsTo(ZohoLeadSource::class, 'lead_source', 'id');
    }

    public function cads()
    {
        return $this->belongsToMany(Pdf::class, 'query_cads', 'query_id', 'cad_id');
    }

    public function parent()
    {
        return $this->belongsTo(UsCustomerOrderLastest::class, 'p_id');
    }

    public function getDeleteDetails()
    {
        $id = $this->id;
        $detailIds = $this->order_Detail->pluck('id')->toArray();
        $jsonString = '"us_customer_order_id":' . $id;

        $auditDeleteIds = Audit::where('auditable_type', 'App\Models\UsCustomerOrderLatestDetails')
            ->where('new_values', 'like', '%' . $jsonString . '%')
            ->whereNotIn('auditable_id', $detailIds)
            ->pluck('auditable_id')
            ->toArray();

        $detaildelete = [];

        if ($auditDeleteIds) {
            $audits = Audit::where('auditable_type', 'App\Models\UsCustomerOrderLatestDetails')
                ->whereIn('auditable_id', $auditDeleteIds)
                ->get()
                ->groupBy('auditable_id');

            foreach ($audits as $singledeleteid => $auditGroup) {
                $emptyRows = $this->getEmptyColumnsForRow(1);
                $detailArray = json_decode(json_encode($emptyRows), true);

                foreach ($auditGroup as $dt) {
                    $new_values = json_decode($dt->new_values, true);
                    if ($new_values) {
                        foreach ($new_values as $key => $new_value) {
                            $detailArray[$key] = $new_value;
                        }
                    }
                }

                $detaildelete[] = $detailArray;
            }
        }

        return json_encode($detaildelete);
    }

    public static function getEmptyColumnsForRow($id)
    {
        $row = UsCustomerOrderLatestDetails::find($id);

        if ($row) {
            $emptyColumns = collect($row->getAttributes())->map(function ($value) {
                return ($value !== '' && !is_null($value)) ? '' : $value;
            });
            return $emptyColumns; // Return the modified columns

        }

        return null; // Return null if the row doesn't exist


    }

    public function delete_details()
    {
        // Fetch changes and return them as a collection or similar structure
        return $this->getDeleteDetails();
    }

    public function getAllDimensionsAndAreaAttribute()
    {
        $dimensions = [];
        // $status = $this->status_order;
        foreach ($this->order_Detail as $detail) {

        $cadLink = '<a href="'.url('admin/pending-dielines/'.@$detail->pdf->serial).'" target="_blank"><i class="fa-solid fa-external-link"></i></a>';

            $dimension = $detail->dimensions_with_name;
            $flag = "";
            $trimNumber = function ($value, $places) {
                if (!is_numeric($value)) {
                    return $value;
                }
                $factor = 10 ** $places;
                $trimmed = floor(((float) $value) * $factor + 1e-8) / $factor;
                $formatted = number_format($trimmed, $places, '.', '');

                return $places === 0 ? $formatted : rtrim(rtrim($formatted, '0'), '.');
            };
            $dimensions[] = implode(', ', array_map(
                fn($key, $value) => $key . ':' . $trimNumber($value, 2),
                array_keys($dimension),
                $dimension
            )) . " Ar:" . $trimNumber($detail->area, 0) . $flag . " " . $cadLink;
        }
        return $dimensions;
    }

    public function getAllFlagsAttribute()
    {
        $flags = "";
        foreach ($this->order_Detail as $key => $detail) {
            $project = $key + 1;
            if ($detail->country_flag != "") {
                $flags .= "P$project: " . $detail->country_flag . " <br>";
            }
        }
        return $flags;
    }

    public function quoteChangeRequests()
    {
        return $this->hasMany(QuoteChangeRequest::class, 'query_id');
    }
}
