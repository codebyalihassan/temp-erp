<?php

namespace App\Models;

use App\AdminSetting;
use App\Audit;
use App\CommercialOrderCategory;
use App\CommercialOrderDetail;
use App\Constants\FoldingFinishingIds;
use App\FinishingOption;
use App\Pdf;
use App\QueryDetailFinishing;
use App\SkuName;
use App\UpsShipmentService;
use App\UsCustomerOrderLatestDetailFinishing;
use App\XmlLayout;
use App\XmlPlacedObject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;
use Illuminate\Support\Facades\File;

class UsCustomerOrderLatestDetails extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable, SoftDeletes;

    protected $appends = [
        'finishes_data',
        'extra_finishes_data',
        'area_calculate_check',
        'total_sheets_used',
        'no_of_color',
        'xml_front_color',
        "finishes_changed",
        "audits_after_last_quote_created",
        "old_dimensions",
        "suggestions",
        "actual_suggested_price",
        "actual_calculated_price",
        "changed_material",
        "dimensions_as_array",
        "valuable_finishes"
    ];
    protected $guarded = [];

    public function getFinishesDataAttribute()
    {
        return getFinishesFromQueryDetail($this);
    }

    public function getHasLinkedQuoteAttribute()
    {
        return $this->linkedChildDetails()->exists() || !empty($this->linked_query_detail_id);
    }

    public function getExtraFinishesDataAttribute()
    {
        return getExtraFinishesFromQueryDetail($this);
    }

    public function getAreaCalculateCheckAttribute()
    {
        $obj = new \App\Traits\MyClass();
        $result = $obj->area_calculate($this);
        return $result;
    }

    public function job_process()
    {
        return $this->hasMany(UsCusOrderDetailJobProcesses::class, 'us_cus_order_detail_id', 'id')->with('job_processName');
    }

    public function board()
    {
        return $this->belongsTo(LamitechBoard::class);
    }

    public function pattern()
    {
        return $this->belongsTo(LamitechPattern::class);
    }

    public function material()
    {
        return $this->hasOne(UsOrderMaterial::class, 'id', 'board_id');
    }

    public function usOrderdelImg()
    {
        return $this->hasOne(UsCustomerOrderImg::class, 'id', 'image');
    }

    public function usCustomerOrder()
    {
        return $this->hasOne(UsCustomerOrder::class, 'order_no', 'order_no')->where('new_status', '!=', 50)->orderByDesc('id');
    }

    public function sanalite_category()
    {
        return $this->hasOne(CommercialOrderCategory::class, 'id', 'image');
    }

    public function shipmentService()
    {
        return $this->belongsTo(UpsShipmentService::class, 'ups_service');
    }

    public function main()
    {
        return $this->belongsTo(UsCustomerOrderLastest::class, 'us_customer_order_id', 'id');
    }

    public function linkedParentDetail()
    {
        return $this->belongsTo(self::class, 'linked_query_detail_id');
    }

    public function linkedChildDetails()
    {
        return $this->hasMany(self::class, 'linked_query_detail_id');
    }

    public static function linkedChildSelections($parentDetail): array
    {
        if (!$parentDetail || !$parentDetail->id) {
            return [];
        }

        $children = $parentDetail->relationLoaded('linkedChildDetails')
            ? $parentDetail->linkedChildDetails
            : $parentDetail->linkedChildDetails()->get(['id', 'linked_query_detail_count']);

        return $children->map(function ($child) {
            return [
                'id' => (int) $child->id,
                'count' => max(1, (int) ($child->linked_query_detail_count ?: 1)),
            ];
        })->values()->all();
    }

    /**
     * Kit / set prices for a parent detail (1-level children).
     *
     * Parent = project where linked children are selected.
     * Set price is readonly display only (does not overwrite suggested).
     *
     * set_unit  = parent_calculated + Σ(child_calc × count)
     * set_total = set_unit × parent_qty
     *
     * Parent + child both use CALCULATED unit (suggested changes do not affect Set Price).
     *
     * @param  \Illuminate\Support\Collection|array|null  $detailsById  Same-quote details with runtime unit_price
     */
    public function kitSetPrices($detailsById = null): ?array
    {
        if ($this->linked_query_detail_id) {
            return null;
        }

        $children = $this->relationLoaded('linkedChildDetails')
            ? $this->linkedChildDetails
            : $this->linkedChildDetails()->get();

        if ($children->isEmpty()) {
            return null;
        }

        if ($detailsById instanceof \Illuminate\Support\Collection) {
            $detailsById = $detailsById->keyBy(function ($detail) {
                return (int) $detail->id;
            });
        } elseif (is_array($detailsById)) {
            $detailsById = collect($detailsById);
        } else {
            $detailsById = collect();
        }

        $parentPriced = $detailsById->get((int) $this->id, $this);

        $tiers = [];
        for ($tier = 1; $tier <= 3; $tier++) {
            // Parent + child: calculated only (suggested is independent).
            $parentUnit = $parentPriced->kitTierComponentUnit($tier, true);
            $parentQty = $parentPriced->kitTierQty($tier);
            $childUnitSum = 0.0;
            $parts = [];
            $formulaParts = [round($parentUnit, 3) . ' (parent calc)'];

            foreach ($children as $child) {
                $count = max(1, (int) ($child->linked_query_detail_count ?: 1));
                $pricedChild = $detailsById->get((int) $child->id, $child);
                $childUnit = $pricedChild->kitTierComponentUnit($tier, true);
                $childUnitSum += $childUnit * $count;
                $label = trim((string) ($child->job_name ?: ('#' . $child->id)));
                $parts[] = [
                    'id' => (int) $child->id,
                    'count' => $count,
                    'unit' => round($childUnit, 3),
                    'label' => $label,
                ];
                $formulaParts[] = round($childUnit, 3) . ' × ' . $count . ' (' . $label . ' calc)';
            }

            $setUnit = $parentUnit + $childUnitSum;
            $setTotal = $setUnit * $parentQty;

            $tiers[$tier] = [
                'parent_unit' => round($parentUnit, 3),
                'parent_qty' => $parentQty,
                'set_unit' => round($setUnit, 3),
                'set_total' => round($setTotal, 3),
                'formula' => implode(' + ', $formulaParts) . ' = ' . round($setUnit, 3),
                'children' => $parts,
            ];
        }

        return $tiers;
    }

    /**
     * Suggested unit only — never falls back to calculated/actual.
     */
    public function kitTierSuggestedUnitOnly(int $tier): float
    {
        $key = 'unit_cost' . $tier;
        $saved = $this->{$key};

        if ($saved !== null && $saved !== '' && is_numeric($saved)) {
            return (float) $saved;
        }

        return 0.0;
    }

    public function kitTierQty(int $tier): float
    {
        $qtyKey = 'sku_qty' . $tier;
        $qtyDecoded = json_decode($this->{$qtyKey} ?? '[]', true);
        if (!is_array($qtyDecoded)) {
            return 0.0;
        }

        return (float) array_sum($qtyDecoded);
    }

    /**
     * Compare parent tier qty × link count vs child tier qty.
     * Used to alert sales + pricing when kit quantities are out of sync.
     *
     * @param  \Illuminate\Support\Collection|array|null  $detailsById
     * @return array<int, array{tier:int,parent_qty:float,child_qty:float,expected_qty:float,count:int,message:string,child_id:int,parent_id:int}>
     */
    public function getLinkedQtyMismatchAlerts($detailsById = null): array
    {
        if ($detailsById instanceof \Illuminate\Support\Collection) {
            $detailsById = $detailsById->keyBy(function ($detail) {
                return (int) $detail->id;
            });
        } elseif (is_array($detailsById)) {
            $detailsById = collect($detailsById);
        } else {
            $detailsById = collect();
        }

        $alerts = [];

        if ($this->linked_query_detail_id) {
            $parent = $detailsById->get((int) $this->linked_query_detail_id);
            if (!$parent) {
                $parent = $this->relationLoaded('linkedParentDetail')
                    ? $this->linkedParentDetail
                    : $this->linkedParentDetail()->first();
            }
            if (!$parent) {
                return [];
            }

            return $this->buildLinkedQtyMismatchAlerts(
                $detailsById->get((int) $parent->id, $parent),
                $detailsById->get((int) $this->id, $this),
                max(1, (int) ($this->linked_query_detail_count ?: 1))
            );
        }

        $children = $this->relationLoaded('linkedChildDetails')
            ? $this->linkedChildDetails
            : $this->linkedChildDetails()->get();

        foreach ($children as $child) {
            $pricedChild = $detailsById->get((int) $child->id, $child);
            $count = max(1, (int) ($child->linked_query_detail_count ?: 1));
            $alerts = array_merge(
                $alerts,
                $this->buildLinkedQtyMismatchAlerts(
                    $detailsById->get((int) $this->id, $this),
                    $pricedChild,
                    $count
                )
            );
        }

        return $alerts;
    }

    protected function buildLinkedQtyMismatchAlerts($parent, $child, int $count): array
    {
        if (!$parent || !$child) {
            return [];
        }

        $parentLabel = trim((string) ($parent->job_name ?: ('#' . $parent->id)));
        $childLabel = trim((string) ($child->job_name ?: ('#' . $child->id)));
        $alerts = [];

        for ($tier = 1; $tier <= 3; $tier++) {
            $parentQty = $parent->kitTierQty($tier);
            $childQty = $child->kitTierQty($tier);
            if ($parentQty <= 0 && $childQty <= 0) {
                continue;
            }

            $expected = round($parentQty * $count, 3);
            $childQtyRounded = round($childQty, 3);
            if (abs($expected - $childQtyRounded) < 0.001) {
                continue;
            }

            $alerts[] = [
                'tier' => $tier,
                'parent_id' => (int) $parent->id,
                'child_id' => (int) $child->id,
                'parent_qty' => $parentQty,
                'child_qty' => $childQtyRounded,
                'expected_qty' => $expected,
                'count' => $count,
                'message' => sprintf(
                    'Linked qty mismatch (Tier %d): parent "%s" qty %s × link count %d = expected child qty %s, but child "%s" has qty %s.',
                    $tier,
                    $parentLabel,
                    rtrim(rtrim(number_format($parentQty, 3, '.', ''), '0'), '.') ?: '0',
                    $count,
                    rtrim(rtrim(number_format($expected, 3, '.', ''), '0'), '.') ?: '0',
                    $childLabel,
                    rtrim(rtrim(number_format($childQtyRounded, 3, '.', ''), '0'), '.') ?: '0'
                ),
            ];
        }

        return $alerts;
    }

    /**
     * @param  bool  $preferCalculated  true = Calculated Unit Price (parent/child kit math)
     */
    public function kitTierComponentUnit(int $tier, bool $preferCalculated = false): float
    {
        $key = 'unit_cost' . $tier;
        $saved = $this->{$key};
        $suggested = ($saved !== null && $saved !== '' && is_numeric($saved)) ? (float) $saved : null;

        $unitPrice = $this->unit_price ?? null;
        $calculated = (is_array($unitPrice) && isset($unitPrice[$tier - 1]) && is_numeric($unitPrice[$tier - 1]))
            ? (float) $unitPrice[$tier - 1]
            : null;

        $actualKey = 'actual_cost' . $tier;
        $actualRaw = $this->{$actualKey} ?? null;
        $actual = ($actualRaw !== null && $actualRaw !== '' && is_numeric($actualRaw))
            ? (float) $actualRaw
            : null;

        if ($preferCalculated) {
            // Prefer live calculated unit_price, then actual_cost (query calculator), then suggested.
            if ($calculated !== null && $calculated > 0) {
                return $calculated;
            }
            if ($actual !== null && $actual > 0) {
                return $actual;
            }
            if ($calculated !== null) {
                return $calculated;
            }
            if ($actual !== null) {
                return $actual;
            }
            if ($suggested !== null) {
                return $suggested;
            }
            return 0.0;
        }

        if ($suggested !== null) {
            return $suggested;
        }
        if ($calculated !== null) {
            return $calculated;
        }
        if ($actual !== null) {
            return $actual;
        }

        return 0.0;
    }

    public function kitTierUnitPrice(int $tier): float
    {
        return $this->kitTierComponentUnit($tier, false);
    }

    public function kitTierTotalPrice(int $tier, ?float $unit = null): float
    {
        $unit = $unit ?? $this->kitTierUnitPrice($tier);

        return (float) ($unit * $this->kitTierQty($tier));
    }

    public static function normalizeLinkedSelections($raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $childId => $count) {
            $id = (int) $childId;
            $count = (int) $count;
            if ($id > 0) {
                $items[$id] = ['id' => $id, 'count' => max(1, min(999999, $count))];
            }
        }

        return array_values($items);
    }

    public function pdf()
    {
        return $this->belongsTo(Pdf::class);
    }

    public function category()
    {
        return $this->belongsTo(FileType::class, "type");
    }
    public function category_type()
    {
        return $this->belongsTo(FileType::class, "type", "type");
    }

    public function versions()
    {
        return $this->hasMany(QuoteVersion::class, "query_detail_id");
    }

    //

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            $order->order_no = static::getMaxOrderId();
            //            dd($order);
        });

        static::deleted(function ($order) {
            // ddWithUserId(43,$order);
            \Log::info('Order deleted: ' . $order->id);
        });
        static::saved(function ($record) {});
    }



    public static function getMaxOrderId()
    {
        $query_max_orderid = DB::table('us_customer_order_latest_details')->max('order_no');
        //        dd($query_max_orderid);
        if ($query_max_orderid == null) {
            $query_max_orderid = DB::table('us_customer_order_latest_details')->max('id');
        }
        $commercial_max_orderid = CommercialOrderDetail::max('order_no');
        if ($commercial_max_orderid == null) {
            $commercial_max_orderid = CommercialOrderDetail::max('id');
        }
        if ((int)$query_max_orderid > (int)$commercial_max_orderid) {
            $lastOrderId = (int)$query_max_orderid;
        } else {
            $lastOrderId = (int)$commercial_max_orderid;
        }

        return $lastOrderId + 1;
    }

    public function xmlPlacedObjects()
    {
        return $this->hasMany(XmlPlacedObject::class, "order_no", "order_no");
    }


    public function invoice_detail()
    {
        return $this->hasOne(InvoiceDetail::class, "order_no", "order_no");
    }


    public function getTotalSheetsUsedAttribute()
    {
        $tiers = $this->xmlPlacedObjects->groupBy("tier")->toArray();
        $tiers_A = [];
        foreach ($tiers as $key => $tier) {
            $tiers_A[$key] = $tier[0]["total_sheets"];
        }
        ksort($tiers_A);
        return array_values($tiers_A);
    }

    public function sku_all()
    {
        return $this->hasMany(SkuName::class, 'query_detail_id', 'id');
    }

    public function projectAttachments()
    {
        return $this->hasMany(QueryDetailAttachment::class, 'query_detail_id');
    }

    public function all_finishing()
    {
        return $this->hasMany(QueryDetailFinishing::class, 'query_detail_id', 'id')->with('finish_name');
    }

    public function all_finishing_name()
    {
        return $this->belongsToMany(FinishingOption::class, 'query_detail_finishings', 'query_detail_id', 'finishing_id')->with("finishing_source_prices");
    }

    public function finishings_only()
    {
        return $this->belongsToMany(FinishingOption::class, 'query_detail_finishings', 'query_detail_id', 'finishing_id');
    }

    public function getNoOfColorAttribute()
    {

        $colors = 0;

        foreach ($this->all_finishing as $finish) {
            $finishId = $finish->finishing_id;

            if ($finishId == FoldingFinishingIds::WHITE || $finishId == FoldingFinishingIds::DROPOFF_UV) {
                $colors = $colors + 1;
            }
            if ($finishId == FoldingFinishingIds::CMYK4_0 || $finishId == FoldingFinishingIds::CMYK4_4) {
                $colors = $colors + 4;
            }
            if ($finishId == FoldingFinishingIds::PANTONE) {
                $colors = $colors + $this->color;
            }
        }
        return $colors;
    }

    public function getXmlFrontColorAttribute()
    {

        $colors = 0;
        $name = "";

        foreach ($this->all_finishing as $finish) {
            $finishId = $finish->finishing_id;

            if ($finishId == FoldingFinishingIds::WHITE || $finishId == FoldingFinishingIds::DROPOFF_UV) {
                $colors = $colors + 1;
            }
            if ($finishId == FoldingFinishingIds::CMYK4_0 || $finishId == FoldingFinishingIds::CMYK4_4) {
                $name = "CMYK ";
            }
            if ($finishId == FoldingFinishingIds::PANTONE) {
                $colors = $colors + $this->color;
            }
        }

        $y = 1;
        while ($y < $colors) {
            if ($y == 1) {
                $name = $name . "+ S" . $y;
            } else {
                $name = $name . ",S" . $y;
            }
            $y++;
        }

        return $name;
    }

    public function getChangedFinishingsAttribute()
    {
        $queryid = $this->us_customer_order_id;
        $url = "https://erp.print247.us/admin/us-customer-order-latests/" . $queryid;

        $check = \App\Audit::where('auditable_type', 'App\Models\UsCustomerOrderLastest')
            ->where('auditable_id', $queryid)
            ->where(function ($query) {
                $query->where('old_values', '{"status_order":"4"}')
                    ->orWhere('new_values', '{"status_order":"5"}');
            })
            ->where(function ($query) {
                $query->where('new_values', '{"status_order":"1"}')
                    ->orWhere('new_values', '{"status_order":"2"}')
                    ->orWhere('new_values', '{"status_order":"3"}');
            })
            ->first();

        if (!$check) {
            return ['add' => [], 'remove' => []]; // Return early if no record found
        }

        $changing = \App\Audit::where('auditable_type', 'App\Models\UsCustomerOrderLatestDetails')
            ->where('auditable_id', $this->id)
            ->where('id', '>', $check->id)
            ->where('url', $url)
            ->get();

        $changingall = ['add' => [], 'remove' => []];

        foreach ($changing as $change) {
            $oldvalue = json_decode($change->old_values);
            $newvalue = json_decode($change->new_values);

            // Define a function to handle the extraction logic
            $extractChanges = function ($old, $new) use (&$changingall) {
                if ($old || $new) {
                    $oldFinishes = json_decode($old, true);
                    $newFinishes = json_decode($new, true);
                    $changingall = $this->data_extracxt($oldFinishes, $newFinishes, $changingall);
                }
            };

            // Check and extract changes for each property
            $extractChanges($oldvalue->extra_finishes ?? null, $newvalue->extra_finishes ?? null);
            $extractChanges($oldvalue->glass ?? null, $newvalue->glass ?? null);
            $extractChanges($oldvalue->first ?? null, $newvalue->first ?? null);
            $extractChanges($oldvalue->pasting ?? null, $newvalue->pasting ?? null);
        }

        $add = $changingall['add'];
        $remove = $changingall['remove'];
        $itemsToCheck = array_intersect($add, $remove);

        $add = array_diff($add, $itemsToCheck);
        $remove = array_diff($remove, $itemsToCheck);

        $newarr = ['add' => $add, 'remove' => $remove];
        return $newarr;
    }

    function data_extracxt($firstFinishes, $secondFinishes, $changingall)
    {

        // Get common elements
        $common = array_intersect($firstFinishes, $secondFinishes);

        // Items in first but not in second
        $diff1 = array_diff($firstFinishes, $secondFinishes);
        // Items in second but not in first
        $diff2 = array_diff($secondFinishes, $firstFinishes);

        // Merge differences into result arrays, excluding common elements
        $changingall['add'] = array_merge($changingall['add'], $diff2);
        $changingall['remove'] = array_merge($changingall['remove'], $diff1);
        return $changingall;
    }

    public function change_actual_price()
    {
        // Fetch changes and return them as a collection or similar structure
        return $this->getActualPrice();
    }

    function getActualPrice()
    {
        $data[0] = $this->actual_cost1;
        $data[1] = $this->actual_cost2;
        $data[2] = $this->actual_cost3;
        return $data;
    }

    public function getActualCalculatedPriceAttribute()
    {
        return [
            1 => $this->actual_cost1,
            2 => $this->actual_cost2,
            3 => $this->actual_cost3,
        ];
    }

    public function getActualSuggestedPriceAttribute()
    {
        return [
            1 => $this->unit_cost1,
            2 => $this->unit_cost2,
            3 => $this->unit_cost3,
        ];
    }

    public function change_qty()
    {
        // Fetch changes and return them as a collection or similar structure
        return $this->getChangeQty();
    }

    public function change_area()
    {
        // Fetch changes and return them as a collection or similar structure
        return $this->getChangeArea();
    }

    function getChangeArea()
    {
        $adminsetting = AdminSetting::where('name', 'new_price_version')->first();
        if ($adminsetting && $adminsetting->status == 0) {
            $previousRecord = $this->getPreviousRecordAttribute();
            return $previousRecord['area'] ?? 0;
        }
        $area = 0;
        foreach ($this->audits_after_last_quote_created as $audit) {
            if (str_contains($audit->old_values, 'area')) {
                $oldValues = json_decode($audit->old_values, true);
                $area = $oldValues['area'] ?? 0;
            }
            if ($area) {
                break; // Stop the loop once we find the first occurrence of 'area'
            }
        }
        return $area;
    }


    function getChangeQty()
    {
        $qty = [0, 0, 0];

        $adminsetting = AdminSetting::where('name', 'new_price_version')->first();
        if ($adminsetting && $adminsetting->status == 0) {
            $previous = $this->getPreviousRecordAttribute();
            if ($previous) {
                $qty[0] = isset($previous['sku_qty1']) ? array_sum((array) $previous['sku_qty1']) : 0;
                $qty[1] = isset($previous['sku_qty2']) ? array_sum((array) $previous['sku_qty2']) : 0;
                $qty[2] = isset($previous['sku_qty3']) ? array_sum((array) $previous['sku_qty3']) : 0;
            }
            return $qty;
        }

        $audits = $this->audits_after_last_quote_created;
        $qty1 = 0;
        $qty2 = 0;
        $qty3 = 0;
        if (!$audits->isEmpty()) {
            foreach ($audits as $audit) {
                $newvalues = json_decode($audit->old_values, true);
                if ($qty1 == 0 && isset($newvalues['sku_qty1'])) {
                    $q1 = json_decode($newvalues['sku_qty1'], true);
                    $qty1 = is_array($q1) ? array_sum($q1) : 0;
                }
                if ($qty2 == 0 && isset($newvalues['sku_qty2'])) {
                    $q2 = json_decode($newvalues['sku_qty2'], true);
                    $qty2 = is_array($q2) ? array_sum($q2) : 0;
                }
                if ($qty3 == 0 && isset($newvalues['sku_qty3'])) {
                    $q3 = json_decode($newvalues['sku_qty3'], true);
                    $qty3 = is_array($q3) ? array_sum($q3) : 0;
                }
                // agar teeno mil gaye → loop stop
                if ($qty1 && $qty2 && $qty3) {
                    break;
                }
            }
        } else {
            if (isset($this->old_detail_id)) {
                $oldRecord = UsCustomerOrderLatestDetails::find($this->old_detail_id);
                if ($oldRecord) {
                    $qty1 = array_sum(json_decode($oldRecord->sku_qty1, true) ?? []);
                    $qty2 = array_sum(json_decode($oldRecord->sku_qty2, true) ?? []);
                    $qty3 = array_sum(json_decode($oldRecord->sku_qty3, true) ?? []);
                }
            }
        }

        $data[0] = $qty1;
        $data[1] = $qty2;
        $data[2] = $qty3;
        return $data;
    }

    function getOldDimensionsAttribute()
    {
        $adminsetting = AdminSetting::where('name', 'new_price_version')->first();
        if ($adminsetting && $adminsetting->status == 0) {
            $previous = $this->getPreviousRecordAttribute();
            if ($previous && isset($previous['dimension'])) {
                return $previous['dimension'];
            }
        }
        $audits = $this->audits_after_last_quote_created;
        $oldDimensions = [];
        if (!$audits->isEmpty()) {
            foreach ($audits as $audit) {
                if (str_contains($audit->old_values, 'dimension')) {
                    $oldValues = json_decode($audit->old_values, true);
                    if (@$oldValues["dimension"]) {
                        $oldDimensions = json_decode($oldValues["dimension"], true) ?? [];
                    } else {
                        $oldDimensions = [];
                    }
                    break;
                }
            }
        } else {
            if (isset($this->old_detail_id)) {
                $oldRecord = UsCustomerOrderLatestDetails::find($this->old_detail_id);
                if ($oldRecord) {
                    $oldDimensions = json_decode($oldRecord->dimension, true) ?? [];
                }
            }
        }
        if (!$oldDimensions) {
            $oldDimensions = json_decode($this->dimension, true);
        }
        return $oldDimensions;
    }


    public function getFinishesChangedAttribute()
    {
        $previousFinishes = $this->previous_finishes;
        $previousFinishes = $previousFinishes ? json_decode($previousFinishes) : null;
        if ($previousFinishes && is_array($previousFinishes)) {
            $currentFinishes = $this->all_finishing->pluck("finishing_id")->toArray();
            $add = array_diff($currentFinishes, $previousFinishes);
            $remove = array_diff($previousFinishes, $currentFinishes);
            $add = DB::table("finishing_options")->whereIn("id", $add)->pluck("name")->toArray();
            $remove = DB::table("finishing_options")->whereIn("id", $remove)->pluck("name")->toArray();
        } else {
            $add = [];
            $remove = [];
            //            $audits = $this->audits_after_last_quote_created;
            //            $previousData = [];
            //            foreach ($audits as $audit) {
            //                $oldValues = json_decode($audit->old_values, true);
            //                $newValues = json_decode($audit->new_values, true);
            //                foreach (["first", "glass", "extra_finishes", "pasting"] as $finish) {
            //                    if (array_key_exists($finish, $newValues)) {
            //                        $oldFinishes = json_decode($oldValues[$finish], true) ?? [];
            //                        $newFinishes = json_decode($newValues[$finish], true) ?? [];
            //                        $comparedFinishes = compareFinishes($oldFinishes, $newFinishes);
            //                        if (empty($previousData)) {
            //                            $previousData = $comparedFinishes;
            //                        } else {
            //                            $previousAdded = $previousData["addedFinishes"];
            //                            $newlyAdded = $comparedFinishes["addedFinishes"];
            //                            $previousRemoved = $previousData["removedFinishes"];
            //                            $newlyRemoved = $comparedFinishes["removedFinishes"];
            //
            //                            $previousAdded = array_merge($previousAdded, $newlyAdded);
            //                            $previousRemoved = array_merge($previousRemoved, $newlyRemoved);
            //
            //                            foreach ($previousAdded as $auditFinishesKey => $add) {
            //                                if (in_array($add, $newlyRemoved)) {
            //                                    unset($previousAdded[$auditFinishesKey]);
            //                                }
            //                            }
            //                            foreach ($previousRemoved as $auditFinishesKey => $remove) {
            //                                if (in_array($remove, $newlyAdded)) {
            //                                    unset($previousRemoved[$auditFinishesKey]);
            //                                }
            //                            }
            //                            $previousData = [
            //                                "addedFinishes" => array_values($previousAdded),
            //                                "removedFinishes" => array_values($previousRemoved)
            //                            ];
            //                        }
            //                    }
            //                }
            //            }
            //            $add = array_key_exists("addedFinishes", $previousData) ? $previousData["addedFinishes"] : [];
            //            $remove = array_key_exists("removedFinishes", $previousData) ? $previousData["removedFinishes"] : [];
        }
        return compact("add", "remove");
    }

    public function getChangedMaterialAttribute()
    {
        $response = ["is_changed" => false];

        $adminsetting = AdminSetting::where('name', 'new_price_version')->first();
        $oldBoardId = null;

        if ($adminsetting && $adminsetting->status == 0) {
            $previous = $this->getPreviousRecordAttribute();
            if ($previous && !empty($previous['board_id'])) {
                $oldBoardId = $previous['board_id'];
            }
        } else {
            $audits = $this->audits_after_last_quote_created;
            if (!$audits->isEmpty()) {
                foreach ($audits as $audit) {
                    $oldValues = json_decode($audit->old_values, true);
                    if (isset($oldValues['board_id'])) {
                        $oldBoardId = $oldValues['board_id'];
                        break;
                    }
                }
            } else {
                if (isset($this->old_detail_id)) {
                    $oldRecord = UsCustomerOrderLatestDetails::find($this->old_detail_id);
                    if ($oldRecord) {
                        $oldBoardId = $oldRecord->board_id;
                    }
                }
            }
        }
        // dd($oldBoardId, $this->board_id);

        if ($oldBoardId && $oldBoardId != $this->board_id) {
            $material = DB::table('us_order_materials')->select('product_name')->where('id', $oldBoardId)->first();
            $response = [
                "is_changed" => true,
                "name" => $material->product_name ?? ""
            ];
        }

        return $response;
    }

    public function getAuditsAfterLastQuoteCreatedAttribute()
    {
        $adminsetting = AdminSetting::where('name', 'new_price_version')->first();
        if ($adminsetting && $adminsetting->status == 0) {
            return  collect([]);
        }
        $cacheDuration = 3 * 60; // 3 minutes in seconds

        // Check if the cache exists and is still valid (within 3 minutes)
        if ($this->auditsAfterLastQuoteCreatedCache === null || (time() - $this->cacheTimestamp) > $cacheDuration) {
            // Fetch data if cache is empty or expired
            $audit = Audit::where("auditable_type", "App\Models\UsCustomerOrderLastest")
                ->where("auditable_id", $this->us_customer_order_id)
                ->whereJsonContains("new_values->status_order", 4)
                ->latest() // This automatically orders by 'id' descending
                ->first();

            $this->auditsAfterLastQuoteCreatedCache = $audit
                ? Audit::where("auditable_type", "App\Models\UsCustomerOrderLatestDetails")
                ->where("auditable_id", $this->id)
                ->where("created_at", ">=", $audit->created_at)
                ->get()
                : collect(); // Return an empty collection if no audit found

            // Store the timestamp of when the cache was set
            $this->cacheTimestamp = time();
        }

        return $this->auditsAfterLastQuoteCreatedCache;
    }


    public function priceversion()
    {
        // Fetch changes and return them as a collection or similar structure
        return $this->getpriceversion();
    }

    public function noofsku()
    {
        return $this->getnoofsku();
    }

    public static function getEmptyColumnsForRow($id)
    {
        $row = self::find($id); // Fetch the row by its ID

        if ($row) {
            $emptyColumns = collect($row->getAttributes())->map(function ($value) {
                return ($value !== '' && !is_null($value)) ? '' : $value;
            });
            return $emptyColumns; // Return the modified columns

        }


        return null; // Return null if the row doesn't exist

    }
    public function getLastshipmentAttribute()
    {
        $audits = $this->audits_after_last_quote_created;

        foreach ($audits as $audit) {
            $oldValues = json_decode($audit->old_values, true);

            if (is_array($oldValues) && array_key_exists('ups_service', $oldValues)) {
                return $oldValues['ups_service'] ?? 1;
            }
        }

        return 1;
    }

    /**
     * Previous ups_service id from post-quote audits, or null if shipment was never changed in audit trail.
     */
    public function getPreviousUpsServiceAttribute()
    {
        $audits = $this->audits_after_last_quote_created;
        foreach ($audits as $audit) {
            $oldValues = json_decode($audit->old_values, true);
            if (is_array($oldValues) && array_key_exists('ups_service', $oldValues)) {
                return $oldValues['ups_service'] ?? null;
            }
        }

        return null;
    }
    function getnoofsku()
    {
        $adminsetting = AdminSetting::where('name', 'new_price_version')->first();
        if ($adminsetting && $adminsetting->status == 0) {
            $sku = 0;
            if ($this->getPreviousRecordAttribute() != null) {
                $previousRecord = $this->getPreviousRecordAttribute();
                if (isset($previousRecord['no_of_qty'])) {
                    $sku = $previousRecord['no_of_qty'];
                }
            }
            return $sku;
        }

        $audits = $this->audits_after_last_quote_created;
        $sku = 0;
        foreach ($audits as $audit) {
            if (str_contains($audit->old_values, 'no_of_qty')) {
                $oldValues = json_decode($audit->old_values, true);
                $sku = $oldValues["no_of_qty"] ?? 1;
                break;
            }
        }
        return $sku;
    }

    function getpriceversion()
    {



        $audits = Audit::where("auditable_type", "App\Models\UsCustomerOrderLastest")
            ->where("auditable_id", $this->us_customer_order_id)
            ->whereJsonContains("new_values->status_order", 4)->where('created_at', '>', $this->created_at)
            ->orderBy("id", "asc")
            ->get();
        foreach ($audits as $key => $singleaudit) {
            $start = $key == 0 ? '2000-01-01 00:00:00' : $end ?? 0;
            $created_at = $singleaudit->created_at; // Example timestamp
            $new_time = date('Y-m-d H:i:s', strtotime($created_at . ' +20 seconds'));
            $end = $new_time;
            $version[$key] = ['start' => $start, 'end' => $end];
        }
        $emptyRows = $this->getEmptyColumnsForRow(1);
        $detail = json_encode($emptyRows);
        $complete_detail = [];

        if (@$version) {
            foreach ($version as $keyversion => $singleversion) {
                $data = Audit::where("auditable_type", "App\Models\UsCustomerOrderLatestDetails")
                    ->where("auditable_id", $this->id)
                    ->whereBetween('created_at', [$singleversion['start'], $singleversion['end']])
                    ->orderBy("id", "asc")
                    ->get();
                // ddWithUserId(43, $data,$emptyRows);

                foreach ($data as $dt) {
                    $new_values = json_decode($dt->new_values);
                    if ($new_values) {
                        $detailArray = json_decode($detail);
                        foreach ($new_values as $key => $new_value) {
                            $detailArray->$key = $new_value;
                        }
                        if (auth()->user()->id == 54) {
                            $detailArray->updated_at = $dt->updated_at->format('Y-m-d H:i:s');
                            //                            dd($detailArray->updated_at,$dt);
                            $detailArray->updated_at = $dt->updated_at;
                        }

                        $detail = json_encode($detailArray);
                    }
                }
                $complete_detail[$keyversion] = $detail;
            }
        }
        return $complete_detail;
    }

    public function getSuggestionsAttribute()
    {

        $suggestion = $suggestions = [];
        if (@$_REQUEST['suggest'] == 1) {
            if ($this->type == 1 && $this->main->job_date > "2024-07-11") {
                $basePrices = DB::table("base_prices")->select("from", "to")->where("base_price_name", "shipment_cost")->where("type", 2)->get();
                $actualWps = $this->wps;
                $estimateDetails = UsEstimateInvoiceDetails::whereHas("us_estimate_invoice", function ($q) {
                    $q->where("status", 2)->whereNotIn("customer_id", [1273, 1272, 1122, 651, 331]);
                })->whereNotNull("json")
                    ->whereJsonContains("json->type", $this->type)
                    ->whereJsonContains("json->board_id", $this->board_id)
                    ->whereJsonContains("json->first", $this->first)
                    ->whereJsonContains("json->glass", $this->glass)
                    ->whereJsonContains("json->cut", $this->cut)
                    ->whereJsonContains("json->pasting", $this->pasting)
                    ->get();
                foreach ($estimateDetails as $est_details) {
                    $json = json_decode($est_details->json);
                    $wps = $json->wps ? (!is_array($json->wps) ? json_decode($json->wps) : $json->wps) : [0, 0, 0];
                    $price = [$json->price1, $json->price2, $json->price3];
                    $unit_cost = [$json->unit_cost1, $json->unit_cost2, $json->unit_cost3];
                    if (is_array($wps)) {
                        foreach ($wps as $key => $__wps) {
                            $suggestion[] = [
                                "wps" => round($__wps, 3),
                                "unit_cost" => $unit_cost[$key],
                                "price_per_kg" => $__wps != 0 ? round($price[$key] / $__wps, 3) : 0,
                                "price" => $price[$key],
                                "detail_id" => $this->id,
                                "query_id" => $this->us_customer_order_id,
                                "customer_id" => $this->main->customer_id,
                            ];
                        }
                    }
                }
                if (is_array($actualWps)) {
                    foreach ($actualWps as $act_wps) {
                        $range = $basePrices->where("from", "<=", $act_wps)->where("to", ">=", $act_wps)->first();
                        $min = $range->from;
                        $max = $range->to;
                        $suggestions[] = array_filter($suggestion, function ($item) use ($min, $max) {
                            return $item["wps"] >= $min && $item["wps"] <= $max;
                        });
                    }
                }
            }
        }
        return $suggestions;
    }

    public function getDimensionsAsArrayAttribute()
    {
        $dimensionNames = json_decode($this->usOrderdelImg->dimension_name, true);
        $dimensions = json_decode($this->dimension, true);
        $data = [];
        $oldDimensions = $this->old_dimensions;
        foreach ($dimensionNames as $key => $name) {
            $inch = $dimensions[$key];
            $old = @$oldDimensions[$key];
            $mm = $inch * 25.4;
            $data[] = compact("name", "inch", "old", "mm");
        }
        return $data;
    }

    public function thickness()
    {
        return $this->getThicknessAudit();
    }

    public function getThicknessAudit()
    {
        $thickness = 0;
        $usePrevious = optional(AdminSetting::where('name', 'new_price_version')->first())->status == 0;

        if ($usePrevious) {
            $previous = $this->getPreviousRecordAttribute();
            if ($previous && isset($previous['thickness_micro'])) {
                $thickness = (int) $previous['thickness_micro'];
            }
        } else {
            $latestMatch = $this->audits_after_last_quote_created->filter(function ($item) {
                return isset($item['new_values']) && strpos($item['new_values'], 'thickness_micro') !== false;
            })->first();

            if ($latestMatch && isset($latestMatch['old_values'])) {
                $old = json_decode($latestMatch['old_values'], true);
                $thickness = (int) ($old['thickness_micro'] ?? 0);
            }
        }

        return $thickness;
    }

    public function getDimensionsWithNameAttribute()
    {
        $dimensions_arr = [];
        $product = $this->usOrderdelImg;
        if ($product) {
            $dimension_names = json_decode($this->usOrderdelImg->dimension_name);
            $dimensions = json_decode($this->dimension);

            if ($dimensions) {
                foreach ($dimensions as $key => $dimension) {
                    if (array_key_exists($key, $dimension_names)) {
                        $dimensions_arr[$dimension_names[$key]] = $dimension;
                    } else {
                        //                        dd($dimensions, $dimension_names, $key);
                    }
                }
            }
        }


        return $dimensions_arr;
    }

    public function getValuableFinishesAttribute()
    {
        $ValueAbleFinishes = $this->all_finishing->where("value", "!=", null);
        $__ValueAbleFinishes = [];
        foreach ($ValueAbleFinishes as $finish) {
            $__ValueAbleFinishes[$finish->finish_name->name] = $finish->value;
        }

        return $__ValueAbleFinishes;
    }

    public function getCountryFlagAttribute()
    {
        $countries = ["", "pakistan", "china", "usa"];
        $flag = "";
        $selected_tiers = json_decode($this->selected_tier) ?? [1,2,3];
        switch ($this->type) {
            case 1:
                $plans = json_decode($this->plans);
                $flags = [];
                if ($plans && is_array($plans)) {
                    foreach ($selected_tiers as $tier) {
                        $planIndex = $tier - 1;
                        $plan = @$plans[$planIndex];
                        $country = strpos($plan, "US") !== false ? 3 : 2;
                        $flags[] = "<img style='width: 20px;height: 14px' src='/images/$countries[$country].png'>";
                    }
                    $flag = implode(" ", $flags);
                }
                break;
            case 2:
                $country = $this->production_country;
                $tierProductionCountries = json_decode($this->tier_production_countries, true) ?? [];
                $flags = [];
                if (array_key_exists($country, $countries)) {
                    foreach ($selected_tiers as $tier) {
                        $country = @$tierProductionCountries[$tier];
                        if($country){
                            $flags[] = "<img style='width: 20px;height: 14px' src='/images/$countries[$country].png' title='Tier $tier'>";
                        }
                    }
                    $flag = implode(" ", $flags);
                }
                break;
            default:
                break;
        }
        return $flag;
    }
    public function getFileCountAttribute()
    {
        $ids = QuoteVersion::where('query_detail_id', $this->id)->get()->pluck('id')->toArray();
        return $ids;
    }
    public function getPreviousRecordAttribute()
    {
        static $cache = [];
        static $timestamps = [];
        //            return $cache;
        $cacheDuration = 10; // seconds

        $id = $this->id;

        if (!isset($cache[$id]) || (time() - ($timestamps[$id] ?? 0)) > $cacheDuration) {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => 'https://query-detail-print247.vercel.app/api/query-details/' . $id,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 5,
                // ... (other CURL options)
            ]);
            $response = curl_exec($curl);
            curl_close($curl);

            $data = json_decode($response, true);
            if (@$data) {
                if (@$data['message'] == "Query details not found") {
                    $data = [];
                }
                $lastRecord = is_array($data) && !empty($data) ? end($data) : 0;
                $cache[$id] = $data['data'][$lastRecord - 1] ?? null;
                $timestamps[$id] = time();
            }
        }

        return $cache[$id];
    }
    public function getAreaLayoutFinalAttribute()
    {
        $orderNo = $this->order_no;
        $layouts = XmlLayout::where('query_id', $this->main->id)
            ->where('image', 'like', '%_individual%')
            ->whereHas('placedObjects', function ($q) use ($orderNo) {
                $q->where('tier', 1)
                    ->where('order_no', $orderNo)
                    ->where('ComponentName', 'like', "%$orderNo%");
            })
            ->with(['placedObjects' => function ($q) use ($orderNo) {
                $q->where('tier', 1)
                    ->where('order_no', $orderNo);
            }])
            ->get();

        $area = 0;
        $match = 0;

        if ($layouts->isNotEmpty()) {
            $checkProjectId = $layouts->first()->project_id;

            foreach ($layouts as $layout) {
                if ($layout->project_id !== $checkProjectId) {
                    $area = $layout->calculate_area_per_station ?? 0;
                    break;
                }



                $componentName = $layout->placedObjects->first()->ComponentName ?? '';
                $pattern = '/^' . $orderNo . '_\d+_\d+$/';

                if (preg_match($pattern, $componentName)) {
                    $area += $layout->calculate_area_per_station ?? 0;
                    $match = 1;
                } elseif ($match) {
                    $area += $layout->calculate_area_per_station ?? 0;
                } else {
                    $area = $layout->calculate_area_per_station ?? 0;
                }
            }
        }
        return $area;
    }
}
