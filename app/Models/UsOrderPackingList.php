<?php

namespace App\Models;

use App\PackingListsCarton;
use App\UsOrderPackingListOrder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use OwenIt\Auditing\Contracts\Auditable;

class UsOrderPackingList extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use HasFactory, SoftDeletes;

    protected $appends = [
        "packing_ref",
        // "order_ref",
        // "invoice_ref",
        // "is_single_carton_delivered",
        // "order_no_ref",
        // "all_invoice_ref",
        // "all_query_ref",
        // "project_no"
    ];
    protected $fillable = ['process_check'];

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class, 'id', 'customer_id')->withoutGlobalScope('is_dispute');
    }

    public function customer_ship_to(): HasOne
    {
        return $this->hasOne(CustomerShipTo::class, 'id', 'ship_to');
    }

    public function packingDetail(): HasMany
    {
        return $this->hasMany(UsOrderPackingListDetail::class, 'us_packing_list_id', 'id');
    }

    public function usCustomerOrders()
    {
        return $this->belongsToMany(
            UsCustomerOrder::class,
            'us_customer_order_packing_lists',
            'packing_list_id',
            'us_customer_order_id'
        )->withTimestamps();
    }

    /**
     * Trackings linked to this packing list.
     * Uses pivot when available; falls back to legacy packing_id column.
     */
    public function us_shipment()
    {
        if (UsShipmentTracking::pivotReady()) {
            return $this->belongsToMany(
                UsShipmentTracking::class,
                'us_shipment_tracking_packing_lists',
                'packing_list_id',
                'us_shipment_tracking_id'
            )->withTimestamps();
        }

        return $this->hasMany(UsShipmentTracking::class, 'packing_id', 'id');
    }

    /** Alias of us_shipment (pivot). */
    public function shipmentTrackings(): BelongsToMany
    {
        return $this->belongsToMany(
            UsShipmentTracking::class,
            'us_shipment_tracking_packing_lists',
            'packing_list_id',
            'us_shipment_tracking_id'
        )->withTimestamps();
    }

    /** Legacy FK-only relation (packing_id column). */
    public function us_shipment_legacy(): HasMany
    {
        return $this->hasMany(UsShipmentTracking::class, 'packing_id', 'id');
    }

    public function firstShipment(): HasOne
    {
        return $this->hasOne(UsShipmentTracking::class, 'packing_id', 'id');
    }

    /** First linked tracking (pivot or legacy). */
    public function resolveFirstShipment(): ?UsShipmentTracking
    {
        if ($this->relationLoaded('us_shipment') && $this->us_shipment->isNotEmpty()) {
            return $this->us_shipment->first();
        }

        return UsShipmentTracking::forPackingList((int) $this->id)->first();
    }

    public function cartons(): HasMany
    {
        return $this->hasMany(PackingListsCarton::class, 'packing_list_id', 'id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(UsOrderPackingList::class, 'parent_id');
    }

    public function parent()
    {
        return $this->belongsTo(UsOrderPackingList::class, 'parent_id');
    }

    public function getPackingRefAttribute(): string
    {
        return "PL-" . sprintf('%04d', $this->ref_no) . date('-Y-m', strtotime($this->date));
    }

    public function getOrderRefAttribute(): array
    {
        $order_ids = json_decode($this->order_id);

        $orders = DB::table('us_customer_order')
            ->whereIn('id', $order_ids)
            ->select('ref_order_id', 'job_date')
            ->get();

        return $orders->map(function ($order) {
            return sprintf('%04d%s', $order->ref_order_id, date('-Y-m', strtotime($order->job_date)));
        })->toArray();

    }

    public function getOrderNoRefAttribute()
    {
        $order_ids = json_decode($this->order_id);
        $check = $this->all_orders;
        $order_ref_no = [];
        if (isset($order_ids)) {
            foreach ($check as $us_order) {
                $order_ref_no[] = @$us_order->order_ref;
            }
        }
        return implode(", ", $order_ref_no);
    }


    public function getInvoiceRefAttribute()
    {
        $order_ids = json_decode($this->order_id);;

        if (!$order_ids) {
            return null;
        }

        $invoiceID = DB::table('us_customer_order')
            ->whereIn('us_customer_order.id', $order_ids)
            ->join('invoice_details', 'us_customer_order.invoice_detail_id', '=', 'invoice_details.id')
            ->value('invoice_details.invoice_id');

        return $invoiceID ?? null;
    }


    public function getIsSingleCartonDeliveredAttribute()
    {
        $statuses = $this->us_shipment->where("status", "!=", 0)->pluck("status")->toArray();
        $uniqueStatuses = array_unique($statuses);
        $delivered = false;
        if (count($uniqueStatuses) > 1) {
            $delivered = true;
        } else {
            if (count($uniqueStatuses) == 1 && $uniqueStatuses[0] != -1 && $uniqueStatuses[0] != 0) {
                $delivered = true;
            }
        }
        return $delivered;
    }

    public function getAllInvoiceRefAttribute()
    {
        $orders = $this->all_orders;
        $invRefs = [];
        foreach ($orders as $order) {
            $ref = @$order->inv_detail->invoice_main->inv_ref;
            if ($ref) {
                $invRefs[] = $ref;
            }
        }
        sort($invRefs);
        return implode(", ", array_unique($invRefs));
    }

    public function getAllQueryRefAttribute()
    {
        $orders = $this->all_orders;
        $queryRefs = [];
        foreach ($orders as $order) {
            $ref = @$order->inv_detail->invoice_main->querymain->order_ref;
            if ($ref) {
                $queryRefs[] = $ref;
            }
        }
        sort($queryRefs);
        return implode(", ", array_unique($queryRefs));
    }

    public function getAllOrdersAttribute()
    {
        $order_ids = json_decode($this->order_id);

        return UsCustomerOrder::with("inv_detail.invoice_main.querymain.project")->whereIn('id', $order_ids)->get();
    }

    public function getProjectNoAttribute()
    {
        $orders = $this->all_orders;
        $projectNos = [];
        foreach ($orders as $order) {
            $project_no = @$order->inv_detail->invoice_main->querymain->project->project_no;
            if ($project_no) {
                $projectNos[] = $project_no;
            }
        }
        return implode(", ", $projectNos);
    }

// App\Models\Order.php

    protected static function booted()
    {
        // `saving` runs before insert, so a new packing list has no id yet.
        // Writing the order link there stored packing_list_id = NULL, and
        // Production never attached the list. `saved` has the id.
        static::saved(function ($packingList) {
            if (empty($packingList->id)) {
                return;
            }
            $order_no = json_decode($packingList->order_id, true);
            if (!is_array($order_no)) {
                return;
            }
            $order_no = array_values(array_unique(array_filter(array_map('intval', $order_no))));
            if ($order_no === []) {
                return;
            }

            foreach ($order_no as $order) {
                $packinglistorder = UsOrderPackingListOrder::where('order_id', $order)
                    ->where('packing_list_id', $packingList->id)
                    ->first();
                if (!$packinglistorder) {
                    $packinglistorder = new UsOrderPackingListOrder();
                    $packinglistorder->packing_list_id = $packingList->id;
                    $packinglistorder->order_id = $order;
                    $packinglistorder->save();
                }
            }

            // Rows left behind by the old saving-hook (packing_list_id NULL).
            UsOrderPackingListOrder::whereIn('order_id', $order_no)
                ->whereNull('packing_list_id')
                ->delete();

            if (Schema::hasTable('us_customer_order_packing_lists')) {
                $packingList->usCustomerOrders()->sync($order_no);
            }

            // Carton lines are stored after the first save. Updating ship status
            // before they exist marks the order partial and drops it from Production.
            if (!$packingList->packingDetail()->exists()) {
                return;
            }

            $uscustomerorders = UsCustomerOrder::wherein('id', $order_no)->get();

            foreach ($uscustomerorders as $uscustomerorder) {
                $shipcomplete = 2;
                foreach ($uscustomerorder->sku_name_all as $sku) {
                    if ($sku->ship_details->count() == 0) {
                        $shipcomplete = 0;
                    }
                    $thisqty=0;
                    foreach ($sku->ship_details as $ship_detail) {
                        $thisqty += $ship_detail->qty*$ship_detail->no_of_ctn;
                    }
                    if ($sku->qty*0.9 > $thisqty) {
                        $shipcomplete = 1;
                    }
                }
                DB::table('us_customer_order')
                    ->where('id', $uscustomerorder->id)
                    ->update(['ship_status' => $shipcomplete]);

            }
        });
    }
}
