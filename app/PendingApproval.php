<?php

namespace App;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Services\ApprovalAppNotificationService;
use App\Services\Zoho\ZohoTaskService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use OwenIt\Auditing\Contracts\Auditable;


class PendingApproval extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    // protected $appends = ['url'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function actionBy()
    {
        return $this->belongsTo(User::class, "action_by");
    }

    public function queryModule()
    {
        return $this->belongsTo(UsCustomerOrderLastest::class, "module_id");
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, "module_id")->withTrashed();
    }

    public function orderModule()
    {
        return $this->belongsTo(UsCustomerOrder::class, "module_id");
    }

    public function pdf()
    {
        return $this->belongsTo(Pdf::class, "module_id");
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, "customer_id");
    }

    public function getModuleRelationAttribute()
    {
        switch ($this->module) {
            case "invoice":
                return $this->invoice;
            case "query":
                return $this->queryModule;
            case "pdf":
                return $this->pdf;
            default:
                return null;
        }
    }

    public function getUrlAttribute()
    {
        if ($this->module == "invoice") {
            return url("admin/query-account") . "/" . $this->module_id;
        } elseif ($this->module == "query") {
            return url("admin/us-customer-order-latests") . "/" . $this->module_id;
        } elseif ($this->module == "pdf") {
            return url("admin/pdfs") . "/" . $this->module_id;
        } else {
            return null;
        }
    }

    public function getStatusColorAttribute()
    {
        return statusColorForPendingApproval($this);
    }

    //boot
    protected static function boot()
    {
        $service = new ZohoTaskService();

        parent::boot();
        // static::created(function ($model) {
        //     zohoCliqSendPendingApprovalButtonMessage($model);
        // });
        static::saved(function ($model) use ($service) {
            if($model->module == "order" && $model->status_name == 'Address Change'){
                //check if status changed
                $changes = $model->getDirty();

                if (array_key_exists("status", $changes)) {
                    $service->createOrUpdate($model->id);
                }
            }
            $user = Auth::user();
            $changes = $model->getDirty();
            if(!($model->action_by == @$user->id && $model->status == 1) && (array_key_exists("status", $changes) || array_key_exists("current_step", $changes))){
                try {
                    handleCliqMessageForPendingApproval($model);
                } catch (\Throwable $e) {
                    \Log::warning('Pending approval Cliq message failed: ' . $e->getMessage());
                }
            }
            // Next approval layer (status stays 0, current_step advances)
            if (
                !$model->wasRecentlyCreated
                && (int) $model->status === 0
                && array_key_exists('current_step', $changes)
            ) {
                // zohoCliqSendPendingApprovalButtonMessage($model);
            }
            if ($model->module === 'query' && (int) $model->status === 0 && array_key_exists('status', $changes)) {
                try {
                    ApprovalAppNotificationService::notifyQuoteApprovalRequest($model);
                } catch (\Throwable $e) {
                    \Log::warning('Mobile quote approval notification failed: ' . $e->getMessage());
                }
            }
        });
    }
}
