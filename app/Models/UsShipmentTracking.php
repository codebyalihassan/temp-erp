<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


class UsShipmentTracking extends Model
{

    protected $appends = ['tracking_ref_no',"json_data"];
    protected $table='us_shipment_tracking';
    protected $fillable = ['procees_check'];

    /** Display-only; not real DB columns on us_shipment_tracking */
    private const NON_PERSISTED = ['customer_name', 'inv_ref'];

    public function getTrackingRefNoAttribute()
    {
        return "ST-".sprintf('%03d',$this->id);
    }

    public function getCustomerNameAttribute($value = null)
    {
        return $value ?: (optional($this->customer)->company_name ?? '');
    }

    public function getInvRefAttribute($value = null)
    {
        return $value ?: (optional($this->invoice)->inv_ref ?? '');
    }

    public function customer(){
        return $this->hasOne(Customer::class,'id','customer_id');
    }
    public function invoice(){
        return $this->hasOne(UsCustomerQuotation::class,'id','inv_no');
    }

    /** Legacy single FK — kept in sync with first pivot packing list */
    public function packing(): BelongsTo
    {
        return $this->belongsTo(UsOrderPackingList::class, 'packing_id', 'id');
    }

    /** Preferred: one tracking ↔ many packing lists */
    public function packingLists(): BelongsToMany
    {
        return $this->belongsToMany(
            UsOrderPackingList::class,
            'us_shipment_tracking_packing_lists',
            'us_shipment_tracking_id',
            'packing_list_id'
        )->withTimestamps();
    }

    public function getJsonDataAttribute(){
        return json_decode($this->json);
    }

    public function save(array $options = [])
    {
        foreach (self::NON_PERSISTED as $key) {
            unset($this->attributes[$key]);
        }

        return parent::save($options);
    }

    /** Trackings linked to a packing list (pivot and/or legacy packing_id). */
    public function scopeForPackingList($query, int $packingListId)
    {
        return $query->where(function ($q) use ($packingListId) {
            $q->where('packing_id', $packingListId);

            if (self::pivotReady()) {
                $q->orWhereIn('id', function ($sub) use ($packingListId) {
                    $sub->select('us_shipment_tracking_id')
                        ->from('us_shipment_tracking_packing_lists')
                        ->where('packing_list_id', $packingListId);
                });
            }
        });
    }

    /** @param  array<int,int>|iterable  $packingListIds */
    public function scopeForPackingLists($query, $packingListIds)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', is_array($packingListIds) ? $packingListIds : iterator_to_array($packingListIds)))));
        if (empty($ids)) {
            return $query->whereRaw('0 = 1');
        }

