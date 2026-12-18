<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class MaterialLayer extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    public function getThickness1Attribute()
    {
      $layerDetail = ChineseLayerDetail::where('chinese_id', $this->layer_1)->first();

      return $layerDetail->thickness ?? null;
    }
    public function getThickness2Attribute()
    {
      $layerDetail = ChineseLayerDetail::where('chinese_id', $this->layer_2)->first();
      return $layerDetail->thickness ?? null;
    }
    public function getThickness3Attribute()
    {
      $layerDetail = ChineseLayerDetail::where('chinese_id', $this->layer_3)->first();
      return $layerDetail->thickness ?? null;
    }
    public function getCrmNameAttribute()
    {
        $names = [];

        $layer1 = ChineseLayerDetail::where('chinese_id', $this->layer_1)->first();
        if ($layer1) {
            $names[] = $layer1->chinese_name;
        }

        $layer2 = ChineseLayerDetail::where('chinese_id', $this->layer_2)->first();
        if ($layer2) {
            $names[] = $layer2->chinese_name;
        }

        $layer3 = ChineseLayerDetail::where('chinese_id', $this->layer_3)->first();
        if ($layer3) {
            $names[] = $layer3->chinese_name;
        }

        $text = implode(' + ', $names);

        return $text;


    }

}
