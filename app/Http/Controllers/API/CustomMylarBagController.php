<?php

namespace App\Http\Controllers\API;

use App\FinishingAttribute;
use App\FinishingOption;
use App\Http\Controllers\Controller;
use App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl;
use App\InvoicePlacedObject;
use App\LogsPdf;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Representative;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderDetails;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\Models\UsOrderMaterial;
use App\Models\User;
use App\OrderSkuName;
use App\Pdf;
use App\QueryDetailFinishing;
use App\Services\OrderFormService;
use App\SkuName;
use App\UpsShipmentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Traits\order;

class CustomMylarBagController extends Controller
{
    use order;

    /**
     * Browse view: buttons for each Mylar QO (status 4/5, quote_date after from_date).
     */
    public function mylarBagQueriesBrowse(Request $request)
    {
        $fromDate = $request->input('from_date', '2026-07-22');

        $ids = UsCustomerOrderLastest::query()
            ->whereIn('status_order', [4, 5])
            ->whereDate('quote_date', '>', $fromDate)
            ->whereHas('order_Detail', function ($q) {
                $q->where('type', 2)->whereNull('deleted_at');
            })
            ->orderBy('id', 'desc')
            ->pluck('id');

        return view('vendor.voyager.custom-mylar-bag.queries', compact('ids', 'fromDate'));
    }

    /**
     * IDs of QO (quotes) with Mylar bag detail (type 2),
     * status_order 4 or 5, quote_date after the given date (default: 2026-07-22).
     */
    public function mylarBagQueries(Request $request)
    {
        $fromDate = $request->input('from_date', '2026-07-22');

        $ids = UsCustomerOrderLastest::query()
            ->whereIn('status_order', [4, 5])
            ->whereDate('quote_date', '>', $fromDate)
            ->whereHas('order_Detail', function ($q) {
                $q->where('type', 2)->whereNull('deleted_at');
            })
            ->orderBy('id', 'desc')
            ->pluck('id');

        return response()->json([
            'success' => true,
            'from_date' => $fromDate,
            'count' => $ids->count(),
            'data' => $ids,
        ]);
    }

    public function createInvoice(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_info.name' => 'required|string',
            'customer_info.company_name' => 'required|string',
            'shipping_info' => 'required|array',
            'product_id' => 'required|exists:us_customer_order_img,id',
            'material_id' => 'required|exists:us_order_materials,id',
            'finish_ids' => 'nullable|array',
            'finish_ids.*' => 'integer|exists:finishing_options,id',
            'job_name' => 'required|string',
            'no_of_sku' => 'required|integer|min:1',
            'dimensions' => 'required|array',
            'quantity' => 'required|numeric|min:1',
            'unit_cost' => 'required|numeric|min:0',
            'total_cost' => 'required|numeric|min:0',
            'design_file' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }
        \Log::info('Custom Mylar Bag Request', $request->all());

        $product = UsCustomerOrderImg::find($request->product_id);
        $material = UsOrderMaterial::find($request->material_id);

