<?php

namespace App\Http\Controllers;

use App\FinishingOption;
use App\Models\FileType;
use App\Models\UsCustomerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use App\Traits\ProductionFlowSynchronization;


class ProductionFlowSynchronizationController extends Controller
{
    use ProductionFlowSynchronization;

    public function index(Request $request)
    {
        if($request->id){
            $this->sendOrderToProductionFlow($request->id);
        }
        $module_types = array_keys($this->getAllModules());
        $modules = [];
        foreach ($module_types as $module) {
            $data = $this->getDataFroProductionFlow($module, null);
            if ($data->count() > 0) {
                $modules[$module] = $data;
            }
        }
        return view('vendor.voyager.production-flow-synchronization.browse', compact('modules'));
    }
    public function store(Request $request)
    {
        // ── Sync action (from browse page Sync / Sync All buttons) ─────────────
        if ($request->action === 'sync') {
            $module = $request->module;
            $id     = $request->id;   // null = sync all, int = sync single

            try {
                $this->syncToProductionFlowSystem($module, $id);
                return response()->json(['success' => true, 'message' => ucwords(str_replace('_', ' ', $module)) . ' synced successfully.']);
            } catch (\Exception $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
        }

        // ── Legacy tab-load action (finishings / materials sub-tabs) ───────────
        $tab   = $request->tab;
        $types = FileType::all();

        if ($tab === 'finishings') {
            return view('vendor.voyager.production-flow-synchronization.finishes', compact('types'));
        }

        if ($tab === 'materials') {
            return view('vendor.voyager.production-flow-synchronization.materials', compact('types'));
        }

        return response('', 204);
    }
    public function show(Request $request, $id) {}

    public function edit(Request $request, $id) {}

    public function update(Request $request, $id) {}

    public function destroy(Request $request, $id) {}
}
