<?php

namespace App\Http\Controllers;

use App\FinishingAttribute;
use App\FinishingCategory;
use App\FinishingOption;
use App\FinishingSourcePrice;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Models\FileType;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\CommercialOrderCategory;
use App\CommercialOrderProduct;
use App\CommercialOrder;
use App\CommercialOrderDetail;
use App\QueryDetailFinishing;
use App\Traits\CommercialOrderTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use function PHPUnit\Framework\returnArgument;

class FinishingOptionController extends Controller
{

    public function index(Request $request)
    {



        $categories = DB::table('finishing_categories')
            ->pluck('name', 'id')
            ->toArray();
        $types = DB::table('file_types')
            ->selectRaw('REPLACE(LOWER(name), " ", "_") as name, id')
            ->pluck('name', 'id')
            ->toArray();
        $attributes = DB::table("finishing_attributes")
            ->selectRaw('REPLACE(LOWER(name), " ", "_") as name, id')
            ->pluck("name", "id")->toArray();
        $options = DB::table('finishing_options')
            ->select('id', 'name', 'select_type', 'category_id', 'p_finish_id')
            ->selectRaw("CASE WHEN input = 1 THEN 'Yes' ELSE 'No' END as input, finishing_attribute as attribute, file_type as type")
            ->orderBy('order_no')
            ->whereNotNull("finishing_attribute")
            ->whereNotNull("file_type")
            ->where('status_active', 1)
            ->get()->toArray();
        $data = [];
        $childNames = [];
        foreach ($options as $option) {
            if (!empty($option->p_finish_id)) {
                $childNames[$option->p_finish_id][] = $option->name;
            }
        }
        //            dd($options);
        foreach ($options as $option) {
            $option = get_object_vars($option);
            $type = $types[$option["type"]];
            $attribute = $attributes[$option["attribute"]];
            $option["type"] = $type;
            $option["attribute"] = $attribute;
            $option["category"] = @$categories[$option["category_id"]] ?? "";
            $option["children"] = $childNames[$option["id"]] ?? [];
            $data[$type][$attribute][] = $option;
        }
        return view('vendor.voyager.finishing-options.browse', compact("data", "categories"));
    }


    public function create()
    {
        $types = FileType::all();
        $attributes = FinishingAttribute::all();
        $categories = FinishingCategory::all();
        $childCandidates = $this->childFinishCandidates();
        $parentCandidates = $this->parentFinishCandidates();
        $selectedChildIds = [];
        return view("vendor.voyager.finishing-options.create", compact("types", "attributes", "categories", "childCandidates", "selectedChildIds", "parentCandidates"));
    }

    public function store(Request $request)
    {
        return $this->storeAndUpdate($request);
    }

    public function show($id)
    {
        $estimate_invoice = UsEstimateInvoice::where("invoice_type", 1)->where("po_num", $id)->first("id");
        if ($estimate_invoice) {
            $url = "/admin/view_order/{$estimate_invoice->id}";
            return redirect(url($url));
        }
        $commercial_order = CommercialOrder::with('customer', 'order_Detail', 'sale_represent')->find($id);

        $customers = Customer::all();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $categories = CommercialOrderCategory::with("detail")->get();
        $products = CommercialOrderProduct::all();
        $read = $proceed = true;
        return view("vendor.voyager.commercial-orders.create", compact('read', 'proceed', 'commercial_order', 'customers', "sale_represents", 'products', 'categories'));
    }

    public function edit($id)
    {
        $finishing = FinishingOption::with('children:id,p_finish_id')->find($id);
        $types = FileType::all();
        $attributes = FinishingAttribute::all();
        $categories = FinishingCategory::all();
        $childCandidates = $this->childFinishCandidates($finishing ? (int) $finishing->id : null);
        $parentCandidates = $this->parentFinishCandidates($finishing ? (int) $finishing->id : null);
        $selectedChildIds = $finishing ? $finishing->children->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all() : [];
        return view("vendor.voyager.finishing-options.create", compact("types", "attributes", "finishing", "categories", "childCandidates", "selectedChildIds", "parentCandidates"));
    }

    public function update(Request $request, $id)
    {
        return $this->storeAndUpdate($request, $id);
    }

    public function destroy(Request $request, $id)
    {
        $finishing = FinishingOption::find($id);
        if ($finishing) {
            $finishing->delete();
        }
        return redirect()->route('voyager.finishing-options.index');
    }