        if (!$product || !$material) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid product or material.',
            ], 422);
        }
        $controllerl = app(UsCustomerOrderControllerl::class);

        DB::beginTransaction();
        try {
        $customer = $this->resolveCustomer($request->input('customer_info', []));
        $shipTo = $this->resolveShippingAddress($customer, $request->input('shipping_info', []));

        $saleRepId = (int) (
            $request->input('sale_representative_id')
            ?? $customer->sale_representative
            ?? Auth::id()
            ?? User::whereHas('role', fn($q) => $q->where('name', 'sales'))->value('id')
            ?? 1
        );

        $rfq = $this->createRfq($request, $customer, $product, $material, $saleRepId);
        $detail = $this->createRfqDetail($request, $rfq, $product, $material);
        $this->attachFinishes($detail, $request->input('finish_ids', []));
        $this->attachSkus($detail, (int) $request->no_of_sku, (int) $request->quantity);

        $controllerl->checkProductType($rfq);

        $this->weight_calculate($rfq);
        $this->shipment_cost2($rfq);
        $this->applyPricing($rfq, $request);

        $estimate = $this->createEstimateInvoice($request, $rfq, $detail, $customer, $shipTo, $saleRepId);
        $invoice = $this->createMainInvoiceFromEstimate($estimate);
        $pdf = $this->createWorkOrder($invoice, $detail, $request->input('design_file'));
        $order = $this->createCustomerOrderFromWorkOrder($pdf, $detail, $rfq);

        $rfq->estimate_status = $estimate->id;
        $rfq->status_order = 5;
        $rfq->save();

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Customer and RFQ created successfully.',
            'data' => [
                'customer_id' => $customer->id,
                'shipping_id' => $shipTo->id,
                'rfq_id' => $rfq->id,
                'rfq_ref' => $rfq->order_ref,
                // 'query_detail_id' => $detail->id,
                // 'estimate_invoice_id' => $estimate->id,
                'invoice_id' => $invoice->id,
                // 'work_order_id' => $pdf->id,
                // 'work_order_serial' => $pdf->serial,
                'order_id' => $order->id,
                'order_ref' => $order->order_ref,
            ],
        ], 201);
        } catch (\InvalidArgumentException $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    private function resolveCustomer(array $info): Customer
    {
        $customer = null;
        if (!empty($info['id'])) {
            $customer = Customer::find($info['id']);
        }
        if(!$customer){
            $customer = Customer::where('email', $info['email'])->first();
        }

        if (!$customer) {
            $customer = new Customer();
            $customer->currency_id = 2;
            $customer->country_id = 2;
            $customer->status_active = 1;
            $customer->company_id = 3;
        }

        $customer->name = $info['name'] ?? $customer->name;
        $customer->company_name = $info['company_name'] ?? $customer->company_name;
        $customer->email = $info['email'] ?? $customer->email;
        $customer->phone_no = $info['phone'] ?? $info['phone_no'] ?? $customer->phone_no;
        $customer->address = $info['address'] ?? $customer->address;
        $customer->city = $info['city'] ?? $customer->city;
        $customer->state = $info['state'] ?? $customer->state;
        $customer->zipcode = $info['zipcode'] ?? $customer->zipcode;
        $customer->type = $info['country'] ?? $customer->type ?? 'USA';
        $customer->lead_source = 'custom-mylar-bag';
        $customer->save();

        return $customer;
    }

    private function resolveShippingAddress(Customer $customer, array $info): CustomerShipTo
    {
        $shipTo = null;
        if (!empty($info['id'])) {
            $shipTo = CustomerShipTo::where('customer_id', $customer->id)->find($info['id']);
        }

        if (!$shipTo) {
            $shipTo = new CustomerShipTo();
            $shipTo->customer_id = $customer->id;
        }

        $shipTo->name = $info['name'] ?? ($customer->name ?? 'Ship To');
        $shipTo->company_name = $info['company_name'] ?? $customer->company_name;
        $shipTo->email = $info['email'] ?? $customer->email;
        $shipTo->phone_no = $info['phone'] ?? $info['phone_no'] ?? $customer->phone_no;
        $shipTo->city = $info['city'] ?? $customer->city;
        $shipTo->state = $info['state'] ?? $customer->state;
        $shipTo->country = $info['country'] ?? $customer->type ?? 'USA';
        $shipTo->zipcode = $info['zipcode'] ?? $customer->zipcode;
        $shipTo->address = $info['address'] ?? $customer->address;
        $shipTo->save();

        return $shipTo;
    }

    private function createRfq(Request $request, Customer $customer, UsCustomerOrderImg $product, UsOrderMaterial $material, int $saleRepId): UsCustomerOrderLastest
    {
        $rfq = new UsCustomerOrderLastest();
        $rfq->job_date = Carbon::now()->format('Y-m-d');
        $rfq->customer_id = $customer->id;
        $rfq->sale_representative_id = $saleRepId;
        $rfq->query_project_name = $request->job_name;
        $rfq->ref_order_id = ((int) UsCustomerOrderLastest::max('ref_order_id')) + 1;
        $rfq->status_order = 4;
        $rfq->status_active = 1;
        $rfq->status_for_die = 2;
        $rfq->save();

        return $rfq;
    }

    private function createRfqDetail(Request $request, UsCustomerOrderLastest $rfq, UsCustomerOrderImg $product, UsOrderMaterial $material): UsCustomerOrderLatestDetails
    {
        $noOfSku = max(1, (int) $request->no_of_sku);
        $quantity = (int) $request->quantity;
        $dimensionValues = $this->mapDimensionsToProduct($product, $request->input('dimensions', []));
        $skuNames = [];
        $skuQty = array_fill(0, $noOfSku, 0);

        $base = intdiv($quantity, $noOfSku);
        $remainder = $quantity % $noOfSku;
        for ($i = 0; $i < $noOfSku; $i++) {
            $skuNames[] = 'SKU ' . ($i + 1);
            $skuQty[$i] = $base + ($i < $remainder ? 1 : 0);
        }

        $skuQty2 = array_map(function ($qty) {
            return $qty * 2;
        }, $skuQty);
        $skuQty3 = array_map(function ($qty) {
            return $qty * 4;
        }, $skuQty);

        $upsService = UpsShipmentService::find(9);
        $micron = $request->input('micron', $request->input('thickness_micro', 80));

        $detail = new UsCustomerOrderLatestDetails();
        $detail->us_customer_order_id = $rfq->id;
        $detail->job_name = $request->job_name;
        $detail->board_id = $material->id;
        $detail->image = $product->id;
        // Custom mylar bag RFQ uses detail type 2 (same as createCustomQuery).
        $detail->type = 2;
        $detail->production_country = 2;
        $detail->unit = 'mm';
        $detail->dimension = json_encode(array_values($dimensionValues));
        $detail->no_of_qty = $noOfSku;
        $detail->sku_name = json_encode($skuNames);
        $detail->sku_qty1 = json_encode($skuQty);
        $detail->sku_qty2 = json_encode($skuQty2);
        $detail->sku_qty3 = json_encode($skuQty3);
        $detail->thickness_micro = $micron;
        $detail->thickness_mil = is_numeric($micron) ? round(((float) $micron) / 25.4, 3) : null;
        $detail->ups_service = $upsService->id ?? 9;
        $detail->time = $upsService->time ?? null;
        $detail->shipping = 0;
        $detail->shipping_charges = 0;
        $detail->hanghole = 0;
        $detail->tear_notch = 0;
        $detail->save();

        try {
            $detail->area = $detail->area_calculate_check;
            $detail->save();
        } catch (\Throwable $e) {
            // Area calc can fail without full finish/setup; pricing comes from payload.
        }

        return $detail->fresh(['usOrderdelImg', 'material', 'all_finishing.finish_name']);
    }

    private function mapDimensionsToProduct(UsCustomerOrderImg $product, array $dimensions): array
    {
        $dimensionNames = json_decode($product->dimension_name ?? '[]', true);
        if (!is_array($dimensionNames) || empty($dimensionNames)) {
            $dimensionNames = ['w', 'h', 'g'];
        }

        $normalized = [];
        foreach ($dimensions as $key => $value) {
            $normalized[strtolower(trim((string) $key))] = $value;
        }

        $aliases = [
            'w' => ['w', 'width'],
            'width' => ['w', 'width'],
            'h' => ['h', 'height'],
            'height' => ['h', 'height'],
            'g' => ['g', 'gusset', 'guzzet'],
            'gusset' => ['g', 'gusset', 'guzzet'],
            'guzzet' => ['g', 'gusset', 'guzzet'],
            'l' => ['l', 'length'],
            'length' => ['l', 'length'],
        ];

        $values = [];
        foreach ($dimensionNames as $name) {
            $key = strtolower(trim((string) $name));
            $value = $normalized[$key] ?? null;
            if ($value === null && isset($aliases[$key])) {
                foreach ($aliases[$key] as $alias) {
                    if (array_key_exists($alias, $normalized)) {
                        $value = $normalized[$alias];
                        break;
                    }
                }
            }
            $values[] = $value;
        }

        return $values;
    }

    private function attachFinishes(UsCustomerOrderLatestDetails $detail, array $finishIds): void
    {
        $finishIds = array_values(array_unique(array_filter(array_map('intval', $finishIds))));
        if (empty($finishIds)) {
            return;
        }

        // Type-2 RFQ finishes are looked up with finishing_options.file_type = 1.
        $finishingOptions = FinishingOption::whereIn('id', $finishIds)
            ->where('file_type', 1)
            ->get();

        $validFinishIds = $finishingOptions->pluck('id')->all();
        $invalid = array_diff($finishIds, $validFinishIds);
        if (!empty($invalid)) {
            throw new \InvalidArgumentException(
                'Invalid finish_ids for mylar (file_type 1): ' . implode(', ', $invalid)
            );
        }

        $finishingGroupByAttributes = $finishingOptions->groupBy('finishing_attribute')->map(function ($items) {
            return $items->pluck('name')->values()->all();
        })->toArray();

        $attrSaveColumnNames = FinishingAttribute::whereIn('id', array_keys($finishingGroupByAttributes))
            ->pluck('save_column_name', 'id')
            ->toArray();

        $newFinishes = [];
        foreach ($finishingGroupByAttributes as $attrId => $finishes) {
            $column = $attrSaveColumnNames[$attrId] ?? null;
            if (!$column) {
                continue;
            }
            if (!empty($newFinishes[$column])) {
                $newFinishes[$column] = array_merge($newFinishes[$column], $finishes);
            } else {
                $newFinishes[$column] = $finishes;
            }
        }

        if (!empty($newFinishes['hanghole'])) {
            if (containsYes($newFinishes['hanghole'])) {
                $detail->hanghole = 1;
                removeYes($newFinishes['hanghole']);
                $detail->hole = $newFinishes['hanghole'][0] ?? null;
            } else {
                $detail->hanghole = 0;
            }
        } else {
            $detail->hanghole = 0;
        }

        if (!empty($newFinishes['tear_notch'])) {
            $detail->tear_notch = containsYes($newFinishes['tear_notch']) ? 1 : 0;
        } else {
            $detail->tear_notch = 0;
        }

        $detail->first = json_encode($newFinishes['first'] ?? null);
        $detail->pasting = json_encode($newFinishes['pasting'] ?? null);
        $detail->glass = json_encode($newFinishes['glass'] ?? null);
        $detail->extra_finishes = json_encode($newFinishes['extra_finishes'] ?? null);
        $detail->zipper = $newFinishes['zipper'][0] ?? null;
        $detail->save();

        foreach ($validFinishIds as $finishId) {
            $finishing = QueryDetailFinishing::firstOrNew([
                'query_detail_id' => $detail->id,
                'finishing_id' => $finishId,
            ]);
            $finishing->query_detail_id = $detail->id;
            $finishing->finishing_id = $finishId;
            $finishing->status = 1;
            $finishing->save();
        }
    }

    private function attachSkus(UsCustomerOrderLatestDetails $detail, int $noOfSku, int $quantity): void
    {
        $skuNames = json_decode($detail->sku_name, true) ?: [];
        $skuQty1 = json_decode($detail->sku_qty1, true) ?: [];
        $skuQty2 = json_decode($detail->sku_qty2, true) ?: [];
        $skuQty3 = json_decode($detail->sku_qty3, true) ?: [];

        for ($i = 0; $i < $noOfSku; $i++) {
            $sku = new SkuName();
            $sku->query_detail_id = $detail->id;
            $sku->name = $skuNames[$i] ?? ('SKU ' . ($i + 1));
            $sku->tier1 = $skuQty1[$i] ?? 0;
            $sku->tier2 = $skuQty2[$i] ?? 0;
            $sku->tier3 = $skuQty3[$i] ?? 0;
            $sku->ComponentName = $detail->order_no . '_' . ($i + 1);
            $sku->save();
        }
    }

    private function applyPricing(UsCustomerOrderLastest $order_taking, Request $request): void
    {

        foreach ($order_taking->order_Detail as $key => $order_taking_details) {
            $rfqDetail = UsCustomerOrderLatestDetails::find($order_taking_details->id);

            $startup_charges = $order_taking_details->startup_charges;
            $unitPrice = $order_taking_details->unit_price;
            $ship_cost = $order_taking_details->ship_cost;



            $qty1 = array_sum(json_decode($order_taking_details->sku_qty1));
            $qty2 = array_sum(json_decode($order_taking_details->sku_qty2));
            $qty3 = array_sum(json_decode($order_taking_details->sku_qty3));


            $rfqDetail->unit_cost1 = @$request->unit_cost;
            $rfqDetail->unit_cost2 = $unitPrice[1];
            $rfqDetail->unit_cost3 = $unitPrice[2];
            $rfqDetail->actual_cost1 = $unitPrice[0];
            $rfqDetail->actual_cost2 = $unitPrice[1];
            $rfqDetail->actual_cost3 = $unitPrice[2];
            $rfqDetail->price1 = $rfqDetail->unit_cost1 * $qty1;
            $rfqDetail->price2 = $rfqDetail->unit_cost2 * $qty2;
            $rfqDetail->price3 = $rfqDetail->unit_cost3 * $qty3;
            $finalUnitPrice = [1 => $rfqDetail->unit_cost1, 2 => $rfqDetail->unit_cost2, 3 => $rfqDetail->unit_cost3];
            $qty = [1 => $qty1, 2 => $qty2, 3 => $qty3];

            $order_taking_details->referral_unitprice = null;
            $order_taking_details->referral_totalprice = null;


            $order_taking_details->credit_unitprice = null;
            $order_taking_details->credit_totalprice = null;



            for ($i = 1; $i <= 3; $i++) {
                $_qty = $qty[$i];
                $unitPriceColumn = "final_unit_price" . $i;
                $priceColumn = "final_price" . $i;

                $order_taking_details->$unitPriceColumn = $finalUnitPrice[$i];
                $order_taking_details->$priceColumn = round($finalUnitPrice[$i] * $_qty);
            }

            $productCost = [
                round($unitPrice[0] - $ship_cost[0] - $startup_charges[0], 3),
                round($unitPrice[1] - $ship_cost[1] - $startup_charges[1], 3),
                round($unitPrice[2] - $ship_cost[2] - $startup_charges[2], 3),
            ];
            $wps = array_map(function($item){
                return round($item, 3);
            }, $order_taking_details->wps);


            $rfqDetail->product_cost = json_encode($productCost);
            $rfqDetail->wps = json_encode($wps);
            $rfqDetail->single_unit_weight = json_encode($order_taking_details->weight);
            $rfqDetail->print_machine = json_encode(['digital', 'digital', 'digital']);
            $rfqDetail->selected_tier = json_encode([1]);


            $rfqDetail->previous_finishes = json_encode($order_taking_details->all_finishing->pluck("finishing_id")->toArray());
            $rfqDetail->old_micron = $order_taking_details->thickness_micro;
            $rfqDetail->old_area = $order_taking_details->area;

            $rfqDetail->save();



            createNewVersionForQuote($order_taking_details->id);
        }
        if ($order_taking->customer->referral_id) {
            $order_taking->referral_charge = 1;
        }
        $order_taking->quote_date = now();
        $order_taking->version = 1;
        $order_taking->credit_charge = $order_taking->customer->credit_charge;
        $order_taking->read_check = 1;
        $order_taking->save();
    }

    private function createEstimateInvoice(
        Request $request,
        UsCustomerOrderLastest $rfq,
        UsCustomerOrderLatestDetails $detail,
        Customer $customer,
        CustomerShipTo $shipTo,
        int $saleRepId
    ): UsEstimateInvoice {
        $salePerson = User::find($saleRepId);
        $unitCost = round((float) $request->unit_cost, 4);
        $quantity = (int) $request->quantity;
        $totalCost = round((float) $request->total_cost, 2);
        $now = Carbon::now();

        $dimensionText = implode(' x ', array_filter(json_decode($detail->dimension, true) ?: []));
        $heading = $request->job_name;
        $lineDetail = trim(sprintf(
            'Product: %s | Material: %s | Dimension: %s | SKUs: %s',
            optional($detail->usOrderdelImg)->img_name ?? '',
            optional($detail->material)->product_name ?? '',
            $dimensionText,
            $detail->no_of_qty
        ));

        $estimate = new UsEstimateInvoice();
        $estimate->inv_type = 'estimate';
        $estimate->customer_id = $customer->id;
        $estimate->ship_to = $shipTo->id;
        $estimate->date = $now->format('Y-m-d H:i:s');
        $estimate->sale_person = $salePerson->name ?? 'System';
        $estimate->sale_rep = $saleRepId;
        $estimate->po_num = $rfq->id;
        $estimate->ship_via = 'ups';
        $estimate->ups_shipment_service_id = $detail->ups_service;
        $estimate->sub_total = $totalCost;
        $estimate->tax_per = 0;
        $estimate->tax = 0;
        $estimate->discount_amount = 0;
        $estimate->total = $totalCost;
        $estimate->status = 2;
        $estimate->json = json_encode($rfq->load('order_Detail'));
        $estimate->save();

        $detail->load(['usOrderdelImg', 'material', 'all_finishing.finish_name']);
        $detailJson = $detail->toArray();

        $estimateDetail = new UsEstimateInvoiceDetails();
        $estimateDetail->invoice_id = $estimate->id;
        $estimateDetail->heading = $heading;
        $estimateDetail->detail = $lineDetail;
        $estimateDetail->unit_quantity = $quantity;
        $estimateDetail->unit_price = $unitCost;
        $estimateDetail->line_total = $totalCost;
        $estimateDetail->query_detail_id = $detail->id;
        $estimateDetail->selectedtier = 1;
        $estimateDetail->order_no = $detail->order_no;
        $estimateDetail->type = $detail->type;
        $estimateDetail->ship_to = $shipTo->id;
        $estimateDetail->print_machine = 'digital';
        $estimateDetail->json = json_encode($detailJson);
        $estimateDetail->save();

        return $estimate->fresh('estimate_detail');
    }

    private function createMainInvoiceFromEstimate(UsEstimateInvoice $estimate): Invoice
    {
        $estimateRow = (array) DB::table('us_estimate_invoice')->where('id', $estimate->id)->first();
        $estimateRow['estimate_id'] = $estimateRow['id'];
        unset($estimateRow['zoho_ref_type'], $estimateRow['zoho_ref_id']);

        if (DB::table('invoices')->where('id', $estimate->id)->exists()) {
            throw new \RuntimeException('Invoice already exists for this estimate.');
        }

        DB::table('invoices')->insert($estimateRow);

        $estimateDetails = DB::table('us_estimate_invoice_details')
            ->where('invoice_id', $estimate->id)
            ->get();

        foreach ($estimateDetails as $estimateDetail) {
            $row = (array) $estimateDetail;
            // Keep same detail id so work-order/order-form links stay consistent.
            DB::table('invoice_details')->insert($row);
        }

        $invoice = Invoice::with('estimate_detail')->find($estimate->id);
        if (!$invoice) {
            throw new \RuntimeException('Failed to create main invoice.');
        }

        $invoice->inv_status = 2;
        $invoice->status = 2;
        $invoice->save();

        return $invoice;
    }

    private function createWorkOrder(Invoice $invoice, UsCustomerOrderLatestDetails $detail, ?string $designFile): Pdf
    {
        $invoiceDetail = InvoiceDetail::where('invoice_id', $invoice->id)
            ->where('query_detail_id', $detail->id)
            ->first();

        if (!$invoiceDetail) {
            throw new \RuntimeException('Invoice detail not found for work order.');
        }

        $dims = json_decode($detail->dimension, true) ?: [];
        $dimsText = '';
        foreach ($dims as $key => $dim) {
            $dimsText .= ($key === 0 ? '' : ' × ') . $dim . '"';
        }

        $pdf = new Pdf();
        $pdf->serial = generateUniqueSerialForPdf($invoiceDetail->id);
        $pdf->customer_id = $invoice->customer_id;
        $pdf->size = $dimsText;
        $pdf->style = optional($detail->usOrderdelImg)->img_name;
        $pdf->quantity = $invoiceDetail->unit_quantity;
        $pdf->stock = optional($detail->material)->product_name;
        $pdf->printing = function_exists('getFinishesFromQueryDetail')
            ? getFinishesFromQueryDetail($detail)
            : null;
        $pdf->finishing = function_exists('getExtraFinishesFromQueryDetail')
            ? getExtraFinishesFromQueryDetail($detail)
            : null;
        $pdf->name = $detail->job_name;
        $pdf->designer_name = null;
        $pdf->design_type = 'Design';
        $pdf->user_id = $invoice->sale_rep;
        $pdf->no_of_sku = $detail->no_of_qty;
        $pdf->invoice_id = $invoice->id;
        $pdf->detail_id = $invoiceDetail->id;
        $pdf->design_status = 1;
        $pdf->status = 0;
        $pdf->product = $detail->image;
        $pdf->product_type = 1;
        $pdf->dimension = $detail->dimension;

        if (!empty($designFile)) {
            $pdf->file = $designFile;
        }

        $pdf->save();

        $log = new LogsPdf();
        $log->pdf_id = $pdf->id;
        $log->user_id = Auth::id() ?? $invoice->sale_rep;
        $log->user_type = optional(optional(Auth::user())->role)->name ?? 'api';
        $log->status = 'created';
        $log->save();

        $invoiceDetail->pdf_id = $pdf->id;
        $invoiceDetail->pdf_status = 0;
        $invoiceDetail->save();

        return $pdf;
    }

    private function createCustomerOrderFromWorkOrder(
        Pdf $pdf,
        UsCustomerOrderLatestDetails $detail,
        UsCustomerOrderLastest $rfq
    ): UsCustomerOrder {
        $invoiceDetail = InvoiceDetail::with('invoice_main')
            ->where('pdf_id', $pdf->id)
            ->first();

        if (!$invoiceDetail) {
            throw new \RuntimeException('Invoice detail not found for customer order.');
        }

        if (function_exists('unlinkDesignFromQueryDetail')) {
            unlinkDesignFromQueryDetail($detail->id);
        }

        $detail->loadMissing(['sku_all', 'usOrderdelImg', 'material', 'all_finishing.finish_name']);

        $finishes = function_exists('getFinishesFromQueryDetail')
            ? getFinishesFromQueryDetail($detail)
            : null;
        $extraFinishes = function_exists('getExtraFinishesFromQueryDetail')
            ? getExtraFinishesFromQueryDetail($detail)
            : null;

        $saleRep = Representative::where('user_id', $rfq->sale_representative_id)->first();
        $selectedTier = (int) ($invoiceDetail->selectedtier ?: 1);
        $skuQtyColumn = 'sku_qty' . $selectedTier;
        $skuQty = json_decode($detail->{$skuQtyColumn} ?? '[]', true) ?: [];

        // Fallback to tier 1 if selected tier qty does not match invoice qty.
        if (array_sum($skuQty) != (int) $invoiceDetail->unit_quantity) {
            $skuQty = json_decode($detail->sku_qty1 ?? '[]', true) ?: [];
        }

        $orderType = (int) $detail->type;
        $adjustedQtys = $skuQty;
        if ($orderType < 5) {
            $adjustedQtys = array_map(function ($qty) {
                $usedQty = max(1, $qty * 0.02);
                $addQty = min(100, $usedQty);
                return (int) ($qty + $addQty);
            }, $skuQty);
        }

        $order = new UsCustomerOrder();
        $order->ref_order_id = ((int) UsCustomerOrder::max('ref_order_id')) + 1;
        $order->job_date = $rfq->job_date;
        $order->expected_delivery_date = $rfq->job_date;
        $order->customer_id = $rfq->customer_id;
        $order->sale_representative_id = $saleRep->id ?? null;
        $order->sale_rep = $rfq->sale_representative_id;
        $order->special_requirement = $pdf->design_attribute;
        $order->dimension = $detail->dimension;
        $order->image = $detail->image;
        $order->glass = $finishes;
        $order->cut = $extraFinishes;
        $order->country = $detail->production_country;
        $order->order_no = $invoiceDetail->order_no ?: $detail->order_no;
        $order->type = 5;
        $order->unit = 'mm';
        $order->sku_name = $detail->sku_name;
        $order->sku_qty = json_encode(array_values($adjustedQtys));
        $order->thickness_micro = $detail->thickness_micro;
        $order->thickness_mil = $detail->thickness_mil;
        $order->direction = $detail->direction;
        $order->core_dia = $detail->core_dia;
        $order->no_of_label_per_roll = $detail->no_of_label_per_roll;
        $order->label_type = $detail->label_type;
        $order->blister_count = $detail->blister_count;
        $order->mold_count = $detail->mold_count;
        $order->pdf_id = $pdf->id;
        $order->invoice_detail_id = $invoiceDetail->id;
        $order->inv_no = $invoiceDetail->invoice_id;
        $order->plan_id = $invoiceDetail->plan_id;
        $order->shipping_id = $invoiceDetail->ship_to;
        $order->change_shipment = 1;
        $order->shipment_status = 1;
        $order->customer_qty = $detail->{$skuQtyColumn};
        $order->save();

        if (function_exists('getReprintOrderId')) {
            $reprintOrderId = getReprintOrderId($order->id);
            if ($reprintOrderId) {
                DB::table('us_customer_order')->where('id', $order->id)->update([
                    'reprint_order_id' => $reprintOrderId,
                ]);
            }
        }

        $skuRows = $detail->sku_all;
        if ($skuRows->isEmpty()) {
            throw new \RuntimeException('No SKU rows found for customer order.');
        }

        foreach ($skuRows->values() as $key => $sku) {
            $orderSku = new OrderSkuName();
            $orderSku->order_id = $order->id;
            $orderSku->name = $sku->name;
            $orderSku->qty = $adjustedQtys[$key] ?? 0;
            $orderSku->ComponentName = $sku->ComponentName;
            $orderSku->save();

            $orderSku->id_ref = 'P247-' . $order->ref_order_id . '-' . $orderSku->id;
            $orderSku->save();

            if (!empty($sku->ComponentName)) {
                $parts = explode('_', $sku->ComponentName);
                $skuId = $parts[1] ?? null;
                if ($skuId !== null) {
                    InvoicePlacedObject::where('order_no', $order->order_no)
                        ->where('sku_id', $skuId)
                        ->update(['order_sku_id' => $orderSku->id]);
                }
            }
        }

        $orderDetails = new UsCustomerOrderDetails();
        $orderDetails->job_name = $detail->job_name;
        $orderDetails->us_customer_order_id = $order->id;
        $orderDetails->board_id = $detail->board_id;
        $orderDetails->pdf_id = $pdf->id;
        $orderDetails->invoice_detail_id = $invoiceDetail->id;

        (new OrderFormService())->syncOrderFormDetailColumnSave($orderDetails, $detail);
        $orderDetails->save();

        return $order;
    }
}
