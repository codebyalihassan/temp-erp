<?php


namespace App\Traits;

use App\ProjectCalculation;
use Illuminate\Support\Facades\Http;


trait SkuColorsFromPlanning
{

    function getSkuCoordinates($object)
    {

                $name = (string) $object['ComponentName'];
                $width = (float) $object['Width'];
                $height = (float) $object['Height'];

                $ctm = explode(' ', (string) $object->Placement['CTM']);

                $a = (float) $ctm[0];
                $x = (float) $ctm[4];
                $y = (float) $ctm[5];

                // Adjust for flipped objects
                if ($a == -1) {
                    $x = $x - $width;
                    $y = $y - $height;
                }

                return [
                    'sku' => $name,
                    'x' => $x,
                    'y' => $y,
                    'width' => $width,
                    'height' => $height,
                ];
    }


    function detectColors($planId)
    {
        $plan = ProjectCalculation::find($planId);
        $planLayouts = $plan->layouts;
        $xmlString = $plan->xml_text;
        $xml = simplexml_load_string($xmlString);
        foreach($xml->Layouts->Layout as $key => $layout){
            $skus = [];
            foreach($layout->PlacedObject as $object){
                $skus[] = $this->getSkuCoordinates($object);
            }
            $index = (int)$layout->attributes()->Index->__toString();
            $imagePath = $planLayouts[$index]->image;
            $url = url('/image-proxy?url=');
            $imagePath = urldecode(str_replace($url, '', $imagePath));
            dd($imagePath,json_encode($skus));
            $response = Http::post('https://unexcrescent-ably-faye.ngrok-free.dev/detect-colors', [
                'image_path' => $imagePath,
                'coordinates' => json_encode($skus),
            ]);
            $data = $response->json();
            dd($data);

        }

    }
}