        return $query->where(function ($q) use ($ids) {
            $q->whereIn('packing_id', $ids);

            if (self::pivotReady()) {
                $q->orWhereIn('id', function ($sub) use ($ids) {
                    $sub->select('us_shipment_tracking_id')
                        ->from('us_shipment_tracking_packing_lists')
                        ->whereIn('packing_list_id', $ids);
                });
            }
        });
    }

    public static function pivotReady(): bool
    {
        static $ready = null;
        if ($ready === null) {
            try {
                $ready = Schema::hasTable('us_shipment_tracking_packing_lists');
            } catch (\Throwable $e) {
                $ready = false;
            }
        }

        return $ready;
    }

    /**
     * Attach packing lists to this tracking (idempotent). Syncs legacy packing_id.
     *
     * @param  array<int,int>  $packingIds
     * @return array{linked:int,skipped:int}
     */
    public function attachPackingLists(array $packingIds): array
    {
        $packingIds = array_values(array_unique(array_filter(array_map('intval', $packingIds))));
        $linked = 0;
        $skipped = 0;

        if (empty($packingIds)) {
            return compact('linked', 'skipped');
        }

        $already = [];
        if (self::pivotReady()) {
            $already = $this->packingLists()->pluck('us_order_packing_lists.id')->map(fn ($id) => (int) $id)->all();
        }
        if ($this->packing_id) {
            $already[] = (int) $this->packing_id;
        }
        $already = array_unique($already);

        $toAttach = [];
        foreach ($packingIds as $packingId) {
            if (in_array($packingId, $already, true)) {
                $skipped++;
            } else {
                $toAttach[] = $packingId;
                $linked++;
            }
        }

        if (!empty($toAttach) && self::pivotReady()) {
            $this->packingLists()->syncWithoutDetaching($toAttach);
        }

        if (!$this->packing_id && !empty($packingIds)) {
            $this->packing_id = $packingIds[0];
            $this->saveQuietly();
        } elseif (!empty($toAttach) && !self::pivotReady()) {
            // Pivot not migrated yet: fall back to first new packing only on this row
            // (caller should still prefer running the migration)
        }

        return compact('linked', 'skipped');
    }

    /** Detach one packing list; delete tracking if nothing left linked. */
    public function detachPackingList(int $packingListId): void
    {
        if (self::pivotReady()) {
            $this->packingLists()->detach($packingListId);
        }

        if ((int) $this->packing_id === $packingListId) {
            $next = self::pivotReady()
                ? $this->packingLists()->orderBy('us_shipment_tracking_packing_lists.id')->value('us_order_packing_lists.id')
                : null;
            $this->packing_id = $next;
            $this->saveQuietly();
        }

        $stillLinked = self::pivotReady()
            ? $this->packingLists()->exists()
            : (bool) $this->packing_id;

        if (!$stillLinked && !$this->packing_id) {
            $this->delete();
        }
    }

    /** All packing list IDs linked to this tracking (pivot + legacy). */
    public function linkedPackingListIds(): array
    {
        $ids = [];
        if (self::pivotReady()) {
            if ($this->relationLoaded('packingLists')) {
                $ids = $this->packingLists->pluck('id')->map(fn ($id) => (int) $id)->all();
            } else {
                $ids = $this->packingLists()->pluck('us_order_packing_lists.id')->map(fn ($id) => (int) $id)->all();
            }
        }
        if ($this->packing_id) {
            $ids[] = (int) $this->packing_id;
        }

        return array_values(array_unique($ids));
    }

    protected static function boot()
    {
        parent::boot();
        static::saved(function ($record) {
            if (empty($record->tracking_number)) {
                return;
            }

            // Legacy sibling sync (pre-pivot duplicates) — no-op once consolidated to 1 row
            $hasSiblings = DB::table('us_shipment_tracking')
                ->where('tracking_number', $record->tracking_number)
                ->where('id', '!=', $record->id)
                ->exists();

            if ($hasSiblings) {
                $siblingUpdate = DB::table('us_shipment_tracking')
                    ->where('tracking_number', $record->tracking_number)
                    ->where('id', '!=', $record->id);

                if ((int) $record->status === -1) {
                    $siblingUpdate->whereNotIn('status', [2, 3]);
                }

                $siblingUpdate->update([
                    'no_of_packages' => $record->no_of_packages,
                    'pending_pieces' => $record->pending_pieces,
                    'status' => $record->status,
                    'ship_date' => $record->ship_date,
                    'delivery_date' => $record->delivery_date,
                    'exp_date' => $record->exp_date,
                    'exp_date_check' => $record->exp_date_check,
                    'ship_via' => $record->ship_via,
                    'json' => $record->json,
                ]);
            }

            if ((int) $record->status !== 3) {
                return;
            }

            $packingListIds = $record->linkedPackingListIds();
            if (empty($packingListIds) && $hasSiblings) {
                $packingListIds = UsShipmentTracking::where('tracking_number', $record->tracking_number)
                    ->pluck('packing_id')
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();
            }

            $packing_lists = UsOrderPackingList::wherein('id', $packingListIds)->get();
            foreach ($packing_lists as $packing_list) {
                $status = 0;
                $all_shipments = UsShipmentTracking::forPackingList((int) $packing_list->id)->get();
                foreach ($all_shipments as $shipment) {
                    if ($shipment->status == 3) {
                        $status = 1;
                    } else {
                        $status = 0;
                        break;
                    }
                }

                if ($packing_list && $status == 1) {
                    $order_ids = json_decode($packing_list->order_id);
                    if (is_array($order_ids)) {
                        foreach ($order_ids as $order_id) {
                            $order = \App\Models\UsCustomerOrder::find($order_id);
                            if ($order) {
                                $order->is_delivered = 1;
                                $order->save();
                            }
                        }
                    }
                }
            }
        });
    }


}