    protected function storeAndUpdate($request, $id = null)
    {
        if ($id) {
            $finishingOption = FinishingOption::find($id);
        } else {
            $finishingOption = new FinishingOption();
            $max = FinishingOption::max('order_no');
            $finishingOption->order_no = $max + 1;
        }


        $finishingOption->name = $request->name;
        $finishingOption->finishing_attribute = $request->finishing_attribute;
        $finishingOption->value = $request->value;
        $finishingOption->file_type = $request->file_type;
        $finishingOption->save_attribute = $request->save_attribute;
        $finishingOption->select_type = $request->select_type;
        $finishingOption->class_name = $request->class_name;
        $finishingOption->input = $request->input;
        $finishingOption->status_active = $request->status_active;
        $finishingOption->category_id = $request->category_id;
        $finishingOption->china_name = $request->china_name;
        $finishingOption->china_id = $request->china_id;
        $parentId = (int) $request->input('p_finish_id');
        $finishingOption->p_finish_id = ($parentId > 0 && $parentId !== (int) $finishingOption->id) ? $parentId : null;
        $finishingOption->save();

        $this->syncChildFinishes($finishingOption, $request);

        if ($request->has('selected_products')) {
            $productsData = $request->input('selected_products');
            if (is_array($productsData)) {
                $savedIds = [];
                foreach ($productsData as $prodData) {
                    $prodId = $prodData['id'] ?? null;
                    if ($prodId) {
                        $finishFound = \App\UsCustomerOrderImgFinishingOption::where("us_customer_order_img_id", $prodId)->first();
                        if ($finishFound) {
                            $pivotRecord = \App\UsCustomerOrderImgFinishingOption::firstOrNew([
                                'us_customer_order_img_id' => (int)$prodId,
                                'finishing_option_id' => $finishingOption->id
                            ]);
                            $pivotRecord->select_type = $prodData['select_type'] ?? '';
                            $pivotRecord->save();
                            $savedIds[] = $pivotRecord->id;
                        }
                    }
                }
                // Delete any that were deselected for this option & this category's products
                $categoryProductIds = \App\Models\UsCustomerOrderImg::where('type', $finishingOption->file_type)->pluck('id')->toArray();
                \App\UsCustomerOrderImgFinishingOption::where('finishing_option_id', $finishingOption->id)
                    ->whereIn('us_customer_order_img_id', $categoryProductIds)
                    ->whereNotIn('id', $savedIds)
                    ->delete();
            }
        } else {
            // If the field is present but empty, clear all for this category's products
            if ($request->has('has_selected_products_field')) {
                $categoryProductIds = \App\Models\UsCustomerOrderImg::where('type', $finishingOption->file_type)->pluck('id')->toArray();
                \App\UsCustomerOrderImgFinishingOption::where('finishing_option_id', $finishingOption->id)
                    ->whereIn('us_customer_order_img_id', $categoryProductIds)
                    ->delete();
            }
        }

        $querydetail = QueryDetailFinishing::where('finishing_id', $finishingOption->id)->where('forcefully', 0)->get();
        foreach ($querydetail as $dt) {
            $dt->status = $finishingOption->status_active;
            $dt->save();
        }
        return redirect()->route('voyager.finishing-options.index');
    }

    protected function parentFinishCandidates(?int $currentId = null)
    {
        return FinishingOption::query()
            ->whereNull('p_finish_id')
            ->when($currentId, function ($query) use ($currentId) {
                $query->where('id', '!=', $currentId);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'file_type']);
    }

