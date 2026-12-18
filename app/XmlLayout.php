<?php

namespace App;

use App\Traits\order;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;


class XmlLayout extends Model
{
    use order;
    protected $guarded = [];
    protected $appends= ["weight_kg","shipment_cost_check"];
    protected $fillable = [
        'CutSheetSize', 'Copies', 'CuttingLength', 'CreasingLength',
        'WastageCopies', 'SheetUsage', 'PerforationLength', 'TotalStationsCount',
        'query_id', 'tier', 'Workstyle', 'plan_id', 'project_id', 'image',
        'layout', 'same_die'
    ];

    public function placedObjects()
    {
        return $this->hasMany(XmlPlacedObject::class,"xml_layout_id")->with("sku","query_detail");
    }
    public function plan()
    {
        return $this->hasOne(XmlPlan::class,'id','plan_id');
    }
    public function main_project()
    {
        return $this->hasOne(ProjectCalculation::class,'id','project_id');
    }
    public function getImageAttribute($image)
    {
        // Repair rows saved by the machine-29 combine, which copied the already
        // proxied URL ("<erp>/image-proxy?url=<...>") instead of the raw "Layouts/..." path.
        $guard = 0;
        while ($image && $guard++ < 3 && strpos($image, 'image-proxy?url=') !== false) {
            $image = urldecode(substr($image, strpos($image, 'image-proxy?url=') + strlen('image-proxy?url=')));
        }
        if ($image && preg_match('#^https?://#i', $image)) {
            $pos = strpos($image, 'Layouts/');
            if ($pos !== false && stripos($image, '/storage/Layouts/') !== false) {
                $image = substr($image, $pos);
            } else {
                // Already a direct Imp URL.
                return url('/image-proxy?url=' . urlencode($image));
            }
        }

        $erpurl=url("storage")."/".$image;
        if (!$erpurl) {
            return null;
        }
        $staticImpUrl = ImpUrl::orderBy('sort_order', 'asc')->first()->name;

        // 1 = dynamic Imp, 290/291 = machine-29 (ColorWing) parent/child plans, also dynamic Imp.
        if(in_array((int) optional($this->main_project)->processing_type, [1, 290, 291], true)){
//            dd($erpurl);
            $imageurl = str_replace(
                'https://erp.print247.us/storage/Layouts/',
                $staticImpUrl.'/dynamic_xml/OUTPUT/',
                $erpurl
            );
        }else{
            $imageurl = str_replace(
                'https://erp.print247.us/storage/Layouts/PROCESSING/',
                $staticImpUrl.'/uploader/OUTPUT/done/',
                $erpurl
            );
        }


        return url('/image-proxy?url=' . urlencode($imageurl));
    }
    public function getWeightKgAttribute()
    {
        $sum=0;

            foreach ($this->placedObjects as $dt) {
                if (substr_count($dt->ComponentName, '_') === 1) {
                    $detail = $dt->query_detail;
//                    if($this->id==143254) {
//                        dump($dt);
//                    }
//dd($detail->weight);
                    weight_calculate_single_detail($detail);
//            dd($detail->weight);
                    $sum = $sum + ($dt->RequiredCopies * $detail->weight);

                } else {

                }
            }
//        if($this->id==143254) {
//            dump($sum,$this->placedObjects);
//        }

        $weight_in_kg=$sum/1000;
        return $weight_in_kg;
    }
    public function getShipmentCostCheckAttribute()
    {
$total_cost=@$this->main_project->shipment_price;
$total_weight=@$this->main_project->total_weight;

$single_kg_weight=$total_cost/$total_weight;
$total=$this->weight_kg*$single_kg_weight;
return $total;
//dd($single_kg_weight,$total_weight,$total_cost);

    }



    public function getCalculateAreaPerStationAttribute(): float
    {
//        dd("ok");
        // 1. parse dimensions (e.g. "1016 712" or "1016x712")
        $dims = preg_split('/[x×\s]+/', trim($this->CutSheetSize));
        if (count($dims) < 2) {
            throw new InvalidArgumentException(
                'invalid format for CutSheetSize; expected "width length" in mm'
            );
        }
        [$widthMm, $lengthMm] = array_map('floatval', array_slice($dims, 0, 2));

        // 2. sheet area: mm² → cm² (1 cm² = 100 mm²)
        $areaCm2 = ($widthMm * $lengthMm) / 100;

        // 3. used area = area × SheetUsage (fraction, e.g. 0.45 for 45%)
        $usage = (float) $this->SheetUsage;
        $usedAreaCm2 = $areaCm2 * ($usage / 100);
            $areausagethis=$this->placedObjects->first()->AreaUsage;
            $checkthisnew=$this->placedObjects()->where('order_no',$this->placedObjects->first()->order_no)->where('AreaUsage',$areausagethis)->count();
//dump($this->placedObjects->count(),$checkthisnew,$this->placedObjects);
        $dxf2=0;
            if($this->placedObjects->count()!=$checkthisnew){

                foreach ($this->placedObjects as $singleplacedObject) {
                    $componentName=$singleplacedObject->ComponentName ?? '';
                    $pattern = '/^' . $singleplacedObject->order_no . '_\d+_\d+$/';
                    if (preg_match($pattern, $componentName)) {
                        $dxf2=1;
                    }
                }
                if($dxf2==1){
                    $stations=1;
                }else{
                    $stations= (int) $this->TotalStationsCount;
                }
            }else{
                $stations = (int) $this->TotalStationsCount;
            }


//        dd($areaCm2,$usage,$usedAreaCm2);

        // 4. divide by station count

        $perStation = $usedAreaCm2 / $stations;

        return round($perStation, 3);
    }
}
