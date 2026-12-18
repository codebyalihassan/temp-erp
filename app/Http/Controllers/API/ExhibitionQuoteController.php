<?php

namespace App\Http\Controllers\API;

use App\FinishingAttribute;
use App\FinishingOption;
use App\Http\Controllers\Controller;
use App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl;
use App\Models\Customer;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\Models\UsOrderMaterial;
use App\Pdf;
use App\Project;
use App\QueryDetailFinishing;
use App\SkuName;
use App\Traits\order;
use App\UpsShipmentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class ExhibitionQuoteController extends Controller
{
    use order;

    

    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'zoho_crm_user_id' => 'required|string',
            'product_id' => 'nullable|integer|exists:us_customer_order_img,id',
            'created_at' => 'nullable|date',
            'created_from' => 'nullable|date',
            'created_to' => 'nullable|date',
            'quoted_at' => 'nullable|date',
            'quoted_from' => 'nullable|date',
            'quoted_to' => 'nullable|date',
            'limit' => 'nullable|integer|min:1|max:100',
            'skip' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $zohoCrmUserId = (string) $request->zoho_crm_user_id;
        $adminZohoCrmUserId = '6374650000001238019';
        $skipZohoFilter = $zohoCrmUserId === $adminZohoCrmUserId;

        $saleRep = null;
        if (!$skipZohoFilter) {
            $saleRep = User::where('zoho_client_id', $zohoCrmUserId)->first();
            if (!$saleRep) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sale representative not found for zoho_crm_user_id.',
                ], 422);
            }
        }

        $limit = (int) ($request->input('limit', 20));
        $skip = (int) ($request->input('skip', 0));

        $query = UsCustomerOrderLastest::query()
            ->with([
                'customer:id,name',
                'sale_represent:id,name,email,zoho_client_id',
                'order_Detail' => $this->orderDetailEagerLoad(),
            ])
            ->where(function ($q) {
                $q->where('additional_tags', 'like', '%Exhibition%')
                    ->orWhere('customer_id', '5485');
            });

        if ($saleRep) {
            $query->where('sale_representative_id', $saleRep->id);
        }

        if ($request->filled('product_id')) {
            $productId = (int) $request->product_id;
            $query->whereHas('order_Detail', function ($q) use ($productId) {
                $q->where('image', $productId);
            });
        }

        $createdFrom = $request->input('created_from', $request->input('created_at'));
        $createdTo = $request->input('created_to', $request->input('created_at'));
        if ($createdFrom) {
            $query->whereDate('created_at', '>=', $createdFrom);
        }
        if ($createdTo) {
            $query->whereDate('created_at', '<=', $createdTo);
        }

        $quotedFrom = $request->input('quoted_from', $request->input('quoted_at'));
        $quotedTo = $request->input('quoted_to', $request->input('quoted_at'));
        if ($quotedFrom) {
            $query->whereDate('quote_date', '>=', $quotedFrom);
        }
        if ($quotedTo) {
            $query->whereDate('quote_date', '<=', $quotedTo);
        }

        $total = (clone $query)->count();
        $quotes = $query->orderByDesc('id')->skip($skip)->limit($limit)->get();

        $data = $quotes->map(function (UsCustomerOrderLastest $quote) {
            return $this->formatQuote($quote);
        })->values();

        return response()->json([
            'success' => true,
            'total' => $total,
            'skip' => $skip,
            'limit' => $limit,
            'data' => $data,
        ]);
    }

    public function show(Request $request, $id)
    {
        $validator = Validator::make(array_merge($request->all(), ['id' => $id]), [
            'id' => 'required|integer|exists:us_customer_order_latests,id',
            'zoho_crm_user_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $zohoCrmUserId = (string) $request->zoho_crm_user_id;
        $adminZohoCrmUserId = '6374650000001238019';
        $skipZohoFilter = $zohoCrmUserId === $adminZohoCrmUserId;

        $saleRep = null;
        if (!$skipZohoFilter) {
            $saleRep = User::where('zoho_client_id', $zohoCrmUserId)->first();
            if (!$saleRep) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sale representative not found for zoho_crm_user_id.',
                ], 422);
            }
        }

        $query = UsCustomerOrderLastest::query()
            ->with([
                'customer:id,name',
                'sale_represent:id,name,email,zoho_client_id',
                'order_Detail' => $this->orderDetailEagerLoad(),
            ])
            ->where('id', (int) $id)
            ->where(function ($q) {
                $q->where('additional_tags', 'like', '%Exhibition%')
                    ->orWhere('customer_id', '5485');
            });

        if ($saleRep) {
            $query->where('sale_representative_id', $saleRep->id);
        }

        $quote = $query->first();
        if (!$quote) {
            return response()->json([
                'success' => false,
                'message' => 'Exhibition quote not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatQuote($quote),
        ]);
    }

    private function orderDetailEagerLoad(): \Closure
    {
        return function ($q) {
            $q->select(
                'id',
                'us_customer_order_id',
                'job_name',
                'image',
                'board_id',
                'pdf_id',
                'dimension',
                'sku_name',
                'sku_qty1',
                'sku_qty2',
                'sku_qty3',
                'selected_tier',
                'final_price1',
                'final_price2',
                'final_price3',
                'final_unit_price1',
                'final_unit_price2',
                'final_unit_price3'
            )->with([
                'usOrderdelImg:id,img_name',
                'material:id,product_name',
            ]);
        };
    }

    private function formatQuote(UsCustomerOrderLastest $quote): array
    {
        $statusOrder = (int) $quote->status_order;

        return [
            'rfq_id' => $quote->id,
            'rfq_ref' => $quote->order_ref,
            'job_name' => $quote->query_project_name,
            'status_order' => $statusOrder,
            'status' => $this->resolveQuoteStatusLabel($statusOrder),
            'created_at' => optional($quote->created_at)->toDateTimeString(),
            'quoted_at' => $quote->quote_date,
            'customer' => $quote->customer ? [
                'id' => $quote->customer->id,
                'name' => $quote->customer->name,
            ] : null,
            'sale_representative' => $quote->sale_represent ? [
                'id' => $quote->sale_represent->id,
                'name' => $quote->sale_represent->name,
                'zoho_crm_user_id' => $quote->sale_represent->zoho_client_id,
            ] : null,
            'details' => $quote->order_Detail->map(function ($detail) {
                return $this->formatDetail($detail);
            })->values(),
        ];
    }

    private function resolveQuoteStatusLabel(int $statusOrder): string
    {
        $labels = [
            -3 => 'Soft Edit',
            0 => 'Created',
            1 => 'Processing',
            2 => 'Manager Approval',
            3 => 'CEO Approval',
            4 => 'Quote Created',
            5 => 'Estimate',
            6 => 'Cancel',
        ];

        return $labels[$statusOrder] ?? 'Unknown';
    }

    private function formatDetail($detail): array
    {
        $selectedTiers = $this->resolveSelectedTiers($detail->selected_tier);

        $skuQtyByTier = [
            1 => json_decode($detail->sku_qty1, true),
            2 => json_decode($detail->sku_qty2, true),
            3 => json_decode($detail->sku_qty3, true),
        ];
        $finalPriceByTier = [
            1 => $detail->final_price1,
            2 => $detail->final_price2,
            3 => $detail->final_price3,
        ];
        $finalUnitPriceByTier = [
            1 => $detail->final_unit_price1,
            2 => $detail->final_unit_price2,
            3 => $detail->final_unit_price3,
        ];

        $payload = [
            'id' => $detail->id,
            'job_name' => $detail->job_name,
            'product_id' => $detail->image,
            'product_name' => optional($detail->usOrderdelImg)->img_name,
            'material_id' => $detail->board_id,
            'material_name' => optional($detail->material)->product_name,
            'pdf_id' => $detail->pdf_id,
            'dimension' => json_decode($detail->dimension, true),
            'sku_name' => json_decode($detail->sku_name, true),
            'selected_tiers' => $selectedTiers,
            'tiers' => [],
            'final_unit_price' => [],
        ];

        foreach ($selectedTiers as $tier) {
            $payload['sku_qty' . $tier] = $skuQtyByTier[$tier] ?? null;
            $payload['final_price' . $tier] = $finalPriceByTier[$tier] ?? null;
            $payload['final_unit_price' . $tier] = $finalUnitPriceByTier[$tier] ?? null;
            $payload['final_unit_price'][] = $finalUnitPriceByTier[$tier] ?? null;
            $payload['tiers'][] = [
                'tier' => $tier,
                'sku_qty' => $skuQtyByTier[$tier] ?? null,
                'final_price' => $finalPriceByTier[$tier] ?? null,
                'final_unit_price' => $finalUnitPriceByTier[$tier] ?? null,
            ];
        }

        return $payload;
    }

    private function resolveSelectedTiers($selectedTierRaw): array
    {
        $selectedTiers = [];
        if (is_string($selectedTierRaw) && $selectedTierRaw !== '') {
            $decoded = json_decode($selectedTierRaw, true);
            if (is_array($decoded)) {
                $selectedTiers = $decoded;
            }
        } elseif (is_array($selectedTierRaw)) {
            $selectedTiers = $selectedTierRaw;
        }

        $selectedTiers = array_values(array_unique(array_filter(array_map('intval', $selectedTiers), function ($tier) {
            return in_array($tier, [1, 2, 3], true);
        })));

        return !empty($selectedTiers) ? $selectedTiers : [1, 2, 3];
    }

    public function update()
    {
        return $this->notAuthorized();
    }

    public function destroy()
    {
        return $this->notAuthorized();
    }

    private function notAuthorized()
    {
        return response()->json([
            'success' => false,
            'message' => 'Not authorized',
        ], 403);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer' => 'required|array',
            'customer.name' => 'nullable|string',
            'customer.email' => 'nullable|email',
            'customer.company_name' => 'nullable|string',
            'customer.phone' => 'nullable|string',
            'customer.phone_no' => 'nullable|string',
            'customer.address' => 'nullable|string',
            'customer.city' => 'nullable|string',
            'customer.state' => 'nullable|string',
            'customer.zipcode' => 'nullable|string',
            'customer.country' => 'nullable|string',
            'customer.exhibition_app_ref_no' => 'required|string',
            'customer.exhibition_name' => 'required|string',
            'zoho_crm_user_id' => 'required|string',
            'product_id' => 'required|exists:us_customer_order_img,id',
            'material_id' => 'required|exists:us_order_materials,id',
            'finish_ids' => 'nullable|array',
            'finish_ids.*' => 'integer|exists:finishing_options,id',
            'job_name' => 'required|string',
            'dimensions' => 'required|array',
            'micron' => 'nullable|numeric',
            'skus' => 'required|array|min:1',
            'skus.*.name' => 'required|string',
            'skus.*.quantities' => 'required|array|size:3',
            'skus.*.quantities.*' => 'numeric|min:1',
        ]);

        $validator->after(function ($validator) use ($request) {
            $customer = $request->input('customer', []);
            $email = trim((string) ($customer['email'] ?? ''));
            $phone = trim((string) ($customer['phone'] ?? $customer['phone_no'] ?? ''));
            if ($email === '' && $phone === '') {
                $validator->errors()->add('customer', 'Either customer email or phone is required.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        \Log::info('Exhibition Quote Request', $request->all());

        $saleRep = User::where('zoho_client_id', $request->zoho_crm_user_id)->first();
        $product = UsCustomerOrderImg::find($request->product_id);
        $material = UsOrderMaterial::find($request->material_id);

        if (!$saleRep) {
            return response()->json([
                'success' => false,
                'message' => 'Sale representative not found for zoho_crm_user_id.',
            ], 422);
        }

        if (!$product || !$material) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid product or material.',
            ], 422);
        }

        $controllerl = app(UsCustomerOrderControllerl::class);

        DB::beginTransaction();
        try {
            $customer = $this->resolveCustomer($request->input('customer', []), (int) $saleRep->id);
            $project = $this->createProject($request, $customer, (int) $saleRep->id);
            $rfq = $this->createRfq($request, $customer, (int) $saleRep->id, $project);
            $detail = $this->createRfqDetail($request, $rfq, $product, $material);
            $pdf = $this->createCad($rfq, $detail, $product);
            $this->attachFinishes($detail, $request->input('finish_ids', []));
            $this->attachSkus($detail, $request->input('skus', []));

            $controllerl->checkProductType($rfq);

            $rfq->status_order = 2;
            $rfq->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Exhibition quote created and sent to Manager Approval.',
                'data' => [
                    'customer_id' => $customer->id,
                    'project_id' => $project->id,
                    'project_no' => $project->project_no,
                    'sale_representative_id' => $saleRep->id,
                    'rfq_id' => $rfq->id,
                    'rfq_ref' => $rfq->order_ref,
                    'query_detail_id' => $detail->id,
                    'pdf_id' => $pdf->id,
                    'pdf_serial' => $pdf->serial,
                    'status_order' => (int) $rfq->status_order,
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

    private function resolveCustomer(array $info, int $saleRepId): Customer
    {
        $this->ensureExhibitionAppRefColumn();
        $email = strtolower(trim((string) ($info['email'] ?? '')));
        $phone = trim((string) ($info['phone'] ?? $info['phone_no'] ?? ''));

        $customer = null;
        if ($email !== '') {
            $customer = Customer::whereRaw('LOWER(email) = ?', [$email])->first();
        }
        if (!$customer && $phone !== '') {
            $customer = Customer::where('phone_no', $phone)->first();
        }

        if (!$customer) {
            $customer = new Customer();
            $customer->currency_id = 2;
            $customer->country_id = 2;
            $customer->status_active = 1;
            $customer->company_id = 1;
            $customer->sale_representative = $saleRepId;
            $customer->lead_source = 'exhibition-app';
        }

        $customer->name = $info['name'] ?? $customer->name;
        $customer->company_name = $info['company_name'] ?? $customer->company_name;
        if ($email !== '') {
            $customer->email = $info['email'];
        }
        if ($phone !== '') {
            $customer->phone_no = $phone;
        }
        $customer->address = $info['address'] ?? $customer->address;
        $customer->city = $info['city'] ?? $customer->city;
        $customer->state = $info['state'] ?? $customer->state;
        $customer->zipcode = $info['zipcode'] ?? $customer->zipcode;
        $customer->type = $info['country'] ?? $customer->type ?? 'USA';
        $customer->lead_source = 'exhibition-app';
        $customer->exhibition_app_ref_no = $info['exhibition_app_ref_no'];
        $customer->save();

        return $customer;
    }

    private function ensureExhibitionAppRefColumn(): void
    {
        if (Schema::hasTable('customers') && !Schema::hasColumn('customers', 'exhibition_app_ref_no')) {
            Schema::table('customers', function ($table) {
                $table->string('exhibition_app_ref_no')->nullable();
            });
        }
    }

    private function createProject(Request $request, Customer $customer, int $saleRepId): Project
    {
        $project = new Project();
        $project->serial = generateUniqueSerialForProject();
        $project->project_name = $request->input('customer.exhibition_name') ?: $request->job_name;
        $project->project_no = "P-Exhibition";
        $project->user_id = $saleRepId;
        $project->customer_id = $customer->zoho_ref_id ?: $customer->id;
        $project->date = Carbon::now()->format('Y-m-d');
        $project->save();

        return $project;
    }

    private function createRfq(Request $request, Customer $customer, int $saleRepId, Project $project): UsCustomerOrderLastest
    {
        $rfq = new UsCustomerOrderLastest();
        $rfq->job_date = Carbon::now()->format('Y-m-d');
        $rfq->customer_id = $customer->id;
        $rfq->project_id = $project->id;
        $rfq->sale_representative_id = $saleRepId;
        $rfq->query_project_name = $request->job_name;
        $rfq->ref_order_id = ((int) UsCustomerOrderLastest::max('ref_order_id')) + 1;
        $rfq->status_order = 2;
        $rfq->status_active = 1;
        $rfq->status_for_die = 2;
        $rfq->quick_quote = 1;
        $exhibitionName = $request->input('customer.exhibition_name') ?? 'Exhibition';
        $rfq->additional_tags = json_encode([$exhibitionName,"Developer Testing"]);
        $rfq->save();

        return $rfq;
    }

    private function createRfqDetail(Request $request, UsCustomerOrderLastest $rfq, UsCustomerOrderImg $product, UsOrderMaterial $material): UsCustomerOrderLatestDetails
    {
        $skus = $request->input('skus', []);
        $noOfSku = count($skus);
        $dimensionValues = $this->mapDimensionsToProduct($product, $request->input('dimensions', []));

        $skuNames = [];
        $skuQty1 = [];
        $skuQty2 = [];
        $skuQty3 = [];

        foreach ($skus as $sku) {
            $quantities = array_values($sku['quantities'] ?? []);
            $skuNames[] = $sku['name'];
            $skuQty1[] = (int) ($quantities[0] ?? 0);
            $skuQty2[] = (int) ($quantities[1] ?? 0);
            $skuQty3[] = (int) ($quantities[2] ?? 0);
        }

        $upsService = UpsShipmentService::find(9);
        $micron = $request->input('micron', $request->input('thickness_micro', 80));

        $detail = new UsCustomerOrderLatestDetails();
        $detail->us_customer_order_id = $rfq->id;
        $detail->job_name = $request->job_name;
        $detail->board_id = $material->id;
        $detail->image = $product->id;
        $detail->type = 2;
        $detail->production_country = 2;
        $detail->unit = 'mm';
        $detail->dimension = json_encode(array_values($dimensionValues));
        $detail->no_of_qty = $noOfSku;
        $detail->sku_name = json_encode($skuNames);
        $detail->sku_qty1 = json_encode($skuQty1);
        $detail->sku_qty2 = json_encode($skuQty2);
        $detail->sku_qty3 = json_encode($skuQty3);
        $detail->selected_tier = json_encode([1, 2, 3]);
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
            // Area calc can fail without full finish/setup.
        }

        return $detail->fresh(['usOrderdelImg', 'material', 'all_finishing.finish_name']);
    }

    private function createCad(UsCustomerOrderLastest $rfq, UsCustomerOrderLatestDetails $detail, UsCustomerOrderImg $product): Pdf
    {
        if ((int) $product->type === 2 && empty($product->dieline_id)) {
            throw new \InvalidArgumentException('Please select a product that has a dieline.');
        }

        $requestType = (int) $detail->type;
        $parentId = getCadParentId($rfq->id);

        $pdf = new Pdf();
        $pdf->product_type = $requestType == 1 ? 2 : ($requestType == 2 ? 1 : $requestType);
        $pdf->product = $product->id;
        $pdf->customer_id = $rfq->customer_id;
        $pdf->user_id = $rfq->sale_representative_id;
        $pdf->dimension = $detail->dimension;
        $pdf->dieline_type = 1;
        $pdf->p_id = $parentId;
        $pdf->send_to_dieline = 3;
        $pdf->name = $detail->job_name;
        $pdf->serial = generateUniqueSerialForPdf();
        $pdf->is_auto = 1;
        $pdf->area_auto = 1;
        $pdf->save();

        if ($requestType == 1) {
            $detail->process_auto = 1;
            $detail->area_required = 1;
        }
        $detail->pdf_id = $pdf->id;
        $detail->save();

        return $pdf;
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

        $finishingOptions = FinishingOption::whereIn('id', $finishIds)
            ->where('file_type', 1)
            ->get();

        $validFinishIds = $finishingOptions->pluck('id')->all();
        $invalid = array_diff($finishIds, $validFinishIds);
        if (!empty($invalid)) {
            throw new \InvalidArgumentException(
                'Invalid finish_ids for exhibition quote (file_type 1): ' . implode(', ', $invalid)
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

    private function attachSkus(UsCustomerOrderLatestDetails $detail, array $skus): void
    {
        foreach (array_values($skus) as $i => $skuRow) {
            $quantities = array_values($skuRow['quantities'] ?? []);
            $sku = new SkuName();
            $sku->query_detail_id = $detail->id;
            $sku->name = $skuRow['name'] ?? ('SKU ' . ($i + 1));
            $sku->tier1 = (int) ($quantities[0] ?? 0);
            $sku->tier2 = (int) ($quantities[1] ?? 0);
            $sku->tier3 = (int) ($quantities[2] ?? 0);
            $sku->ComponentName = $detail->order_no . '_' . ($i + 1);
            $sku->save();
        }
    }
}
