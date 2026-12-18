<?php

namespace App;

use App\Models\UsOrderPackingList;
use App\Models\UsOrderPackingListDetail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;


class PackingListsCarton extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $guarded = [];

    protected $appends = ["carton_no","items","activities"];

    public function combination(): BelongsTo
    {
        return $this->belongsTo(UsOrderPackingListDetail::class,'detail_id');
    }

    public function packing_list(): BelongsTo
    {
        return $this->belongsTo(UsOrderPackingList::class,'packing_list_id');
    }

    public function getCartonNoAttribute()
    {
        $packing = $this->packing_list()->with('packingDetail')->first();

        if (!$packing) {
            return 0;
        }

        $all_combinations = $packing->packingDetail->pluck('no_of_ctn', 'id')->toArray();
        $detailID = $this->detail_id;
        $cartonNo = 0;

        foreach ($all_combinations as $key => $val) {
            if($key <= $detailID){
                $cartonNo += ($key < $detailID) ? (int)$val : $this->carton;
            }
        }

        return $cartonNo;
    }


    public function getItemsAttribute(): array
    {
        $combination = $this->combination()->first();
        if (!$combination) {
            return [];
        }
        $commodity = json_decode($combination->commodity);
        $qty = json_decode($combination->qty);
        return array_map(function ($val, $quantity) {
            return (object)['item' => $val, 'qty' => $quantity];
        }, $commodity, $qty);
    }


    public function getActivitiesAttribute(): array
    {
        $cartonActivities = json_decode($this->activity) ?? [];
        $activities = [];

        foreach ($cartonActivities as $activity) {
            $activityLocation = $activity->ActivityLocation ?? null;

            $completeAddress = $activityLocation
                ? sprintf(
                    '%s %s %s, %s',
                    @$activityLocation->Address->PostalCode,
                    @$activityLocation->Address->StateProvinceCode,
                    @$activityLocation->Address->City,
                    @$activityLocation->Address->CountryCode
                )
                : '';

            $status = $activity->Status->Description;
            $time = date('Y-m-d H:i:s', strtotime("{$activity->Date} {$activity->Time}"));

            $activities[] = (object) [
                'address' => $completeAddress,
                'status' => $status,
                'time' => $time,
            ];
        }
        return $activities;
    }
}
