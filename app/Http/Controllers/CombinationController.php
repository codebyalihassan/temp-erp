<?php

namespace App\Http\Controllers;

use App\Combination;
use App\CombinationDetail;
use App\CombinationDetailItem;
use App\CombinationOrder;
use App\DieBoard;
use App\FinishingOption;
use App\ImpUrl;
use App\InvoiceLayout;
use App\Machine;
use App\Models\BusinessCompany;
use App\Models\Customer;
use App\Models\UsCustomerOrder;
use App\Models\User;
use App\OrderSkuName;
use App\Services\FirebaseStorageService;
use App\Traits\GenerateEncodedToken;
use App\XmlMachine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Throwable;
use TCG\Voyager\Models\MenuItem;
use MongoDB\BSON\ObjectId;

class CombinationController extends Controller
{
    use GenerateEncodedToken;

    public function index(Request $request)
    {
        return view('vendor.voyager.combinations.browse');
    }

    /**
     * AJAX table fragment for combinations browse (filters + DataTable reload).
     */
    public function combinationsTableData(Request $request)
    {
        $combinations = $this->combinationsFilteredQuery($request)->get();
        $html = view('vendor.voyager.combinations.partials.table', compact('combinations'))->render();

        return response()->json([
            'status' => 'success',
            'html' => $html,
        ]);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder
     */
    protected function combinationsFilteredQuery(Request $request)
    {
        $query = Combination::query()->with(['customer', 'firstOrder'])
            ->where('created_at', '>=', date('2026-10-09 00:00:00'));

        $customer = $request->get('customer');
        if ($customer && $customer !== 'all' && $customer !== '') {
            $query->where('customer_id', $customer);
        }

        $saleRep = $request->get('sale_rep');
        if ($saleRep !== null && $saleRep !== '' && $saleRep !== 'all') {
            $query->whereHas('orders', function ($q) use ($saleRep) {
                $q->where('sale_rep', $saleRep);
            });
        }

        // Filter by country
        $country = $request->get('country');
        if ($country === 'usa') {
            $query->whereHas('orders', function ($q) {
                $q->where('country', 3);
            });
        } elseif ($country === 'china') {
            $query->whereHas('orders', function ($q) {
                $q->whereIn('country', [1, 2]);
            });
        }
        // No filter = show all

        $dateFilter = $request->get('date_filter', 'last_30_days');
        if ($dateFilter === 'custom') {
            $from = $request->get('from_date');
            $to = $request->get('to_date');
            if ($from && $to) {
                $query->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59']);
            }
        } else {
            $ranges = dateFilters();
            if ($dateFilter && isset($ranges[$dateFilter])) {
                [$start, $end] = $ranges[$dateFilter];
                $query->whereBetween('created_at', [$start, $end]);
            }
        }

        $refSearch = $request->get('searchWithRefNo');
        if ($refSearch !== null && trim((string) $refSearch) !== '') {
            $term = trim((string) $refSearch);
            $query->where(function ($w) use ($term) {
                if (ctype_digit($term)) {
                    $w->where('id', (int) $term);
                }
                // Search by generated combination_ref like "0007-2026-04"
                $w->orWhereRaw(
                    "CONCAT(LPAD(combinations.id, 4, '0'), DATE_FORMAT(combinations.date, '-%Y-%m')) LIKE ?",
                    ['%' . $term . '%']
                );
                $w->orWhereHas('customer', function ($c) use ($term) {
                    $c->where('company_name', 'like', '%' . $term . '%');
                })->orWhereHas('orders', function ($o) use ($term) {
                    $o->where('order_ref', 'like', '%' . $term . '%');
                });
            });
        }

        // Handle sorting
        $orderColumn = $request->get('order.0.column');
        $orderDir = $request->get('order.0.dir');

        if ($orderColumn == 5) { // Country column
            $query->join('us_customer_order', 'combinations.id', '=', 'us_customer_order.combination_id')
                ->select('combinations.*', 'us_customer_order.country')
                ->groupBy('combinations.id');

            if ($orderDir == 'asc') {
                $query->orderBy('us_customer_order.country', 'asc');
            } else {
                $query->orderBy('us_customer_order.country', 'desc');
            }
        } else {
            $query->orderBy('id', 'desc');
        }

        return $query;
    }
    public function browse_for_colorwing(Request $request)
    {
        $combinations = Combination::with('customer')->get();
        return json_encode($combinations);
    }
    public function create()
    {
        $machines = XmlMachine::all();
        $customers = Customer::all();
        $list_id = Combination::max('id');
        $list_id = (int)$list_id + 1;
        return view('vendor.voyager.combinations.create', compact('customers', 'list_id', 'machines'));
    }

    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $combination = new Combination();
            $combination->customer_id = $request->customer_id;
            $combination->order_id = json_encode($request->order_id);
            $combination->job_card_type = $request->job_card_type;
            $combination->date = date("Y-m-d");
            $combination->save();
            foreach ($request->order_id as $order_id) {
                $combinationOrder = new CombinationOrder();
                $combinationOrder->order_id = $order_id;
                $combinationOrder->combination_id = $combination->id;
                $combinationOrder->save();
            }
            foreach ($request->machine_id as $key => $machine_id) {
                $combinationDetail = new CombinationDetail();
                $combinationDetail->combination_id = $combination->id;
                $combinationDetail->machine_id = $machine_id;
                $combinationDetail->sheet_size_cutoff = $request->cut_off[$key];
                $combinationDetail->sheet_size_width = $request->width[$key];
                $combinationDetail->total_ups = $request->total_ups[$key];
                $combinationDetail->ups_file_link = @$request->file[$key];
                $combinationDetail->no_of_plate = @$request->no_of_plate[$key];
                $combinationDetail->remarks = @$request->remarks[$key];
                $combinationDetail->save();
                $items = $request->items[$key];
                foreach ($items["product_id"] as $itemKey => $item_id) {
                    $combinationDetailItem = new CombinationDetailItem();
                    $combinationDetailItem->product_id = $item_id;
                    $combinationDetailItem->ups = $items["ups"][$itemKey];
                    $combinationDetailItem->qty = $items["qty"][$itemKey];
                    $combinationDetailItem->combination_detail_id = $combinationDetail->id;
                    $combinationDetailItem->save();
                }
            }
            DB::commit();
            $status = true;
            $message = "Created Successfully";
        } catch (\Exception | \Throwable $e) {
            DB::rollback();
            $status = false;
            $message = $e->getMessage();
        }
        return response(["status" => $status, "message" => $message]);
    }


    public function edit($id)
    {
        $combination = Combination::with('combination_detail', 'orders')->find($id);

        if (!$combination) {
            return back();
        }

        // Edit only before approval.
        if ((int) ($combination->status ?? 0) !== 0 && !checkUserRoles('developer')) {
            return back()->with('info', 'Only pending combinations can be edited.');
        }

        $selected_customer_orders = self::get_customer_orders($combination->customer_id, json_decode($combination->order_id));

        $sku_names = OrderSkuName::wherein('order_id', json_decode($combination->order_id))->get();
        $machines = XmlMachine::all();
        $customers = Customer::all();
        $list_id = $combination->id;

        if (auth()->user()->hasRole('admin') || auth()->user()->hasRole('create_combination')) {
            return view('vendor.voyager.combinations.edit', compact('customers', 'list_id', 'machines', 'combination', 'selected_customer_orders', 'sku_names'));
        } else {
            return back();
        }
    }

    public function update(Request $request, $id)
    {
        if (!auth()->check() || !(auth()->user()->hasRole('admin') || auth()->user()->hasRole('create_combination'))) {
            return response(["status" => false, "message" => "You are not allowed to edit."], 403);
        }

        if (!$request->has('machine_id') || !is_array($request->machine_id)) {
            return response(["status" => false, "message" => "At least one combination form is required."], 422);
        }

        DB::beginTransaction();
        try {
            $combination = Combination::find($id);

            if (!$combination) {
                return response(["status" => false, "message" => "Combination not found"], 404);
            }

            // Edit only before approval.
            if ((int) ($combination->status ?? 0) !== 0 && !checkUserRoles('developer')) {
                return response(["status" => false, "message" => "Only pending combinations can be edited."], 422);
            }

            $previousOrderIds = array_values(array_filter((array) json_decode($combination->order_id, true)));
            $newOrderIds = array_values(array_filter((array) ($request->order_id ?? [])));

            $combination->customer_id = $request->customer_id;
            $combination->order_id = json_encode($newOrderIds);
            $combination->date = date("Y-m-d");
            $combination->job_card_type = $request->job_card_type ?? $combination->job_card_type;
            $combination->save();

            // Keep us_customer_order.combination_id in sync with selected orders.
            $removedOrderIds = array_diff($previousOrderIds, $newOrderIds);
            $addedOrderIds = array_diff($newOrderIds, $previousOrderIds);
            if (!empty($removedOrderIds)) {
                UsCustomerOrder::whereIn('id', $removedOrderIds)->update(['combination_id' => null]);
            }
            if (!empty($addedOrderIds)) {
                UsCustomerOrder::whereIn('id', $addedOrderIds)->update(['combination_id' => $combination->id]);
            }

            $submittedDetailIds = array_values(array_filter(array_map('intval', (array) ($request->combination_detail_ids ?? []))));
            $existingDetailIds = CombinationDetail::where('combination_id', $combination->id)->pluck('id')->toArray();
            $deleteableDetailIds = array_diff($existingDetailIds, $submittedDetailIds);
            if (!empty($deleteableDetailIds)) {
                CombinationDetailItem::whereIn('combination_detail_id', $deleteableDetailIds)->delete();
                CombinationDetail::whereIn('id', $deleteableDetailIds)->delete();
            }

            foreach ($request->machine_id as $key => $machine_id) {
                $detailId = (int) ($request->combination_detail_ids[$key] ?? 0);
                if ($detailId > 0) {
                    $combinationDetail = CombinationDetail::where('combination_id', $combination->id)
                        ->where('id', $detailId)
                        ->first();
                } else {
                    $combinationDetail = null;
                }
                if (!$combinationDetail) {
                    $combinationDetail = new CombinationDetail();
                }

                $combinationDetail->combination_id = $combination->id;
                $combinationDetail->machine_id = $machine_id;
                $combinationDetail->sheet_size_cutoff = $request->cut_off[$key];
                $combinationDetail->sheet_size_width = $request->width[$key];
                $combinationDetail->total_ups = $request->total_ups[$key];
                $combinationDetail->ups_file_link = @$request->file[$key];
                $combinationDetail->no_of_plate = @$request->no_of_plate[$key];
                $combinationDetail->remarks = @$request->remarks[$key];
                $combinationDetail->save();

                $items = $request->items[$key] ?? null;
                if (!$items || empty($items['product_id']) || !is_array($items['product_id'])) {
                    continue;
                }

                $submittedItemIds = array_values(array_filter(array_map('intval', (array) ($items['item_id'] ?? []))));
                $existingItemIds = CombinationDetailItem::where('combination_detail_id', $combinationDetail->id)->pluck('id')->toArray();
                $deleteableItemIds = array_diff($existingItemIds, $submittedItemIds);
                if (!empty($deleteableItemIds)) {
                    CombinationDetailItem::whereIn('id', $deleteableItemIds)->delete();
                }

                foreach ($items['product_id'] as $itemKey => $item_id) {
                    if ($item_id === null || $item_id === '') {
                        continue;
                    }

                    $orderSku = OrderSkuName::find($item_id);
                    $currentOrderQty = $orderSku ? $this->resolveOrderSkuLineQty($orderSku) : null;
                    $currentRequiredQty = $orderSku ? $this->resolveOrderSkuRequiredQty($orderSku) : null;

                    $itemRowId = (int) ($items['item_id'][$itemKey] ?? 0);
                    $combinationDetailItem = null;
                    if ($itemRowId > 0) {
                        $combinationDetailItem = CombinationDetailItem::where('combination_detail_id', $combinationDetail->id)
                            ->where('id', $itemRowId)
                            ->first();
                    }
                    if (!$combinationDetailItem) {
                        $combinationDetailItem = CombinationDetailItem::where('combination_detail_id', $combinationDetail->id)
                            ->where('product_id', $item_id)
                            ->first();
                    }
                    if (!$combinationDetailItem) {
                        $combinationDetailItem = new CombinationDetailItem();
                    }

                    $combinationDetailItem->product_id = $item_id;
                    $combinationDetailItem->ups = $items['ups'][$itemKey];
                    $combinationDetailItem->qty = $items['qty'][$itemKey];
                    if (Schema::hasColumn('combination_detail_items', 'order_qty') && $currentOrderQty !== null) {
                        $combinationDetailItem->order_qty = (int) $currentOrderQty;
                    }
                    if (Schema::hasColumn('combination_detail_items', 'required_qty') && $currentRequiredQty !== null) {
                        $combinationDetailItem->required_qty = (int) $currentRequiredQty;
                    }
                    $combinationDetailItem->combination_detail_id = $combinationDetail->id;
                    $combinationDetailItem->save();
                }

                // Recalculate and persist order_wise_ups (not posted by the form).
                // Map: order_id => total_ups (sum of item ups for that order within this form).
                $orderWiseUps = [];
                $detailItems = CombinationDetailItem::with('sku_name')
                    ->where('combination_detail_id', $combinationDetail->id)
                    ->get();
                foreach ($detailItems as $di) {
                    $orderId = (int) optional($di->sku_name)->order_form->order_no ?? 0;
                    if ($orderId <= 0) {
                        continue;
                    }
                    $orderWiseUps[$orderId] = ($orderWiseUps[$orderId] ?? 0) + (float) ($di->ups ?? 0);
                }
                $combinationDetail->order_wise_ups = $orderWiseUps !== [] ? json_encode($orderWiseUps) : null;
                $combinationDetail->save();
            }

            DB::commit();
            $status = true;
            $message = "Updated Successfully";
        } catch (\Exception | \Throwable $e) {
            DB::rollback();
            $status = false;
            $message = $e->getMessage();
        }

        return response(["status" => $status, "message" => $message]);
    }

    public function get_skuname(Request $request)
    {
        $order_id = explode(',', $request->order);
        $sku_name = OrderSkuName::wherein('order_id', $order_id)->get();
        return $sku_name;
    }

    public function show($id)
    {
        $combination = Combination::with(['combination_detail.dieBoard', 'combination_detail.combination_detail_item.sku_name.order_form.usOrderImg', 'orders'])->find($id);
        $countryId = $combination->orders->first() ? ($combination->orders->first()->country ?? null) : null;
        $facilityId = $combination->orders->first() ? ($combination->orders->first()->facility_id ?? null) : null;
        $dieBoards = $this->scopeDieBoardsForOrderContext(
            DieBoard::with(['dieProducts.orderSubCategory']),
            $countryId,
            $facilityId
        )->orderByDesc('id')->get();

        // Group forms by specs: sheet size + product composition
        $details = $combination->combination_detail ?? collect();
        $grouped = $details->groupBy(function ($detail) {
            return $this->getFormGroupKey($detail);
        });

        $formDieStates = $grouped->map(function ($group, $groupKey) {
            $first = $group->first();
            $formNos = $group->map(function ($d, $idx) use ($group) {
                // We need the original index. Let's find it.
                // Actually, it's better to just pass the IDs in the group.
                return $d->id;
            })->all();

            return [
                'group_key' => $groupKey,
                'combination_detail_ids' => $formNos,
                'die_choice' => $first->dieBoard ? ($first->dieBoard->die_choice ?: 'old') : 'old',
                'die_board_id' => $first->die_id,
            ];
        })->values();

        $dieBoardsForSelectByForm = $this->dieBoardsForSelectByFormPayload($id);

        return view('vendor.voyager.combinations.read', compact('combination', 'dieBoards', 'formDieStates', 'dieBoardsForSelectByForm'));
    }

    /**
     * Calculate a unique key for grouping forms that share the same die.
     */
    private function getFormGroupKey($detail): string
    {
        $sheet = (string) $detail->sheet_size_width . 'x' . (string) $detail->sheet_size_cutoff;

        $productsGrouped = [];
        foreach ($detail->combination_detail_item ?? [] as $item) {
            $order = $item->sku_name->order_form ?? null;
            if (!$order) continue;

            $dims = json_decode((string) ($order->dimension ?? '[]'), true);
            if (!is_array($dims)) $dims = [];

            $productId = (int) ($order->image ?? 0);
            $dimStr = implode('|', array_values(array_map('strval', $dims)));
            $pKey = $productId . '::' . $dimStr;

            if (!isset($productsGrouped[$pKey])) {
                $productsGrouped[$pKey] = [
                    'p' => $productId,
                    'd' => $dimStr,
                    'u' => 0,
                ];
            }
            $productsGrouped[$pKey]['u'] += (int) ($item->ups ?? 0);
        }

        $products = array_values($productsGrouped);
        usort($products, static function ($a, $b) {
            return [$a['p'], $a['d'], $a['u']] <=> [$b['p'], $b['d'], $b['u']];
        });

        $prodStr = collect($products)->map(function ($p) {
            return "{$p['p']}:{$p['d']}:{$p['u']}";
        })->implode('||');

        return $sheet . ':::' . $prodStr;
    }

    /**
     * Show printable jobcard view for a combination (includes approve/reject actions when pending).
     */
    public function show_jobcard($id)
    {
        $combination = Combination::with(['orders', 'customer', 'combination_detail.combination_detail_item.sku_name.order_form', 'combination_detail.machine'])
            ->find($id);

        if (!$combination) {
            return redirect()->back()->with('info', 'Combination not found.');
        }

        // Reuse existing PDF template as HTML for the jobcard screen.
        $data = $this->getCombinationData($id);
        $html = view('vendor.voyager.portal_customer_order.pdfs.v3.index', compact('data'))->render();
        $jobcard = [$html];

        return view('vendor.voyager.combinations.read_jobcard', compact('combination', 'jobcard'));
    }

    /**
     * Approve / reject a combination jobcard.
     * status: 0=pending, 1=approved, 2=rejected
     */
    public function jobcard_approve(Request $request, $id)
    {
        if (!checkUserRoles('admin', 'create_combination')) {
            return redirect()->back()->with('info', 'You are not allowed to approve.');
        }

        $combination = Combination::find($id);
        if (!$combination) {
            return redirect()->back()->with('info', 'Combination not found.');
        }

        // Only allow approval while pending.
        if ((int) $combination->status !== 0) {
            return redirect()->back()->with('info', 'This combination is already processed.');
        }

        $action = (string) $request->input('action', '');
        $action = strtolower(trim($action));

        if ($action === 'approve') {
            $combination->status = 1;
            // Jobcard approve comment (separate from `die` used elsewhere, e.g. updateDie).
            $approveComment = trim((string) @$request->jobcard_approve_comment);
            $combination->jobcard_approve_comment = $approveComment !== ''
                ? $approveComment
                : 'Die Recommended';
            $combination->save();

            return redirect('admin/combinations')->with('info', 'Combination approved successfully.');
        }

        // Reject flow (Reject modal submits with action=Submit in the blade).
        $reason = trim((string) $request->input('reason', ''));
        if ($reason === '') {
            return redirect()->back()->with('info', 'Rejection reason is required.');
        }

        $combination->status = 2;
        $combination->save();

        return redirect('admin/combinations')->with('info', 'Combination rejected successfully.');
    }

    /**
     * Backward-compat alias (route exists in web.php).
     */
    public function viewjobcard($id)
    {
        return $this->show_jobcard($id);
    }


    public function get_customer_orders($id, $jobCardType)
    {
        //  $all_id = CombinationOrder::pluck('order_id')->toArray();

        $orders = DB::table('us_customer_order')
            ->leftJoin('us_customer_order_details', 'us_customer_order.id', '=', 'us_customer_order_details.us_customer_order_id')
            ->select(DB::raw("CONCAT(LPAD(us_customer_order.ref_order_id, 5, 0), DATE_FORMAT(us_customer_order.job_date, '-%Y-%m')) AS formatted_order_ref"), 'us_customer_order.id', 'us_customer_order_details.job_name')
            ->where("customer_id", $id);
//            ->where("new_status", 3);
        if ($jobCardType === "biotech") {
            $orders = $orders->where("country", 1);
        }

        return $orders->where('us_customer_order.created_at', '>', '2024-02-01 00:00:00')
            //->whereNotIn('us_customer_order.id', $all_id)
            ->get();
    }


    public function createCombination($order_id)
    {
        if (!checkUserRoles('admin', 'create_combination', 'developer')) {
            return response()->json(['status' => 'error', 'message' => 'You are not allowed to create combination.'], 403);
        }

        $uscustomerorder = UsCustomerOrder::find($order_id);
        if (!$uscustomerorder) {
            return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
        }

        // Only Folding Carton orders can create combinations from QC flow.
        $uscustomerorder->loadMissing('queryDetail');
        $detailType = (int) optional($uscustomerorder->queryDetail)->type;
        if ($detailType !== 1) {
            return response()->json(['status' => 'error', 'message' => 'Only Folding Carton orders can create combination.'], 422);
        }

        if (!empty($uscustomerorder->combination_id)) {
            return response()->json(['status' => 'error', 'message' => 'Combination already exists for this order.'], 422);
        }

        if (!$uscustomerorder->invoice) {
            return response()->json(['status' => 'error', 'message' => 'Invoice not found for this order'], 422);
        }
        if (!$uscustomerorder->shareApprove) {
            return response()->json(['status' => 'error', 'message' => 'Share approve record not found for this order'], 422);
        }

        $current_order_detail = $uscustomerorder->invoice->estimate_detail
            ->where('id', $uscustomerorder->shareApprove->detail_id)
            ->first();
        if (!$current_order_detail) {
            return response()->json(['status' => 'error', 'message' => 'Could not resolve estimate detail for this order'], 422);
        }

        try {
            $combinationId = DB::transaction(function () use ($uscustomerorder, $current_order_detail) {
                $plan_name = $current_order_detail->plan_name;
                $isGang = strpos($plan_name, 'gang') !== false;
                $invoicePlan = \App\InvoicePlan::where('plan_method', $current_order_detail->plan_name)
                    ->where('tier', $current_order_detail->selectedtier)
                    ->where('invoice_id', $uscustomerorder->invoice->id)
                    ->first();
                $layouts = $invoicePlan ? $invoicePlan->layouts : collect([]);

                $combination = new Combination();
                $combination->customer_id = $uscustomerorder->customer_id;
                if ($isGang) {
                    $orderid = [];
                    foreach ($uscustomerorder->invoice->estimate_detail as $singledetail) {
                        if (isset($singledetail->order) && $singledetail->order->image != 166) {
                            $orderid[] = $singledetail->order->id;
                        }
                    }
                } else {
                    $orderid = [$uscustomerorder->id];
                }
                $combination->order_id = json_encode($orderid);
                $combination->job_card_type = 'others';
                $combination->date = date('Y-m-d');
                $combination->save();

                foreach ($orderid as $oid) {
                    $order = UsCustomerOrder::find($oid);
                    $order->combination_id = $combination->id;
                    $order->save();
                    // $combinationOrder = new CombinationOrder();
                    // $combinationOrder->order_id = $oid;
                    // $combinationOrder->combination_id = $combination->id;
                    // $combinationOrder->save();
                }

                $moldOrderNos = UsCustomerOrder::where('inv_no', $uscustomerorder->inv_no)->where('image', 166)->pluck('order_no')->toArray();
                $impBase = ImpUrl::orderBy('sort_order', 'asc')->first();

                foreach ($layouts as $layout) {
                    $placedObjects = $layout->placedObjects->filter(function ($item) use ($moldOrderNos) {
                        return in_array($item->order_no, $moldOrderNos);
                    });
                    if ($placedObjects->count() > 0) {
                        continue;
                    }
                    if (!$isGang && $layout->placedObjects->where('order_no', $current_order_detail->order_no)->count() == 0) {
                        continue;
                    }
                    $combinationDetail = new CombinationDetail();
                    $combinationDetail->combination_id = $combination->id;
                    $combinationDetail->machine_id = $layout->main_project->machine_id;
                    $cutSheetSize = $layout->CutSheetSize;
                    $sizeParts = explode(' ', $cutSheetSize);
                    $combinationDetail->sheet_size_width = $sizeParts[0] ?? null;
                    $combinationDetail->sheet_size_cutoff = $sizeParts[1] ?? null;
                    $combinationDetail->total_ups = $layout->placedObjects->sum('Ups');
                    $combinationDetail->ups_file_link = $this->resolveCombinationUpsFileLink($layout, $combination->id, $impBase);
                    $combinationDetail->no_of_plate = 1;
                    $combinationDetail->remarks = null;
                    $combinationDetail->save();

                    $orderWiseUps = [];

                    // One order line can appear as multiple placed objects; scale against total Required for that SKU on this layout.
                    $requiredSumByOrderSkuId = $layout->placedObjects
                        ->filter(function ($po) {
                            return $po->order_sku_id !== null;
                        })
                        ->groupBy('order_sku_id')
                        ->map(function ($group) {
                            return (int) max(0, (int) round((float) $group->sum('RequiredCopies')));
                        });

                    $detailLines = [];
                    foreach ($layout->placedObjects as $singleplaceobject) {
                        $orderWiseUps[$singleplaceobject->order_no] = ($orderWiseUps[$singleplaceobject->order_no] ?? 0) + $singleplaceobject->Ups;
                        if ($singleplaceobject->order_sku_id === null) {
                            throw new \RuntimeException('Layout item is missing order_sku_id; cannot create combination line.');
                        }
                        $orderSKuName = OrderSkuName::find($singleplaceobject->order_sku_id);
                        if (!$orderSKuName) {
                            throw new \RuntimeException('Order SKU not found for order_sku_id: ' . $singleplaceobject->order_sku_id);
                        }
                        // Layout XML keeps Produced/Required from plan time; order line qty can change later (see resolveOrderSkuLineQty).
                        $currentOrderQty = $this->resolveOrderSkuLineQty($orderSKuName);
                        $producedBase = (int) max(0, (int) round((float) ($singleplaceobject->ProducedCopies ?? 0)));
                        $requiredBase = (int) max(0, (int) round((float) ($singleplaceobject->RequiredCopies ?? 0)));
                        $denom = (int) ($requiredSumByOrderSkuId->get($singleplaceobject->order_sku_id) ?? 0);
                        if ($denom <= 0) {
                            $denom = $requiredBase;
                        }
                        if ($denom > 0 && $currentOrderQty >= 0) {
                            $scaledProduced = (int) max(0, (int) round($producedBase * $currentOrderQty / $denom));
                            $scaledRequired = (int) max(0, (int) round($requiredBase * $currentOrderQty / $denom));
                        } else {
                            $scaledProduced = $producedBase;
                            $scaledRequired = $requiredBase;
                        }

                        $detailLines[] = [
                            'singleplaceobject' => $singleplaceobject,
                            'scaledProduced' => $scaledProduced,
                            'scaledRequired' => $scaledRequired,
                            'currentOrderQty' => $currentOrderQty,
                        ];
                    }

                    // One physical layout run: every line uses the same sheet count (qty/ups equal for all items in this detail).
                    $layoutSheetCount = 0;
                    foreach ($detailLines as $line) {
                        $ups = (float) ($line['singleplaceobject']->Ups ?? 0);
                        if ($ups > 0) {
                            $layoutSheetCount = max($layoutSheetCount, (int) ceil($line['scaledProduced'] / $ups));
                        }
                    }

                    foreach ($detailLines as $line) {
                        $singleplaceobject = $line['singleplaceobject'];
                        $upsInt = (int) ($singleplaceobject->Ups ?? 0);
                        if ($upsInt > 0 && $layoutSheetCount > 0) {
                            $finalQty = (int) ($layoutSheetCount * $upsInt);
                        } else {
                            $finalQty = $line['scaledProduced'];
                        }
                        if (substr_count($singleplaceobject->ComponentName, '_') >= 2) {
                            continue;
                        }
                        $combinationDetailItem = new CombinationDetailItem();
                        $combinationDetailItem->product_id = $singleplaceobject->order_sku_id;
                        $combinationDetailItem->ups = $singleplaceobject->Ups;
                        $combinationDetailItem->qty = $finalQty;
                        $combinationDetailItem->required_qty = $line['scaledRequired'];
                        $combinationDetailItem->order_qty = $line['currentOrderQty'];
                        $combinationDetailItem->combination_detail_id = $combinationDetail->id;
                        $combinationDetailItem->save();
                    }
                    $combinationDetail->order_wise_ups = json_encode($orderWiseUps);
                    $combinationDetail->save();
                }

                foreach ($combination->combination_detail as $detail) {
                    if($detail->combination_detail_item->count() == 0) {
                        $detail->delete();
                    }
                }



                return $combination->id;
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Combination created successfully.',
                'combination_id' => $combinationId,
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => config('app.debug') ? $e->getMessage() : 'Failed to create combination. Please try again or contact support.',
            ], 500);
        }
    }

    /**
     * Remove a combination and related rows (details, detail items, combination_orders, order links).
     */
    public function destroy($id)
    {
        $combination = Combination::find($id);
        if (!$combination) {
            return response()->json([
                'status' => 'error',
                'message' => 'Combination not found.',
            ], 404);
        }

        if ((int) ($combination->status ?? 0) !== 0 && !checkUserRoles('developer')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Only pending combinations can be deleted.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($combination, $id) {
                $orderIds = array_values(array_filter((array) json_decode($combination->order_id, true)));
                if (!empty($orderIds)) {
                    UsCustomerOrder::whereIn('id', $orderIds)->update(['combination_id' => null]);
                }
                UsCustomerOrder::where('combination_id', $id)->update(['combination_id' => null]);

                // Soft delete the combination (keep historical rows).
                $combination->delete();
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Combination deleted successfully.',
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => config('app.debug') ? $e->getMessage() : 'Failed to delete combination.',
            ], 500);
        }
    }

    public function viewPdf(Request $request, $id)
    {
        $data = $this->getCombinationData($id);

        if ($request->isMethod('post') || $request->expectsJson()) {
            return response()->json($data);
        }

        if ($request->get('view') == 1) {
            return view('vendor.voyager.portal_customer_order.pdfs.v3.index', compact('data'));
        }

        $order_ref = $data["order_no"];
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('vendor.voyager.portal_customer_order.pdfs.v3.index', compact('data'));
        $pdf->getDomPDF()->set_option('isHtml5ParserEnabled', true);
        $pdf->getDomPDF()->set_option('isRemoteEnabled', true);
        $fileName = $order_ref . ".pdf";
        return $pdf->stream($fileName);
    }

    public function makeCombinationPdf(Request $request, $id)
    {
        $combination = Combination::where("production_flow_system_id", $id)->first();

        if (empty($combination)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Combination not found',
            ], 404);
        }


        $data = $this->getCombinationData($combination->id);

        if ($request->isMethod('post') || $request->expectsJson()) {
            return response()->json($data);
        }

        if ($request->get('view') == 1) {
            return view('vendor.voyager.portal_customer_order.pdfs.v3.index', compact('data'));
        }

        $order_ref = $data["order_no"];
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('vendor.voyager.portal_customer_order.pdfs.v3.index', compact('data'));
        $pdf->getDomPDF()->set_option('isHtml5ParserEnabled', true);
        $pdf->getDomPDF()->set_option('isRemoteEnabled', true);
        $fileName = $order_ref . ".pdf";
        return $pdf->stream($fileName);
    }
    public function makeOrderPdf(Request $request, $id)
    {
        $orderForm = UsCustomerOrder::where("production_flow_system_id", $id)->first();

        if (empty($orderForm)) {
            return response()->json([
                'status' => 'error',
                'message' => 'OrderForm not found',
            ], 404);
        }
        $resposne = makeOrderFormData($orderForm->id);
        if ($resposne["status"] == "error") {
            return response()->json([
                'status' => 'error',
                'message' => $resposne['message'],
            ], 500);
        }
        $data = $resposne["data"];
        $orderRef = $orderForm->order_ref;

        // return view('vendor.voyager.portal_customer_order.pdfs.v4.index', compact('data'));
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('vendor.voyager.portal_customer_order.pdfs.v4.index', compact('data'));
        $pdf->getDomPDF()->set_option('isHtml5ParserEnabled', true);
        $pdf->getDomPDF()->set_option('isRemoteEnabled', true);
        $pdf_name = "OrderForm_$orderRef.pdf";
        return $pdf->stream($pdf_name);
    }

    public function combination($id)
    {
        $data = $this->getCombinationData($id);
        $return_data = [
            'status' => 'success',
            'data' => $data,
        ];
        if (@$_REQUEST['view'] == "html") {
            $return_data['html'] = view('vendor.voyager.portal_customer_order.pdfs.v3.index', compact('data'))->render();
        }
        return response()->json($return_data);
    }

    public function getPdfData($id)
    {
        $data = $this->getCombinationData($id);
        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }



    public function getCombinationData($id)
    {
        $combination = Combination::with("orders", "combination_detail", "customer")->find($id);
        $firstOrder = $combination->orders->first();
        $order_no = $firstOrder->order_ref;
        $order_date = $firstOrder->job_date;
        $sale_rep = $firstOrder->sale_represent->name;
        $customer = $firstOrder->customer->company_name;
        $isGang = $combination->orders->count() > 1;
        $category = ["name" => "Boxes", "image" => url('img/img/box1.jpg')];
        $products = $first = $glass = $bossing = $cut = $pasting = $extra_finishes = $previousRefs = $forms = $special_requirement = [];
        $orderWiseMaterials = [];

        $businessCompany = BusinessCompany::where('id', $firstOrder->customer->company_id)->first();
        $companyInfo = ["name" => $businessCompany->domain, "logo" => url('storage/' . $businessCompany->logo)];

        foreach ($combination->orders as $order) {
            $order_detail = $order->inv_detail->MainRfqQueryDetail;
            $image = url('storage/' . str_replace(' ', '%20', $order->usOrderImg->name));
            $name = $order->usOrderImg->img_name;
            $isNfc = strpos($order->cut, 'Nfc Embedded') !== false || @$order->image == 180;
            $source_file = url('generate-pdf-link') . '?token=' . $this->generateLongSafeToken($order->pdf_id);
            $dimension_keys = json_decode(@$order->usOrderImg->dimension_name);
            $dimension_values = json_decode($order->dimension);
            $dimensions = [];
            foreach ($dimension_keys as $__key => $dimension_key) {
                $dimensions[$dimension_key] = $dimension_values[$__key];
            }
            // dd($dimensions);
            $project_name = $order_detail->job_name;
            $no_of_sku = $order_detail->no_of_qty;
            $production_qty = array_sum(json_decode($order->sku_qty, true));
            $required_qty = array_sum(json_decode($order->customer_qty, true));

            $products[] = [
                "product_id" => (string)$order->image,
                "product_name" => $name,
                "product_image" => $image,
                "required_qty" => $required_qty,
                "isNfc" => $isNfc,
                "source_file" => $source_file,
                "dimensions" => $dimensions,
                "project_name" => $project_name,
                "no_of_sku" => $no_of_sku,
                "production_qty" => $production_qty,
                "order_no" => $order->order_no,
            ];

            $first = array_merge($first, json_decode($order_detail->first) ?? []);
            $glass = array_merge($glass, json_decode($order_detail->glass) ?? []);
            $bossing = array_merge($bossing, json_decode($order_detail->bossing) ?? []);
            $cut = array_merge($cut, json_decode($order_detail->cut) ?? []);
            $pasting = array_merge($pasting, json_decode($order_detail->pasting) ?? []);
            $extra_finishes = array_merge($extra_finishes, json_decode($order_detail->extra_finishes) ?? []);

            if (@$order_detail->previous_order_ref) {
                $previousRefs[] = @$order_detail->previous_order_ref;
            }

            if (@$order->special_requirement) {
                $special_requirement[] = @$order_detail->special_requirement;
            }
            $orderWiseMaterials[$order->id] = $order_detail->material->product_name;
        }
        $material = implode(', ', array_values(array_unique($orderWiseMaterials)));

        $colors = array_unique($first);
        $finishes = array_unique($glass);
        $standard_process = array_unique($pasting);
        $extra_finishes = array_unique(array_merge($cut, $bossing, $extra_finishes));


        foreach ($combination->combination_detail as $key => $detail) {
            if($detail->id == 61){
            }
            $sheets = round($detail->combination_detail_item[0]->qty / $detail->combination_detail_item[0]->ups);
            $size = implode(' x ', [$detail->sheet_size_width . 'mm', $detail->sheet_size_cutoff . 'mm']);
            $no_of_ups = $detail->total_ups;
            $items = [];
            $layoutMaterial = null;
            foreach ($detail->combination_detail_item as $item) {
                if (!$layoutMaterial) {
                    $layoutMaterial = $orderWiseMaterials[$item->sku_name->order_id];
                }
                $items[] = [
                    "id" => ($item->sku_name->order_form->order_no ?? $item->sku_name->order_no) . '_' . $item->sku_name->id,
                    "name" => $item->sku_name->name,
                    "ups" => $item->ups,
                    "required_qty" => $item->required_qty,
                    "output_qty" => (string)$item->qty,
                ];
            }
            $layout_preview = $detail->ups_file_link;
            $forms[] = [
                "form" => $key + 1,
                "size" => $size,
                "material" => $layoutMaterial,
                "no_of_ups" => $no_of_ups,
                "sheets" => $sheets,
                "items" => $items,
                "layout_preview" => $layout_preview,
                "order_wise_ups" => json_decode($detail->order_wise_ups, true),
            ];
        }
        //        dd($forms);

        $dieParts = [];
        $dieBase = trim((string) ($combination->die ?? ''));
        if ($dieBase !== '') {
            $dieParts[] = $dieBase;
        }
            $approveComment = trim((string) ($combination->jobcard_approve_comment ?? ''));
            if ($approveComment !== '') {
                $dieParts[] = $approveComment;
            }
        $die = implode("\n", $dieParts);

        return [
            "company" => $companyInfo,
            "combination_ref" => $combination->combination_ref,
            "order_no" => $order_no,
            "order_date" => $order_date,
            "sale_rep" => $sale_rep,
            "customer" => $customer,
            "isGang" => $isGang,
            "category" => $category,
            "products" => $products,
            "previousRefs" => $previousRefs,
            "colors" => $colors,
            "finishes" => $finishes,
            "standard_process" => $standard_process,
            "extra_finishes" => $extra_finishes,
            "material" => $material,
            "forms" => $forms,
            "die" => $die,
            "special_requirement" => implode("\n", $special_requirement),
        ];
    }

    public function updateDie($id, Request $request)
    {
        $combination = Combination::find($id);
        if (!$combination) {
            return response()->json([
                'status' => 'error',
                'message' => 'Combination not found.',
            ], 404);
        }

        if (!empty($combination->colorwing_id) || !empty($combination->production_flow_system_id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot modify die board of a combination already sent to production.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'die' => ['nullable', 'string', 'max:65535'],
            'die_board_id' => ['nullable', 'integer', 'exists:die_boards,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first('die') ?: 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $validated = $validator->validated();
            $dieBoardId = isset($validated['die_board_id']) ? (int) $validated['die_board_id'] : null;
            $dieText = $validated['die'] ?? null;


            if ($dieBoardId) {
                $dieBoard = DieBoard::find($dieBoardId);
                if ($dieBoard) {
                    if ((int)$dieBoard->status !== 1) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Selected die board is not active.',
                        ], 422);
                    }
                    $dieText = trim((string) $dieBoard->name);
                }
            }

            $combination->die = $dieText;
            $combination->save();
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => config('app.debug') ? $e->getMessage() : 'Could not update die.',
            ], 500);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Die updated successfully.',
            'die' => $combination->die,
            'die_board_id' => Schema::hasColumn('combinations', 'die_board_id') ? $combination->die_board_id : null,
        ]);
    }

    public function updateDieForForm($id, Request $request)
    {
        $combination = Combination::with(['combination_detail', 'orders.customer'])->find($id);
        if (!$combination) {
            return response()->json([
                'status' => 'error',
                'message' => 'Combination not found.',
            ], 404);
        }

        if (!empty($combination->colorwing_id) || !empty($combination->production_flow_system_id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot modify die board of a combination already sent to production.',
            ], 422);
        }

        $countryId = $combination->orders->first() ? ($combination->orders->first()->country ?? null) : null;
        $facilityId = $combination->orders->first() ? ($combination->orders->first()->facility_id ?? null) : null;

        $validator = Validator::make($request->all(), [
            'combination_detail_id' => ['required', 'integer'],
            'die_choice' => ['required', 'in:old,new'],
            'die_board_id' => ['nullable', 'integer', 'exists:die_boards,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first() ?: 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $targetDetail = $combination->combination_detail->firstWhere('id', (int) $validated['combination_detail_id']);
        if (!$targetDetail) {
            return response()->json([
                'status' => 'error',
                'message' => 'Form not found in this combination.',
            ], 404);
        }

        // Find all forms in this combination that share the same specs (should be updated together)
        $targetKey = $this->getFormGroupKey($targetDetail);
        $relatedDetails = $combination->combination_detail->filter(function ($d) use ($targetKey) {
            return $this->getFormGroupKey($d) === $targetKey;
        });

        $formProductsGrouped = [];
        foreach (($targetDetail->combination_detail_item ?? collect()) as $item) {
            $order = $item->sku_name->order_form ?? null;
            if (!$order) {
                continue;
            }

            $dims = json_decode((string) ($order->dimension ?? '[]'), true);
            if (!is_array($dims)) {
                $dims = [];
            }

            $productId = (int) ($order->image ?? 0);
            $dimKey = implode('|', array_values(array_map('strval', $dims)));
            $pKey = $productId . '::' . $dimKey;

            if (!isset($formProductsGrouped[$pKey])) {
                $formProductsGrouped[$pKey] = [
                    'product_id' => $productId,
                    'dimensions' => array_values(array_map('strval', $dims)),
                    'ups' => 0,
                ];
            }
            $formProductsGrouped[$pKey]['ups'] += (float) ($item->ups ?? 0);
        }
        $formProducts = array_values($formProductsGrouped);

        if ($formProducts === []) {
            return response()->json([
                'status' => 'error',
                'message' => 'No form items found to match die board compatibility.',
            ], 422);
        }

        $sheetLength = $targetDetail->sheet_size_width;
        $sheetWidth = $targetDetail->sheet_size_cutoff;
        if ($sheetLength === null || $sheetWidth === null || $sheetLength === '' || $sheetWidth === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Sheet size is missing for this form.',
            ], 422);
        }

        $normalizeUps = static function ($value): string {
            $num = is_numeric($value) ? (float) $value : 0.0;
            $str = rtrim(rtrim(number_format($num, 6, '.', ''), '0'), '.');

            return $str === '' ? '0' : $str;
        };

        $normalizeRows = static function (array $rows) use ($normalizeUps): array {
            $normalized = [];
            foreach ($rows as $r) {
                $normalized[] = [
                    'product_id' => (int) ($r['product_id'] ?? 0),
                    'dimensions' => array_values(array_map('strval', is_array($r['dimensions'] ?? null) ? $r['dimensions'] : [])),
                    'ups' => $normalizeUps($r['ups'] ?? 0),
                ];
            }
            usort($normalized, static function ($a, $b) {
                return [$a['product_id'], implode('|', $a['dimensions']), $a['ups']]
                    <=> [$b['product_id'], implode('|', $b['dimensions']), $b['ups']];
            });
            return $normalized;
        };

        $targetDieBoard = null;
        $candidateRows = $normalizeRows($formProducts);

        // Find ALL active compatible die boards first
        $candidates = $this->scopeDieBoardsForOrderContext(
            DieBoard::with('dieProducts')
                ->where('sheet_length', $sheetLength)
                ->where('sheet_width', $sheetWidth)
                ->where('status', 1),
            $countryId,
            $facilityId
        )->orderByDesc('id')->get();

        $matchingNewDie = null;
        $matchingOldDie = null;

        foreach ($candidates as $candidate) {
            $rows = [];
            foreach (($candidate->dieProducts ?? collect()) as $dp) {
                $dims = $dp->dimensions;
                if (is_string($dims)) {
                    $decoded = json_decode($dims, true);
                    $dims = is_array($decoded) ? $decoded : [];
                }
                $rows[] = [
                    'product_id' => (int) $dp->product_id,
                    'dimensions' => is_array($dims) ? $dims : [],
                    'ups' => $dp->ups,
                ];
            }
            if ($normalizeRows($rows) === $candidateRows) {
                if ($candidate->die_choice === 'new') {
                    $matchingNewDie = $candidate;
                } else {
                    $matchingOldDie = $candidate;
                }
            }
        }

        if (($validated['die_choice'] ?? '') === 'new') {
            if ($matchingNewDie) {
                $targetDieBoard = $matchingNewDie;
            } else {
                $targetDieBoard = new DieBoard();
                $targetDieBoard->name = 'New die — Group ' . $targetKey . ' — ' . count($formProducts) . ' product';
                $targetDieBoard->image = $targetDetail->ups_file_link;
                $targetDieBoard->sheet_length = $sheetLength;
                $targetDieBoard->sheet_width = $sheetWidth;
                $targetDieBoard->country_id = $countryId;
                $targetDieBoard->facility_id = $facilityId;
                $targetDieBoard->status = 1;
                $targetDieBoard->die_choice = 'new';
                $targetDieBoard->save();

                foreach ($formProducts as $row) {
                    $targetDieBoard->dieProducts()->create($row);
                }
            }
        } else {
            $dieBoardId = isset($validated['die_board_id']) ? (int) $validated['die_board_id'] : 0;
            if ($dieBoardId < 1) {
                if ($matchingOldDie) {
                    $targetDieBoard = $matchingOldDie;
                } else {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'No compatible old die board found. Please select one.',
                    ], 422);
                }
            } else {
                $targetDieBoard = DieBoard::with('dieProducts')->find($dieBoardId);
                if (!$targetDieBoard) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Die board not found.',
                    ], 422);
                }

                if ((int)$targetDieBoard->status !== 1) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Selected die board is not active.',
                    ], 422);
                }

                if ($countryId !== null && $targetDieBoard->country_id !== null && (int) $targetDieBoard->country_id !== (int) $countryId) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Selected die board belongs to another country.',
                    ], 422);
                }

                if ($facilityId !== null && $targetDieBoard->facility_id !== null && (int) $targetDieBoard->facility_id !== (int) $facilityId) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Selected die board belongs to another facility.',
                    ], 422);
                }

                if ($targetDieBoard->sheet_length != $sheetLength || $targetDieBoard->sheet_width != $sheetWidth) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Selected die board sheet size mismatch.',
                    ], 422);
                }

                $dieRows = [];
                foreach (($targetDieBoard->dieProducts ?? collect()) as $dp) {
                    $dpDims = $dp->dimensions;
                    if (is_string($dpDims)) {
                        $decoded = json_decode($dpDims, true);
                        $dpDims = is_array($decoded) ? $decoded : [];
                    }
                    $dieRows[] = [
                        'product_id' => (int) $dp->product_id,
                        'dimensions' => array_values(array_map('strval', is_array($dpDims) ? $dpDims : [])),
                        'ups' => $dp->ups,
                    ];
                }

                if ($normalizeRows($dieRows) !== $normalizeRows($formProducts)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Selected die board products or dimensions mismatch.',
                    ], 422);
                }
            }
        }

        // Apply to all forms in the same group
        foreach ($relatedDetails as $detail) {
            $detail->die_id = $targetDieBoard ? (int) $targetDieBoard->id : null;
            $detail->save();
        }

        // Keep combination-level die names in sync.
        $allDieIds = CombinationDetail::query()
            ->where('combination_id', (int) $id)
            ->whereNotNull('die_id')
            ->pluck('die_id')
            ->map(static function ($v) {
                return (int) $v;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
        if ($allDieIds === [] && Schema::hasColumn('combination_details', 'die_board_id')) {
            $allDieIds = CombinationDetail::query()
                ->where('combination_id', (int) $id)
                ->whereNotNull('die_board_id')
                ->pluck('die_board_id')
                ->map(static function ($v) {
                    return (int) $v;
                })
                ->filter()
                ->unique()
                ->values()
                ->all();
        }
        $dieNames = $allDieIds !== []
            ? DieBoard::whereIn('id', $allDieIds)->pluck('name')->filter()->map(static function ($v) {
                return trim((string) $v);
            })->filter()->unique()->values()->all()
            : [];
        $combination->die = $dieNames !== [] ? implode(', ', $dieNames) : null;
        $combination->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Form group die option updated successfully.',
            'data' => [
                'combination_detail_id' => (int) $targetDetail->id,
                'affected_form_ids' => $relatedDetails->pluck('id')->all(),
                'die_choice' => $targetDieBoard ? ($targetDieBoard->die_choice ?: 'old') : 'old',
                'die_board_id' => $targetDetail->die_id,
            ],
        ]);
    }
    public function sendOrderToColorwing($id, Request $request)
    {
        $internal = (bool) $request->attributes->get('colorwing_internal');
        if (!$internal && !checkUserRoles('create_combination', 'developer', 'admin')) {
            return response()->json([
                "status" => "error",
                "message" => "Only combination controller or developer can send to Color Wing Folding.",
            ], 403);
        }

        $order = UsCustomerOrder::with([
            'sale_represent',
            'shipment_address',
            'shareApprove',
            'sku_name_all_with_select',
            'customer',
            'facility',
            'order_takingDetail.invoice_detail',
            'inv_detail',
        ])->find($id);

        if (!$order) {
            return response()->json([
                "status" => "error",
                "message" => "Order not found",
            ], 404);
        }

        if (!empty($order->color_wing_order_id)) {
            return response()->json([
                "status" => "error",
                "message" => "This order is already sent to Color Wing.",
                "data" => ["order_id" => $order->color_wing_order_id],
            ], 422);
        }

        $facilityId = (int) $order->facility_id;
        if ($facilityId === 3) {
            $company = 'colorwing';
        } elseif ($facilityId === 4) {
            $company = 'westcott';
        } else {
            return response()->json([
                "status" => "error",
                "message" => "Only Colorwing (facility 3) or Westcott (facility 4) orders can be sent with this action.",
            ], 422);
        }

        $ordersData = [];
        $categories = DB::table("file_types")->get()->keyBy('id');

        $saleRep = $order->sale_represent;
        if (!$saleRep) {
            return response()->json(["status" => "error", "message" => "Sale Rep Not Found"], 422);
        }

        $orderTakingDetail = optional(optional($order->order_takingDetail)->first())->invoice_detail;
        if (!$orderTakingDetail || empty($orderTakingDetail->json)) {
            return response()->json(["status" => "error", "message" => "Order detail JSON not found"], 422);
        }

        $order_talking_detail = json_decode($orderTakingDetail->json);
        if (!$order_talking_detail) {
            return response()->json(["status" => "error", "message" => "Invalid order detail JSON"], 422);
        }

        weight_calculate_single_detail($order_talking_detail);
        $weight = $order_talking_detail->weight;
        $fileType = $order_talking_detail->type;
        $fileType = $fileType == 1 ? 2 : ($fileType == 2 ? 1 : $fileType);
        if ($fileType != 2) {
            return response()->json(["status" => "error", "message" => "Order not sent, because in-valid file type"], 422);
        }
        $material = DB::table("us_order_materials")->where("id", $order_talking_detail->board_id)->first();
        if (!$material || !$material->color_wing_ref_id) {
            return response()->json(["status" => "error", "message" => "Order not sent, Material Is In-Valid"], 422);
        }
        $category = $categories[$fileType] ?? null;
        if (!$category || empty($category->color_wing_ref_id)) {
            return response()->json(["status" => "error", "message" => "Category Not Found"], 422);
        }
        $subCategory = $order_talking_detail->us_orderdel_img ?? null;
        if (!$subCategory || !property_exists($subCategory, "color_wing_ref_id") || !$subCategory->color_wing_ref_id) {
            $subCategory = DB::table("us_customer_order_img")->where("id", $order_talking_detail->image)->first();
        }
        $subCategoryId = is_object($subCategory) ? ($subCategory->color_wing_ref_id ?? null) : null;
        if (!$subCategoryId) {
            return response()->json(["status" => "error", "message" => "Sub Category Not Found"], 422);
        }
        $area = $order_talking_detail->area;
        $dimensions = $order_talking_detail->dimensions_as_array ?? [];
        $dimensionsArr = [];
        foreach ($dimensions as $dimension) {
            $dimensionsArr[$dimension->name] = $dimension->inch;
        }
        $first = json_decode($order_talking_detail->first ?? '[]', true) ?: [];
        $extra_finishes = json_decode($order_talking_detail->extra_finishes ?? '[]', true) ?: [];
        $glass = json_decode($order_talking_detail->glass ?? '[]', true) ?: [];
        $pasting = json_decode($order_talking_detail->pasting ?? '[]', true) ?: [];
        $zipper = [$order_talking_detail->zipper ?? null];
        $hangHole = "Hang Hole ";
        $hangHole .= (int) ($order_talking_detail->hanghole ?? 0) ? "Yes" : "No";
        if (@$order_talking_detail->hanghole == 1) {
            $hangHole = [$hangHole, $order_talking_detail->hole];
        } else {
            $hangHole = [$hangHole];
        }
        $tearNotch = "Tear Notch ";
        $tearNotch .= (int) ($order_talking_detail->tear_notch ?? 0) ? "Yes" : "No";
        $tearNotch = [$tearNotch];
        $all_finishes = array_merge($first, $extra_finishes, $glass, $pasting, $zipper, $hangHole, $tearNotch);
        $finishing = FinishingOption::where("file_type", $fileType)->where("status_active", 1)->whereIn('name', $all_finishes)->get();
        $finishingIdsWithNames = $finishing->pluck("color_wing_ref_id", "name")->toArray();
        $valuable_finishes = property_exists($order_talking_detail, "valuable_finishes") && is_object($order_talking_detail->valuable_finishes)
            ? get_object_vars($order_talking_detail->valuable_finishes)
            : [];

        $products = [];
        foreach ($finishingIdsWithNames as $finishName => $colorWingId) {
            if ($colorWingId == null || $colorWingId == 0 || $colorWingId == "") {
                return response()->json(["status" => "error", "message" => "$finishName Not Sync With Color Wing"], 422);
            }
            $product = ["id" => $colorWingId];
            if (array_key_exists($finishName, $valuable_finishes)) {
                $product["value"] = $valuable_finishes[$finishName];
            }
            $products[] = $product;
        }

        $orderShipment = $order->shipment_address;
        if (!$orderShipment) {
            return response()->json(["status" => "error", "message" => "Shipment address not found"], 422);
        }
        $shipmentAddress = $orderShipment->address;
        if (!$shipmentAddress) {
            $shipmentAddress = $orderShipment->street . ", " . $orderShipment->city . ", " . $orderShipment->state . ", " . $orderShipment->zipcode;
        }

        if (!$order->shareApprove) {
            return response()->json(["status" => "error", "message" => "Artwork / share approve record not found"], 422);
        }

        $sorceFiles = json_decode($order->shareApprove->server_source_file) ?? [];
        if (!$sorceFiles) {
            $cloudSourceFile = $order->shareApprove->cloud_source_file;
            $sorceFiles = json_decode($cloudSourceFile) ?? $cloudSourceFile;
            $sorceFiles = is_array($sorceFiles) ? $sorceFiles : [$sorceFiles];
        }

        $customerQty = json_decode($order->customer_qty);
        $skus = $order->sku_name_all_with_select->toArray();
        $skus = array_map(function ($sku, $key) use ($customerQty) {
            $sku["actual_qty"] = $customerQty[$key] ?? $sku["qty"];
            unset($sku["order_id"]);
            return $sku;
        }, $skus, array_keys($skus));

        $ordersData[] = [
            "order_ref_no" => $order->ref_order_id,
            "order_ref_id" => $order->id,
            "order_date" => $order->job_date,
            "job_name" => $order_talking_detail->job_name,
            "customer_id" => 1,
            "customer_ref_id" => $order->customer_id,
            "customer_name" => optional($order->customer)->company_name,
            "ship_to" => $shipmentAddress,
            "order_category_id" => $category->color_wing_ref_id,
            "order_sub_category_id" => $subCategoryId,
            "sale_rep_name" => $saleRep->name,
            "sale_rep_id" => $saleRep->id,
            "area" => $area,
            "dimensions" => $dimensionsArr,
            "special_requirement" => $order->special_requirement,
            "skus" => $skus,
            "products" => $products,
            "design_file" => $order->shareApprove->file,
            "material_id" => $material->color_wing_ref_id,
            "source_files" => $sorceFiles,
            "order_no" => $order->order_no,
            "shipto" => $orderShipment,
            "pdf_id" => $order->pdf_id,
            "weight" => $weight,
            "company" => $company,
        ];

        $data = [
            "company" => $company,
            "orders" => $ordersData,
        ];
        $response = Http::post("https://portal.colorwing.com/api/combinations", $data);
        if ($response->failed()) {
            return response()->json([
                "status" => "error",
                "message" => "Failed to send order to Color Wing.",
                "data" => $response->body(),
            ], 500);
        }

        $responseJson = $response->json();
        // dd($responseJson);
        $colorWingId = data_get($responseJson, 'data.combination_id') ?? data_get($responseJson, 'data.order_id');

        // dd($colorWingId,$responseJson);
        if ($colorWingId) {
            $order->color_wing_order_id = $colorWingId;
            $order->save();
        }

        $successLabel = $company === 'westcott' ? 'Westcott' : 'Colorwing';

        return response()->json([
            "status" => "success",
            "message" => data_get($responseJson, 'message') ?: "Order sent to {$successLabel}.",
            "data" => [
                "order_id" => $colorWingId,
                "company" => $company,
                "raw" => $responseJson,
            ],
        ]);
    }


    public function sendCombinationToColorwing($id, Request $request)
    {
        if (!checkUserRoles('admin')) {
            return response()->json([
                "status" => "error",
                "message" => "Only admin can send to Color Wing.",
            ], 403);
        }

        $combination = Combination::with([
            "orders",
            "orders.sale_represent",
            "orders.shipment_address",
            "orders.shareApprove",
            "orders.sku_name_all_with_select",
            "orders.inv_detail",
            "combination_detail",
            "combination_detail.dieBoard.dieProducts",
            "combination_detail.combination_detail_item",
            "combination_detail.combination_detail_item.sku_name",
        ])->find($id);
        if (!$combination) {
            return response()->json([
                "status" => "error",
                "message" => "Combination not found",
            ], 404);
        }

        // Only approved combinations can be sent.
        if ((int) ($combination->status ?? 0) !== 1) {
            return response()->json([
                "status" => "error",
                "message" => "Only approved combinations can be sent to Color Wing.",
            ], 422);
        }

        if (!empty($combination->colorwing_id)) {
            return response()->json([
                "status" => "error",
                "message" => "This combination is already sent to Color Wing.",
                "data" => ["combination_id" => $combination->colorwing_id],
            ], 422);
        }

        if ($combination->orders->first()->country != 3) {
            return response()->json([
                "status" => "error",
                "message" => "Only US orders can be sent to Color Wing.",
            ], 422);
        }

        $locationErrors = $this->combinationProductionLocationErrors($combination);
        if ($locationErrors !== []) {
            return response()->json([
                'status' => 'error',
                'message' => implode(' ', $locationErrors),
            ], 422);
        }

        [$ok, $blockers] = $this->productionReadyStatus($id);
        if (!$ok) {
            $msg = $blockers !== [] ? implode(' ', $blockers) : 'Combination is not ready for production.';
            return response()->json([
                'status' => 'error',
                'message' => $msg,
            ], 422);
        }

        // Check that all assigned die boards of this combination are active
        foreach ($combination->combination_detail as $detail) {
            if ($detail->die_id) {
                if (!$detail->dieBoard) {
                    return response()->json([
                        "status" => "error",
                        "message" => "Assigned die board (ID: " . $detail->die_id . ") was not found.",
                    ], 422);
                }
                if ((int)$detail->dieBoard->status !== 1) {
                    return response()->json([
                        "status" => "error",
                        "message" => "All die boards of this combination must be active. Die board '" . $detail->dieBoard->name . "' is inactive.",
                    ], 422);
                }
            }
        }

        $ordersData = [];

        $categories = DB::table("file_types")->get()->keyBy('id');

        foreach ($combination->orders as $key => $order) {


            $order_talking_detail = $order->inv_detail->MainRfqQueryDetail;

            $saleRep = $order->sale_represent;
            if (!$saleRep) {
                return ["status" => "error", "message" => "Sale Rep Not Found"];
            }
            $order_talking_detail = json_decode($order->order_takingDetail[0]->invoice_detail->json);
            weight_calculate_single_detail($order_talking_detail);
            $weight = $order_talking_detail->weight;
            $fileType = $order_talking_detail->type;
            $fileType = $fileType == 1 ? 2 : ($fileType == 2 ? 1 : $fileType);
            if ($fileType != 2) {
                return ["status" => "error", "message" => "Order not sent, because in-valid file type"];
            }
            $material = DB::table("us_order_materials")->where("id", $order_talking_detail->board_id)->first();
            if (!$material->color_wing_ref_id) {
                return ["status" => "error", "message" => "Order not sent, Material Is In-Valid"];
            }
            $category = $categories[$fileType];
            $subCategory = $order_talking_detail->us_orderdel_img;
            if (!property_exists($subCategory, "color_wing_ref_id") || !$subCategory->color_wing_ref_id) {
                $subCategory = DB::table("us_customer_order_img")->where("id", $order_talking_detail->image)->first();
            }
            $subCategoryId = $subCategory->color_wing_ref_id;
            //            dd($subCategory);
            if (!$subCategoryId) {
                return ["status" => "error", "message" => "Sub Category Not Found"];
            }
            $area = $order_talking_detail->area;
            $dimensions = $order_talking_detail->dimensions_as_array;
            $dimensionsArr = [];
            foreach ($dimensions as $dimension) {
                $dimensionsArr[$dimension->name] = $dimension->inch;
            }
            $first = json_decode($order_talking_detail->first, true) ?: [];
            $extra_finishes = json_decode($order_talking_detail->extra_finishes, true) ?: [];
            $glass = json_decode($order_talking_detail->glass, true) ?: [];
            $pasting = json_decode($order_talking_detail->pasting, true) ?: [];
            $zipper = [$order_talking_detail->zipper];
            $hangHole = "Hang Hole ";
            $hangHole .= (int)$order_talking_detail->hanghole ? "Yes" : "No";
            if (@$order_talking_detail->hanghole == 1) {
                $hangHole = [$hangHole, $order_talking_detail->hole];
            } else {
                $hangHole = [$hangHole];
            }
            $tearNotch = "Tear Notch ";
            $tearNotch .= (int)$order_talking_detail->tear_notch ? "Yes" : "No";
            $tearNotch = [$tearNotch];
            $all_finishes = array_merge($first, $extra_finishes, $glass, $pasting, $zipper, $hangHole, $tearNotch);
            $finishing = FinishingOption::where("file_type", $fileType)->where("status_active", 1)->whereIn('name', $all_finishes)->get();
            $finishingIdsWithNames = $finishing->pluck("color_wing_ref_id", "name")->toArray();
            $valuable_finishes = property_exists($order_talking_detail, "valuable_finishes") && is_object($order_talking_detail->valuable_finishes) ? get_object_vars($order_talking_detail->valuable_finishes) : [];
            //            dd($valuable_finishes,$order_talking_detail);

            $products = [];

            foreach ($finishingIdsWithNames as $finishName => $colorWingId) {
                if ($colorWingId == null || $colorWingId == 0 || $colorWingId == "") {
                    return ["status" => "error", "message" => "$finishName Not Sync With Color Wing"];
                }
                $product = ["id" => $colorWingId];
                if (array_key_exists($finishName, $valuable_finishes)) {
                    $product["value"] = $valuable_finishes[$finishName];
                }
                $products[] = $product;
            }
            $orderShipment = $order->shipment_address;
            $shipmentAddress = $orderShipment->address;
            if (!$shipmentAddress) {
                $shipmentAddress = $orderShipment->street . ", " . $orderShipment->city . ", " . $orderShipment->state . ", " . $orderShipment->zipcode;
            }

            $sorceFiles = json_decode($order->shareApprove->server_source_file) ?? [];
            if (!$sorceFiles) {
                $cloudSourceFile = $order->shareApprove->cloud_source_file;
                $sorceFiles = json_decode($cloudSourceFile) ?? $cloudSourceFile;
                $sorceFiles = is_array($sorceFiles) ? $sorceFiles : [$sorceFiles];
            }

            $customerQty = json_decode($order->customer_qty);

            $skus = $order->sku_name_all_with_select->toArray();
            $skus = array_map(function ($sku, $key) use ($customerQty) {
                $sku["actual_qty"] = $customerQty[$key] ?? $sku["qty"];
                unset($sku["order_id"]);
                return $sku;
            }, $skus, array_keys($skus));



            $ordersData[] = [
                "order_ref_no" => $order->ref_order_id,
                "order_ref_id" => $order->id,
                "order_date" => $order->job_date,
                "job_name" => $order_talking_detail->job_name,
                "customer_id" => 1,
                "customer_ref_id" => $order->customer_id,
                "customer_name" => $order->customer->company_name,
                "ship_to" => $shipmentAddress,
                "order_category_id" => $category->color_wing_ref_id,
                "order_sub_category_id" => $subCategoryId,
                "sale_rep_name" => $saleRep->name,
                "sale_rep_id" => $saleRep->id,
                "area" => $area,
                "dimensions" => $dimensionsArr,
                "special_requirement" => $order->special_requirement,
                "skus" => $skus,
                "products" => $products,
                "design_file" => $order->shareApprove->file,
                "material_id" => $material->color_wing_ref_id,
                "source_files" => $sorceFiles,
                "order_no" => $order->order_no,
                "shipto" => $orderShipment,
                "pdf_id" => $order->pdf_id,
                "weight" => $weight,
            ];
        }

        $combinationDetails = [];
        foreach ($combination->combination_detail as $detail) {
            $sheets = round($detail->combination_detail_item[0]->qty / $detail->combination_detail_item[0]->ups);

            $dieBoardData = null;
            if ($detail->dieBoard) {
                $dieBoardData = [
                    "id" => $detail->dieBoard->id,
                    "name" => $detail->dieBoard->name,
                    "image" => $detail->dieBoard->image,
                    "sheet_length" => $detail->dieBoard->sheet_length,
                    "sheet_width" => $detail->dieBoard->sheet_width,
                    "status" => $detail->dieBoard->status,
                    "die_choice" => $detail->dieBoard->die_choice,
                    "products" => ($detail->dieBoard->dieProducts ?? collect())->map(function ($dp) {
                        return [
                            "product_id" => $dp->orderSubCategory->color_wing_ref_id,
                            "dimensions" => is_string($dp->dimensions) ? json_decode($dp->dimensions, true) : $dp->dimensions,
                            "ups" => $dp->ups,
                        ];
                    })->all(),
                ];
            }

            $combinationDetail = [
                "sheet_size_cutoff" => $detail->sheet_size_cutoff,
                "sheet_size_width" => $detail->sheet_size_width,
                "sheets" => $sheets,
                "total_ups" => $detail->total_ups,
                "ups_file_link" => $detail->ups_file_link,
                "remarks" => $detail->remarks,
                "order_wise_ups" => $detail->order_wise_ups,
                "reference_id" => $detail->id,
                "die_board" => $dieBoardData,
            ];
            $detailItems = [];
            foreach ($detail->combination_detail_item as $item) {
                $detailItems[] = [
                    "product_id" => $item->product_id,
                    "qty" => $item->qty,
                    "ups" => $item->ups,
                    "required_qty" => $item->required_qty,
                    "order_qty" => $item->order_qty,
                    "reference_id" => $item->id,
                ];
            }
            $combinationDetail["detail_items"] = $detailItems;
            $combinationDetails[] = $combinationDetail;
        }

        $data = [
            "reference_id" => $combination->id,
            "customer_id" => $combination->customer_id,
            "date" => $combination->date,
            "orders" => $ordersData,
            "combination_details" => $combinationDetails,
            'jobcard_approve_comment' => $combination->jobcard_approve_comment,
        ];
        // dd($data);
        // dd(json_encode($data));
        $response = Http::post("https://portal.colorwing.com/api/combinations", $data);
        if ($response->failed()) {
            return response()->json([
                "status" => "error",
                "message" => "Failed to send combination to Color Wing.",
                "data" => $response->body(),
            ], 500);
        }

        $responseJson = $response->json();
        // dd($response,$response);
        $colorWingId = data_get($responseJson, 'data.combination_id');

        if ($colorWingId) {
            $combination->colorwing_id = $colorWingId;
            $combination->save();
        }

        return response()->json([
            "status" => "success",
            "message" => data_get($responseJson, 'message') ?: "Combination sent to Color Wing.",
            "data" => [
                "combination_id" => $colorWingId,
                "raw" => $responseJson,
            ],
        ]);
    }

    public function sendCombinationToChina($id, Request $request)
    {
        if (!checkUserRoles('admin')) {
            return response()->json([
                "status" => "error",
                "message" => "Only admin can send to Color Wing.",
            ], 403);
        }

        $combination = Combination::with([
            "customer",
            "orders",
            "orders.sale_represent",
            "orders.shipment_address",
            "orders.shareApprove",
            "orders.sku_name_all_with_select",
            "orders.inv_detail",
            "combination_detail",
            "combination_detail.combination_detail_item",
            "combination_detail.combination_detail_item.sku_name",
        ])->find($id);
        if (!$combination) {
            return response()->json([
                "status" => "error",
                "message" => "Combination not found",
            ], 404);
        }

        // Only approved combinations can be sent.
        if ((int) ($combination->status ?? 0) !== 1) {
            return response()->json([
                "status" => "error",
                "message" => "Only approved combinations can be sent to Color Wing.",
            ], 422);
        }

        if (!empty($combination->production_flow_system_id)) {
            return response()->json([
                "status" => "error",
                "message" => "This combination is already sent to China.",
                "data" => ["combination_id" => $combination->production_flow_system_id],
            ], 422);
        }

        if ($combination->orders->first()->country != 2) {
            return response()->json([
                "status" => "error",
                "message" => "Only China orders can be sent to China production.",
            ], 422);
        }

        $locationErrors = $this->combinationProductionLocationErrors($combination);
        if ($locationErrors !== []) {
            return response()->json([
                'status' => 'error',
                'message' => implode(' ', $locationErrors),
            ], 422);
        }

        if ($combination->customer->production_flow_system_id == null) {
            return response()->json([
                "status" => "error",
                "message" => "Customer not sync with china Production Flow",
            ], 422);
        }

        [$ok, $blockers] = $this->productionReadyStatus($id);
        if (!$ok) {
            $msg = $blockers !== [] ? implode(' ', $blockers) : 'Combination is not ready for production.';
            return response()->json([
                'status' => 'error',
                'message' => $msg,
            ], 422);
        }
        $ordersData = [];

        foreach ($combination->orders as $key => $order) {
            $ordersData[] = new ObjectId($order->production_flow_system_id);
        }

        $combinationDetails = [];
        foreach ($combination->combination_detail as $detail) {
            $sheets = $detail->combination_detail_item[0]->qty / $detail->combination_detail_item[0]->ups;
            $combinationDetail = [
                "id" => $detail->id,
                "sheet_size_cutoff" => $detail->sheet_size_cutoff,
                "sheet_size_width" => $detail->sheet_size_width,
                "sheets" => $sheets,
                "total_ups" => $detail->total_ups,
                "ups_file_link" => $detail->ups_file_link,
                "remarks" => $detail->remarks,
                "order_wise_ups" => json_decode($detail->order_wise_ups),
                "die_board_id" => new ObjectId($detail->dieBoard->production_flow_system_id),
            ];
            $detailItems = [];
            foreach ($detail->combination_detail_item as $item) {
                $detailItems[] = [
                    "id" => $item->id,
                    "sku_id" => $item->product_id,
                    "qty" => $item->qty,
                    "ups" => $item->ups,
                    "required_qty" => $item->required_qty,
                    "order_qty" => $item->order_qty,
                ];
            }
            $combinationDetail["detail_items"] = $detailItems;
            $combinationDetails[] = $combinationDetail;
        }

        $data = [
            "id" => $combination->id,
            "customer_id" => new ObjectId($combination->customer->production_flow_system_id),
            "date" => $combination->date,
            "order_ids" => $ordersData,
            "combination_details" => $combinationDetails,
            'jobcard_approve_comment' => $combination->jobcard_approve_comment,
        ];
        // dd($data,json_encode($data));
        $response = Http::post(productionFlowApiUrl('combinations/import'), $data);

        if ($response->failed()) {
            $apiMessage = $response->json('message') ?? 'Failed to send combination to China Production Flow.';
            return response()->json([
                "status" => "error",
                "message" => $apiMessage,
                "data" => $response->body(),
            ], 500);
        }

        $responseJson = $response->json();
        $reference_id = $responseJson["data"]["id"];

        if ($reference_id) {
            $combination->production_flow_system_id = $reference_id;
            $combination->save();
        }

        return response()->json([
            "status" => "success",
            "message" => data_get($responseJson, 'message') ?: "Combination sent to China Production Flow.",
            "data" => [
                "combination_id" => $reference_id,
                "raw" => $responseJson,
            ],
        ]);
    }

    /**
     * Upload layout preview to Firebase and return the public URL; on failure or missing source, use the layout image URL (image-proxy).
     */
    private function resolveCombinationUpsFileLink(InvoiceLayout $layout, int $combinationId, ?ImpUrl $impBase): string
    {
        $fallback = $layout->image;
        $sourceUrl = $this->invoiceLayoutDirectImageUrl($layout, $impBase);
        if (empty($sourceUrl)) {
            return $fallback;
        }
        $rawPath = $layout->getRawOriginal('image') ?? '';
        $ext = pathinfo((string) $rawPath, PATHINFO_EXTENSION);
        $ext = $ext ?: 'jpg';
        $firebasePath = 'combinations/ups/' . $combinationId . '/layout_' . $layout->id . '_' . uniqid('', true) . '.' . $ext;
        try {
            $firebase = new FirebaseStorageService();

            return $firebase->uploadFromUrl($sourceUrl, $firebasePath);
        } catch (\Throwable $e) {
            report($e);

            return $fallback;
        }
    }

    /**
     * Same path logic as InvoiceLayout::getImageAttribute, without image-proxy (server-side download / Firebase upload).
     */
    private function invoiceLayoutDirectImageUrl(InvoiceLayout $layout, ?ImpUrl $impBase): ?string
    {
        $raw = $layout->getRawOriginal('image');
        if (empty($raw)) {
            return null;
        }
        if (preg_match('#^https?://#i', $raw)) {
            return $raw;
        }
        if (!$impBase || empty($impBase->name)) {
            return null;
        }

        return str_replace('Layouts/', $impBase->name . '/dynamic_xml/OUTPUT/', $raw);
    }

    /**
     * Live line qty for an OrderSkuName row: prefer us_customer_order.sku_qty JSON (same order as order_sku_names.id ASC).
     */
    private function resolveOrderSkuLineQty(OrderSkuName $orderSkuName): int
    {
        $order = UsCustomerOrder::find($orderSkuName->order_id);
        if ($order && $order->sku_qty) {
            $qtys = json_decode($order->sku_qty, true);
            if (is_array($qtys)) {
                $skuRowIds = OrderSkuName::where('order_id', $order->id)->orderBy('id')->pluck('id')->all();
                $idx = array_search($orderSkuName->id, $skuRowIds, true);
                if ($idx !== false && array_key_exists($idx, $qtys)) {
                    return (int) max(0, (int) round((float) $qtys[$idx]));
                }
            }
        }

        return (int) max(0, (int) round((float) ($orderSkuName->qty ?? 0)));
    }

    /**
     * Live required qty for an OrderSkuName row: prefer us_customer_order.customer_qty JSON
     * (same order as order_sku_names.id ASC), fallback to sku qty.
     */
    private function resolveOrderSkuRequiredQty(OrderSkuName $orderSkuName): int
    {
        $order = UsCustomerOrder::find($orderSkuName->order_id);
        if ($order && $order->customer_qty) {
            $qtys = json_decode($order->customer_qty, true);
            if (is_array($qtys)) {
                $skuRowIds = OrderSkuName::where('order_id', $order->id)->orderBy('id')->pluck('id')->all();
                $idx = array_search($orderSkuName->id, $skuRowIds, true);
                if ($idx !== false && array_key_exists($idx, $qtys)) {
                    return (int) max(0, (int) round((float) $qtys[$idx]));
                }
            }
        }

        // If customer_qty is missing, treat required as the current order qty.
        return $this->resolveOrderSkuLineQty($orderSkuName);
    }

    /**
     * Check if combination is ready to be sent to production.
     *
     * Conditions:
     * - All combination forms (combination_details) have die_id/die_board_id selected
     *
     * @return array{0: bool, 1: array<int, string>} [isReady, blockers]
     */
    protected function scopeDieBoardsForOrderContext($query, $countryId, $facilityId)
    {
        if ($countryId !== null && $countryId !== '') {
            $query->where(function ($q) use ($countryId) {
                $q->where('country_id', $countryId)->orWhereNull('country_id');
            });
        }

        if ($facilityId !== null && $facilityId !== '') {
            $query->where(function ($q) use ($facilityId) {
                $q->where('facility_id', $facilityId)->orWhereNull('facility_id');
            });
        }

        return $query;
    }

    /**
     * Country and facility must be set on orders before sending to production.
     *
     * @return array<int, string>
     */
    protected function combinationProductionLocationErrors($combination): array
    {
        $errors = [];

        if (!$combination->orders || $combination->orders->isEmpty()) {
            return ['No orders are linked to this combination.'];
        }

        $firstOrder = $combination->orders->first();
        if ($firstOrder->country === null || $firstOrder->country === '') {
            $errors[] = 'Country is required on the order before sending to production.';
        }

        foreach ($combination->orders as $order) {
            if (empty($order->facility_id)) {
                $errors[] = 'Facility is required on all orders before sending to production.';
                break;
            }
        }

        return $errors;
    }

    protected function productionReadyStatus(int $combinationId): array
    {
        $combination = Combination::with(['combination_detail.dieBoard'])->find($combinationId);
        if (!$combination) {
            return [false, ['Combination not found.']];
        }

        $blockers = [];

        $details = $combination->combination_detail ?? collect();
        $missingDie = $details->filter(function ($d) {
            // Check both die_id and die_board_id just in case
            return empty($d->die_id) || $d->dieBoard->status != 1;
        })->count();

        if ($details->count() > 0 && $missingDie > 0) {
            $blockers[] = 'Select die board for all forms.';
        }

        return [$blockers === [], $blockers];
    }

    /**
     * Get compatible old die boards for each form in the combination.
     */
    protected function dieBoardsForSelectByFormPayload(int $combinationId): array
    {
        $combination = Combination::with(['orders.customer', 'combination_detail.combination_detail_item.sku_name.order_form.usOrderImg'])->find($combinationId);
        if (!$combination) {
            return [];
        }

        $countryId = $combination->orders->first() ? ($combination->orders->first()->country ?? null) : null;
        $facilityId = $combination->orders->first() ? ($combination->orders->first()->facility_id ?? null) : null;

        $allDieBoards = $this->scopeDieBoardsForOrderContext(
            DieBoard::with(['dieProducts'])->where('status', 1),
            $countryId,
            $facilityId
        )->orderByDesc('id')->get();
        $out = [];

        // Group forms by specs
        $details = $combination->combination_detail ?? collect();
        $grouped = $details->groupBy(function ($detail) {
            return $this->getFormGroupKey($detail);
        });

        foreach ($grouped as $groupKey => $group) {
            $detail = $group->first();
            $sheet_length = $detail->sheet_size_width;
            $sheet_width = $detail->sheet_size_cutoff;

            $formProductsGrouped = [];
            foreach ($detail->combination_detail_item ?? [] as $item) {
                $order = $item->sku_name->order_form ?? null;
                if (!$order) continue;

                $dims = json_decode((string) ($order->dimension ?? '[]'), true);
                if (!is_array($dims)) $dims = [];

                $productId = (int) ($order->image ?? 0);
                $dimKey = implode('|', array_values(array_map('strval', $dims)));
                $pKey = $productId . '::' . $dimKey;

                if (!isset($formProductsGrouped[$pKey])) {
                    $formProductsGrouped[$pKey] = [
                        'product_id' => $productId,
                        'dimensions' => array_values(array_map('strval', $dims)),
                        'ups' => 0,
                    ];
                }
                $formProductsGrouped[$pKey]['ups'] += (float) ($item->ups ?? 0);
            }
            $formProducts = array_values($formProductsGrouped);

            if ($formProducts === [] || empty($sheet_length) || empty($sheet_width)) {
                $out[$groupKey] = [];
                continue;
            }

            $normalizeUps = static function ($value): string {
                $num = is_numeric($value) ? (float) $value : 0.0;
                $str = rtrim(rtrim(number_format($num, 6, '.', ''), '0'), '.');

                return $str === '' ? '0' : $str;
            };

            $normalizeRows = static function (array $rows) use ($normalizeUps): array {
                $normalized = [];
                foreach ($rows as $r) {
                    $normalized[] = [
                        'product_id' => (int) ($r['product_id'] ?? 0),
                        'dimensions' => array_values(array_map('strval', is_array($r['dimensions'] ?? null) ? $r['dimensions'] : [])),
                        'ups' => $normalizeUps($r['ups'] ?? 0),
                    ];
                }
                usort($normalized, static function ($a, $b) {
                    return [$a['product_id'], implode('|', $a['dimensions']), $a['ups']]
                        <=> [$b['product_id'], implode('|', $b['dimensions']), $b['ups']];
                });
                return $normalized;
            };

            $formNormalized = $normalizeRows($formProducts);

            $matches = $allDieBoards->filter(function (DieBoard $d) use ($sheet_length, $sheet_width, $formNormalized, $normalizeRows) {
                if ($d->sheet_length != $sheet_length || $d->sheet_width != $sheet_width) {
                    return false;
                }

                $dieProducts = $d->dieProducts ?? collect();
                if ($dieProducts->count() !== count($formNormalized)) {
                    return false;
                }

                $dieRows = [];
                foreach ($dieProducts as $dp) {
                    $dpDims = $dp->dimensions;
                    if (is_string($dpDims)) {
                        $decoded = json_decode($dpDims, true);
                        $dpDims = is_array($decoded) ? $decoded : [];
                    }
                    $dieRows[] = [
                        'product_id' => (int) $dp->product_id,
                        'dimensions' => array_values(array_map('strval', is_array($dpDims) ? $dpDims : [])),
                        'ups' => $dp->ups,
                    ];
                }

                return $normalizeRows($dieRows) === $formNormalized;
            });

            $out[$groupKey] = $matches->map(function (DieBoard $d) {
                return [
                    'id' => (int) $d->id,
                    'name' => $d->name,
                    'sheet_length' => $d->sheet_length,
                    'sheet_width' => $d->sheet_width,
                    'die_choice' => $d->die_choice ?: 'old',
                ];
            })->values()->all();
        }

        return $out;
    }
}
