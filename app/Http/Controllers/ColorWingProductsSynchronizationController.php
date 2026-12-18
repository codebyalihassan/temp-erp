<?php

namespace App\Http\Controllers;

use App\ActivityLog;
use App\FinishingAttribute;
use App\FinishingOption;
use App\Models\FileType;
use App\Models\UsOrderMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ColorWingProductsSynchronizationController extends Controller
{
    public function index(Request $request)
    {
        $syncStatus = $this->resolveSyncStatus($request);
        $typeLimit = 4;
        $types = FileType::where("id", "<=", $typeLimit)->select("id", "name", "alt_name")->get()->keyBy("id");

        $materials = UsOrderMaterial::select("id", "product_name as name", "active as status_active", "type as file_type", "color_wing_ref_id")
            ->addSelect(DB::raw("'material' as finish_type"))
            ->where("type", "<=", $typeLimit)
            ->where("active", 1)
            ->get();

        $finishesOptions = FinishingOption::select("id", "name", "status_active", "file_type", "color_wing_ref_id")
            ->addSelect(DB::raw("'finish' as finish_type"))
            ->where("file_type", "<=", $typeLimit)
            ->where("status_active", 1)
            ->get()
            ->each(function ($item) {
                $item->makeHidden(["prices"]);
            });

        $materials = $this->filterBySyncStatus($materials, $syncStatus);
        $finishesOptions = $this->filterBySyncStatus($finishesOptions, $syncStatus);

        $materialsByType = $materials->groupBy("file_type")->toArray();
        $finishesByType = $finishesOptions->groupBy("file_type")->toArray();

        $typeIds = collect(array_keys($materialsByType))
            ->merge(array_keys($finishesByType))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $token = config('api.colorwing_portal_token') ?? "special-dev-token-12345";
        $response = Http::get('https://portal.colorwing.com/api/inventory/get_all_product?token=' . $token);
        $colorWingProducts = $response->json();
        // dd($colorWingProducts);
        if (!is_array($colorWingProducts)) {
            $colorWingProducts = [];
        }

        foreach ($types as $type) {
            $type->finish = array_values(array_filter($colorWingProducts, function ($item) use ($type) {
                return ($item["finish_type"] ?? null) == "finish" && @$item[$type->alt_name] == 1;
            }));

            $type->material = array_values(array_filter($colorWingProducts, function ($item) use ($type) {
                return ($item["finish_type"] ?? null) == "material" && ($item["order_category"] ?? null) == $type->id;
            }));
        }

        return view('vendor.voyager.color-wing-products-synchronizations.browse', compact(
            'materialsByType',
            'finishesByType',
            'typeIds',
            'types',
            'syncStatus'
        ));
    }

    private function filterBySyncStatus($collection, string $syncStatus)
    {
        if ($syncStatus === 'synced') {
            return $collection->filter(function ($item) {
                return !empty($item->color_wing_ref_id);
            })->values();
        }

        if ($syncStatus === 'non_synced') {
            return $collection->filter(function ($item) {
                return empty($item->color_wing_ref_id);
            })->values();
        }

        return $collection->values();
    }

    private function resolveSyncStatus(Request $request): string
    {
        $status = strtolower(trim((string) $request->input('sync_status', 'all')));

        return in_array($status, ['all', 'synced', 'non_synced'], true) ? $status : 'all';
    }

    public function update(Request $request, $id)
    {
        if (!empty($request->type)) {
            if (!empty($request->color_wing_ref_id)) {
                if ($request->type == "finish") {
                    $record = FinishingOption::find($id);
                } else {
                    $record = UsOrderMaterial::find($id);
                }
                $record->color_wing_ref_id = $request->color_wing_ref_id;
                $record->save();
                return ["status" => true, "message" => "Color Wing Product Sync Successfully"];
            }
            return ["status" => false, "message" => "Color Wing Product Not Define"];
        }
        return ["status" => false, "message" => "Finish Type Not Define in Color Wing Product"];
    }


    function syncAllProducts()
    {
        $materials = DB::table('us_order_materials')
            ->whereIn('type', [1, 2, 3, 4])
            ->where('active', 1)
            ->select('product_name as name')
            ->selectRaw('"material" as finish_type')
            ->selectRaw('"Material" as attribute')
            ->selectRaw('NOW() as created_at')
            ->selectRaw('NOW() as updated_at')
            ->distinct('product_name')
            ->get()
            ->toArray();


        $finishes = DB::table('finishing_options as fo')
            ->join('finishing_attributes as fa', 'fo.finishing_attribute', '=', 'fa.id')
            ->whereIn('fo.file_type', [1, 2, 3, 4])
            ->where('fo.status_active', 1)
            ->select('fo.name')
            ->selectRaw('"finish" as finish_type')
            ->selectRaw('fa.name as attribute')
            ->selectRaw('NOW() as created_at')
            ->selectRaw('NOW() as updated_at')
            ->distinct('fo.name')
            ->get()
            ->toArray();
        $finishes = ["data" => array_merge($finishes, $materials)];
        //        dd(json_encode($finishes));
        $response = Http::post("https://dev.colorwng.com/api/sync-products-from-print247", $finishes);

        \Log::info($response->json());
        return "Product Sync";
    }
}
