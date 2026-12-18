<?php

namespace App\Http\Controllers;

use App\ChineseLayer;
use App\ChineseLayerDetail;
use Illuminate\Http\Request;

class ChineseLayerController extends Controller
{
    public function index(Request $request)
    {
        $selectedLayerId = (int) $request->query('layer_id', 0);

        $layers = ChineseLayer::orderBy('id')->get();

        $details = collect();
        $selectedLayer = null;

        if ($selectedLayerId > 0) {
            $selectedLayer = ChineseLayer::find($selectedLayerId);
            if ($selectedLayer) {
                $details = $selectedLayer->details()->orderBy('id')->get();
            }
        }

        return view('vendor.voyager.chinese-layers.browse', compact(
            'layers',
            'details',
            'selectedLayer',
            'selectedLayerId'
        ));
    }

    public function getDetails($layerId)
    {
        $layer = ChineseLayer::find($layerId);

        if (!$layer) {
            return response()->json([
                'status' => 'error',
                'message' => 'Chinese layer not found.',
            ], 404);
        }

        $details = $layer->details()->orderBy('id')->get();

        return response()->json([
            'status' => 'success',
            'layer' => [
                'id' => $layer->id,
                'name' => $layer->display_name,
            ],
            'details' => $details->map(function (ChineseLayerDetail $detail) {
                return [
                    'id' => $detail->id,
                    'chinese_id' => $detail->chinese_id,
                    'chinese_name' => $detail->chinese_name,
                    'thickness' => $detail->thickness,
                    'layer_id' => $detail->layer_id,
                ];
            }),
        ]);
    }
}
