<?php

namespace App\Http\Controllers;

use App\Machine;
use App\Models\UsOrderMaterial;
use App\QueryAttribute;
use App\QueryAttributeOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use phpseclib3\File\ASN1\Maps\Attribute;

class BiotechBoardPatternFinishesSyncController extends Controller
{
    public function index()
    {

        $data_from_biotech = Http::get('https://biotecherp.work/api/get/query/board/pattern');
        $response = $data_from_biotech->json();
        if (isset($response['data'])) {
            $boards = $response['data']['boards'];
            $patterns = $response['data']['patterns'];
            $biotech_finishes = $response['data']['finishes'];
            $biotech_finishes_options = $response['data']['options'];
            $biotech_machines = $response['data']['machine'];
            $machines=Machine::all();
            $materials = UsOrderMaterial::where('type',2)->where('active',1)->get();
            $attributes = QueryAttribute::whereNotIn('id',[1,2,4,5,6,10,11,13])->with('queryAttributeOptions')->get();
            return view('vendor.voyager.biotech_board_pattern_finishes.browse', compact('boards', 'patterns', 'biotech_finishes', 'biotech_finishes_options', 'materials', 'attributes','machines','biotech_machines'));
        }else
        {
            $materials=[];
            return view('vendor.voyager.biotech_board_pattern_finishes.browse', compact('materials'));

        }
    }

    public function syncMaterial(Request $request)
    {
        $changeable_id = @$request->changed_val;
        $material_id = @$request->print247mat_id;
        $type = @$request->type;
        if($type=='machine')
        {
            $machine=Machine::find($material_id);
            $machine->biotech_id=$changeable_id;
            $machine->save();
            return response()->json([
                'data' => true,
                'message' => "$type of biotech id Updated."
            ], 200);
        }

        $material = UsOrderMaterial::find($material_id);
        if ($type == 'pattern') {

            $material->biotech_pattern_id = $changeable_id;

        } elseif ($type == 'board') {

            $material->biotech_board_id = $changeable_id;
        }
        $material->save();
        return response()->json([
            'data' => true,
            'message' => "$type of material Updated."
        ], 200);

    }

    public function syncAttributeOption(Request $request)
    {
        $changeable_id = @$request->changed_val;
        $attrbute_option_id = @$request->print247mat_id;
        $type = @$request->type;

        if ($type == 'attribute') {

            $attribute = QueryAttribute::find($attrbute_option_id);
            if ($attribute) {
                $attribute->biotech_id = $changeable_id;
            } else {
                $attribute->biotech_id = null;
            }

            $attribute->save();

        } elseif ($type == 'attribute_option') {

            $attribute_option = QueryAttributeOption::find($attrbute_option_id);

            if ($attribute_option) {
                $attribute_option->biotech_id = $changeable_id;
            } else {
                $attribute_option->biotech_id = null;
            }
            $attribute_option->save();
        }

        return response()->json([
            'data' => true,
            'message' => "$type  Updated."
        ], 200);

    }
}