    /**
     * Finishes that can be attached as children: same module, not this record,
     * not already parented to someone else, and not parents themselves.
     */
    protected function childFinishCandidates(?int $currentId = null)
    {
        $parentIds = FinishingOption::query()
            ->whereNotNull('p_finish_id')
            ->pluck('p_finish_id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->unique()
            ->all();

        return FinishingOption::query()
            ->orderBy('name')
            ->get(['id', 'name', 'file_type', 'p_finish_id'])
            ->filter(function ($option) use ($currentId, $parentIds) {
                if ($currentId && (int) $option->id === $currentId) {
                    return false;
                }
                if (in_array((int) $option->id, $parentIds, true)) {
                    return false;
                }
                $parent = (int) ($option->p_finish_id ?? 0);
                return $parent === 0 || ($currentId && $parent === $currentId);
            })
            ->values();
    }

    protected function syncChildFinishes(FinishingOption $finishingOption, Request $request): void
    {
        if ((int) ($finishingOption->p_finish_id ?? 0) > 0) {
            FinishingOption::query()
                ->where('p_finish_id', $finishingOption->id)
                ->update(['p_finish_id' => null]);
            $finishingOption->default_child_id = null;
            $finishingOption->save();
            return;
        }
        $requested = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('child_ids', [])))));
        $requested = array_values(array_diff($requested, [(int) $finishingOption->id]));

        $allowed = $this->childFinishCandidates((int) $finishingOption->id)
            ->where('file_type', $finishingOption->file_type)
            ->pluck('id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();

        $childIds = array_values(array_intersect($requested, $allowed));

        FinishingOption::query()
            ->where('p_finish_id', $finishingOption->id)
            ->when($childIds, function ($query) use ($childIds) {
                $query->whereNotIn('id', $childIds);
            })
            ->update(['p_finish_id' => null]);

        if ($childIds) {
            FinishingOption::query()
                ->whereIn('id', $childIds)
                ->update(['p_finish_id' => $finishingOption->id]);
        }

        $defaultChild = (int) $request->input('default_child_id');
        $finishingOption->default_child_id = in_array($defaultChild, $childIds, true) ? $defaultChild : null;
        $finishingOption->save();
    }

    protected function update_finishes_order(Request $request)
    {
        $id = explode("-", $request->id);

        $finishing = FinishingOption::wherein('id', $id)->pluck('order_no')->toarray();
        asort($finishing);
        $finishing = array_values($finishing);
        //        dd($id,$finishing);

        foreach ($id as $key => $singleid) {
            $option = FinishingOption::find($singleid);
            $option->order_no = $finishing[$key];
            $option->save();
        }
        $finishing = FinishingOption::orderBy('order_no', 'asc')->get();
        return json_encode($finishing);
    }

    protected function updateFinishesValue(Request $request)
    {
        $finishingsourceprice = FinishingSourcePrice::where('country_source_id', $request->country_id)->where('type', $request->type)->where('machine_id', $request->machine_id)->where('finishing_id', $request->id)->first();
        if (!$finishingsourceprice) {
            $finishingsourceprice = new FinishingSourcePrice();
        }
        $finishingsourceprice->startup_price = $request->startup_price;
        $finishingsourceprice->sheet_price = $request->sheet_price;
        $finishingsourceprice->unit_price = $request->unit_price;
        $finishingsourceprice->sqm_price = $request->sqm_price;
        $finishingsourceprice->kg_price = $request->kg_price;
        $finishingsourceprice->startup_hours = $request->startup_hours;
        $finishingsourceprice->machine_price_per_hour = $request->machine_price_per_hour;
        $finishingsourceprice->running_meter_per_hour = $request->running_meter_per_hour;
        $finishingsourceprice->qty_per_hour = $request->qty_per_hour;
        $finishingsourceprice->type = $request->type;
        $finishingsourceprice->country_source_id = $request->country_id;
        $finishingsourceprice->finishing_id = $request->id;
        $finishingsourceprice->machine_id = $request->machine_id;
        $finishingsourceprice->click_price = $request->click_price;
        $finishingsourceprice->running_meter_price = $request->running_meter_price;
        //            dd($finishingsourceprice);
        $finishingsourceprice->save();
        return $finishingsourceprice;

        return "done";
    }

    public function updateFinishesCategory(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "id" => "required|exists:finishing_options,id",
            "category_id" => "required|exists:finishing_categories,id",
        ]);
        if ($validator->fails()) {
            return [
                "status" => "error",
                "message" => $validator->errors()->first()
            ];
        }
        $finishing = FinishingOption::find($request->id);
        $finishing->category_id = $request->category_id;
        $finishing->save();
        return [
            "status" => "success",
            "message" => "Category updated successfully"
        ];
    }

    public function getProductsByFileType(Request $request)
    {
        $fileTypeId = $request->query('file_type_id');
        $finishingOptionId = $request->query('finishing_option_id');

        $products = \App\Models\UsCustomerOrderImg::where('type', $fileTypeId)
            ->where('status', 1)
            ->select('id', 'img_name')
            ->orderBy('img_name', 'asc')
            ->get();


        $selectedProductIds = [];
        $disabledProductIds = [];
        if ($finishingOptionId) {
            $selectedProductIds = \App\UsCustomerOrderImgFinishingOption::where('finishing_option_id', $finishingOptionId)
                ->pluck('select_type', 'us_customer_order_img_id')
                ->toArray();
        }
        foreach ($products as $product) {
            if (!in_array($product->id, array_keys($selectedProductIds))) {
                $anyFinishFound = \App\UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $product->id)->first();
                if (!$anyFinishFound) {
                    $selectedProductIds[$product->id] = "";
                    $disabledProductIds[] = $product->id;
                }
            }
        }
        return response()->json([
            'status' => 'success',
            'products' => $products,
            'selected_product_ids' => $selectedProductIds,
            'disabled_product_ids' => $disabledProductIds
        ]);
    }
}
