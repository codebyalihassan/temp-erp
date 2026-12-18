<?php

namespace App;

use App\Audit;
use App\Models\FileType;
use App\Models\InvoiceDetail;
use App\Models\ArtworkSignatureAgreement;
use App\Models\UsCustomer;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\Models\UsOrderMaterial;
use App\QcReverseLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;
use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pdf extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable, SoftDeletes;
    protected static function booted()
    {
        if(request()->getHost() === 'erp.colorwing.com') {
            static::addGlobalScope('company', function (Builder $query) {
                if (app()->bound('company_id') && !app()->runningInConsole()) {
                    // customer ke through filter karo
                    $query->whereHas('customer', function (Builder $q) {
                        $q->where('company_id', app('company_id'));
                    });
                }
            });
        }
    }
    protected $fillable = [
        'status','qr_sync'
    ];
    protected $appends = ['url', "token_for_file_upload"];

    public function getUrlAttribute()
    {
        return 'https://approve.print247.us/pdf/' . $this->serial;
    }

    public function designer()
    {
        return $this->hasOne(User::class, 'id', 'designer_name')->withOutGlobalScopes();
    }

    public function queryDetail()
    {
        return $this->hasOne(UsCustomerOrderLatestDetails::class);
    }

    public function queryDetails()
    {
        return $this->hasMany(UsCustomerOrderLatestDetails::class);
    }

    public function queries()
    {
        return $this->belongsToMany(UsCustomerOrderLastest::class, 'query_cads', 'cad_id', 'query_id');
    }

    public function customer()
    {
        return $this->hasOne(Customer::class, 'id', 'customer_id')->withOutGlobalScopes();
    }

    public function sale()
    {
        return $this->hasOne(User::class, 'id', 'user_id')->withOutGlobalScopes();
    }

    public function logs()
    {
        return $this->hasMany(LogsPdf::class, 'pdf_id', 'id');
    }

    public function revision()
    {
        return $this->hasMany(LogsPdf::class)->where('status', 'revision');
    }

    public function approve()
    {
        return $this->hasOne(LogsPdf::class)->orderBy('id', 'desc')->where('status', 'approve');
    }

    public function artworkSignatureAgreements()
    {
        return $this->hasMany(ArtworkSignatureAgreement::class, 'pdf_id');
    }

    public function latestArtworkSignatureAgreement()
    {
        return $this->hasOne(ArtworkSignatureAgreement::class, 'pdf_id')->orderByDesc('id');
    }

    public function lastRevisionLog()
    {
        return $this->hasOne(LogsPdf::class)->where('status', 'revision')->orderBy('id', 'desc');
    }

    public function qcReverseLogs()
    {
        return $this->hasMany(QcReverseLog::class, 'pdf_id', 'id')->orderBy('created_at', 'desc');
    }

    public function usCustomerOrder()
    {
        return $this->hasOne(UsCustomerOrder::class, 'pdf_id', 'id');
    }

    public function invoice_detail()
    {
        return $this->hasOne(InvoiceDetail::class);
    }
    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function finishes()
    {
        return $this->belongsToMany(FinishingOption::class, 'pdf_finishing_options');
    }

    public function pdf_finishes()
    {
        return $this->hasMany(PdfFinishingOption::class);
    }

    public function file_type()
    {
        return $this->belongsTo(FileType::class, "product_type");
    }

    public function designer_time()
    {
        return $this->hasMany(LogsPdf::class)->whereIn('status', ['created', 'revision', 'file_upload']);
    }

    public function usCustomerOrderImg()
    {
        return $this->belongsTo(UsCustomerOrderImg::class, 'product');
    }

    public function material()
    {
        return $this->belongsTo(UsOrderMaterial::class, 'material_id');
    }

    public function lastVersion()
    {
        return $this->hasOne(PendingDesign::class, 'pdf_id')->orderBy("id", "DESC");
    }

    public function designerPdfLogs()
    {
        return $this->hasMany(DesignerPdfLog::class)->orderBy("id", "DESC");
    }

    public function designerPdfLogsAsc()
    {
        return $this->hasMany(DesignerPdfLog::class);
    }

    public function designerPdfLogLast()
    {
        return $this->hasOne(DesignerPdfLog::class)->orderBy("id", "DESC");
    }

    public function manualDesigns()
    {
        return $this->hasMany(self::class, "cad_id")
            ->where("design_type", "Design_Manual")
            ->whereNotNull("product_type")
            ->whereNotNull("product")
//            ->where(function ($q){
//                $q->where("approve_duplicate", 2)->orWhere("approve_duplicate",null);
//            })
            ;
    }

    public function getFilmRollAttribute()
    {
        return $this->style == "Film Roll";
    }

    public function getCalculateDesignerTimeAttribute()
    {
        $obj = new \App\Traits\PdfClass();
        $finishes = $obj->designer_time_calculate($this);
        return $finishes;
    }

    public function getCalculateApproveTimeAttribute()
    {
        $obj = new \App\Traits\PdfClass();
        $finishes = $obj->approve_time_calculate($this);
        return $finishes;
    }

    public function getProgressAttribute()
    {
        $time = floatval(str_replace(":", ".", $this->calculate_designer_time));
        $progress = (int)round(11.11 * $time);
        if ($progress >= 100) {
            $progress = 100;
        }
        return $progress;
    }

    public function getLastRevisionAttribute()
    {
        return @$this->revision()->orderBy('id', 'desc')->first()->description;
    }

    public function getTokenForFileUploadAttribute()
    {

        $id = $this->id;
        $user = Auth::user();
        if ($user) {

            $user_id = $user->id;
            $randomPrefix = rand(1000, 9999);
            $modifiedID = $randomPrefix . $id . $randomPrefix;
            $encryptedID = (int)$modifiedID * 66;

            $encryptedID .= '7689';
            $encryptedID .= '-' . $user_id;
            return $encryptedID;
        } else {
            return "";
        }


    }

    public function manual_design()
    {
        return $this->hasMany(Pdf::class, 'cad_id', 'id')->whereNotNull("file");
    }
    public function spell_check_logs()
    {
        return $this->hasMany(ArtworkRequestLog::class, 'artwork_id');
    }
    public function flimRollDirection()
    {
        return $this->belongsTo(QueryDirection::class, 'roll_direction','name2');
    }

    protected static function boot()
    {

        parent::boot();
        static::created(function ($modal) {
            if (!$modal->serial) {
                $modal->serial = generateUniqueSerialForPdf();
                $modal->save();
            }
            // $designer_id = (int)$modal->designer_name;
            // if ($designer_id && $modal->design_type == 'Design') {
            //     $serial = $modal->serial;
            //     $sale_representative = $modal->sale->name;
            //     $image = asset('notification/artwork.png');
            //     $title = 'Artwork created';
            //     $body = "You have a new Artwork $serial from $sale_representative";
            //     $unread_users = json_encode([$designer_id]);
            //     Notification::create(compact("title", "body", "image", "unread_users"));
            // }
        });
        static::updating(function ($modal) {
            $designer_id = (int)$modal->designer_name;
            $dirtyAttributes = $modal->getDirty();
            $user_id = $modal->user_id;
            $serial = $modal->serial;
            $orderRef = @$modal->usCustomerOrder->order_ref;

            $image = asset('notification/artwork.png');
            if ($designer_id && array_key_exists("status", $dirtyAttributes)) {
                $previousStatus = $modal->getOriginal('status');
                $newStatus = $dirtyAttributes["status"];
                $qcDesigners = User::whereHas("roles", function ($q) {
                    $q->where("name", "production");
                })->pluck("id")->toArray();
                $users = array_merge([$designer_id, $user_id], $qcDesigners);
                if ($previousStatus != 1 && $newStatus == 1) {
                    $title = 'Artwork Approved';
                    $body = "Your Artwork $serial ($orderRef) has been approved.";
                    $unread_users = json_encode($users);
                    Notification::create(compact("title", "body", "image", "unread_users"));
                }
            }
            if ($designer_id && array_key_exists("ap_status", $dirtyAttributes)) {
                $previousStatus = $modal->getOriginal('ap_status');
                $newStatus = $dirtyAttributes["ap_status"];
                if ($previousStatus != 2 && $newStatus == 2) {
                    $title = "QC Approved ($orderRef)";
                    $body = "Your Order has been approved by QC";
                    $users = User::whereHas("role", function ($q) {
                        $q->where("name", "accountant");
                    })->pluck("id")->toArray();
                    $unread_users = json_encode(array_merge([$designer_id, $user_id], $users));
                    Notification::create(compact("title", "body", "image", "unread_users"));
                }
            }
        });
        static::saved(function ($model) {

            $oldStatus = $model->getOriginal('send_to_dieline');
            $newStatus = $model->send_to_dieline;
            $user = User::find($model->user_id);
            $saleemail = $user ? $user->email : null;
            $user = User::where('id', $model->designer_name)->first();
            $designemail = $user ? $user->email : null;
            if ($model->dieline_type == 1 && $model->design_type != 'Design_Manual') {
                if ($oldStatus == 2 && $newStatus == 3) {
                    $message = "The CAD for the " . $model->name . "of " . $model->customer->company_name . " has been completed";
                    zohoCliqSendTextMessage($saleemail, $message);
                }
                if ($newStatus == 2 && $oldStatus != 2) {
                    $message = "The CAD for the " . $model->name . " of " . $model->customer->company_name . " has been assigned to you.";
                    zohoCliqSendTextMessage($designemail, $message);
                }
                if ($newStatus == 1 ) {
                    $message = "The CAD for the " . $model->name . " of " . $model->customer->company_name . " has been Placed.";
                    foreach(dielineSuperVisorEmails() as $email){
                        zohoCliqSendTextMessage($email, $message);
                    }
                }
            }
        });
    }


    // In your PDF model
    public function scopeWithExactFinishingAndValues($query, array $finishingWithValues)
    {
        $finishingIds = array_keys($finishingWithValues);
        // $samplePdf = Pdf::where("serial","BJJAE68BA1562719C19J5537G085620250905")->first();
        // $___finis = $samplePdf->pdf_finishes->pluck('value','finishing_option_id')->toArray();

        $count = count($finishingWithValues);

        // Convert values to SQL CASE statements for optimal performance
        $valueConditions = collect($finishingWithValues)
            ->map(function ($value, $id) {
                // Handle null values properly
                if ($value === null) {
                    return "(finishing_option_id = $id AND value IS NULL)";
                }
                // Properly escape non-null values
                $escapedValue = DB::connection()->getPdo()->quote($value);
                return "(finishing_option_id = $id AND value = $escapedValue)";
            })
            ->implode(' OR ');
            // $designFinishes = Pdf::with("pdf_finishes")->where("serial","FEEB689FB1BE6D5B36Y1186G872420250816")->first();

        return $query->whereExists(function ($exists) use ($count, $finishingIds, $valueConditions) {
            $exists->select(DB::raw(1))
                ->from('pdf_finishing_options')
                ->whereColumn('pdf_finishing_options.pdf_id', 'pdfs.id')
                ->whereRaw("($valueConditions)")
                ->groupBy('pdf_id')
                ->havingRaw("COUNT(*) = $count");
        })
            ->whereDoesntHave('finishes', function ($query) use ($finishingIds) {
                $query->whereNotIn('finishing_option_id', $finishingIds);
            });
    }

    public function scopeManualDesignsMatch($query, $query_detail)
    {
        // Defensive: check for required properties
        if (!$query_detail || !isset($query_detail->us_customer_order_id, $query_detail->dimension, $query_detail->board_id, $query_detail->image)) {
            return $query->where("id", 0);
        }
        $Mylar = $query_detail->type == 2;
        $Label = $query_detail->type == 3;
        //Additional Mylar Checks
        if ($Mylar) {
            if (!isset($query_detail->thickness_micro)) {
                return $query->where("id", 0);
            }
        }

        // Additional Label Checks
        if ($Label) {
            if (!isset($query_detail->label_type)) {
                return $query->where("id", 0);
            }
        }


        $query_main = DB::table("us_customer_order_latests")
            ->select("customer_id")
            ->where("id", $query_detail->us_customer_order_id)
            ->first();
        $customer_id = @$query_main->customer_id ?? null;

        if (!$customer_id) {
            return $query->where("id", 0);
        }

        // Extract finishing values robustly
        $finishing = [];
        if (!empty($query_detail->all_finishing) && is_array($query_detail->all_finishing)) {
            $selectedFinisIds = array_column($query_detail->all_finishing,'finishing_id');
            $finishing = array_filter($query_detail->all_finishing, function ($item) use ($selectedFinisIds) {
                if(@$item->finish_name->p_finish_id == null){
                    return isset($item->finish_name) && @$item->finish_name->pricing === 0;
                }else{
                    if(!in_array($item->finish_name->p_finish_id,$selectedFinisIds)){
                        return false;
                    }
                    return isset($item->finish_name);
                }
            });
            $finishing = array_column($finishing, 'value', 'finishing_id');
        }
        // Build query
        $query = $query->where("design_type", "Design_Manual")
            ->whereNotIn("status", [3, 4])
            ->where("customer_id", $customer_id)
            ->where("dimension", $query_detail->dimension)
            ->where("material_id", $query_detail->board_id)
            ->where("product", $query_detail->image)
            ->whereNotNull("file")
            ->withExactFinishingAndValues($finishing);

        // Additional check for Mylar Bag Thickness
        if ($Mylar) {
            $query = $query->where('thickness_micron', $query_detail->thickness_micro);
        }
        // Additional check for Label
        if ($Label) {
            $query = $query->where('label_type', $query_detail->label_type)
                ->where('direction', $query_detail->direction)
                ->where('core_dia', $query_detail->core_dia)
                ->where('no_of_label_per_roll', $query_detail->no_of_label_per_roll)
                ->where('maximum_roll_dia', $query_detail->maximum_roll_dia);
        }
        return $query;
    }


}
