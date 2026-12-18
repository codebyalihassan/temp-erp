<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ActiveScope;
use App\Models\BusinessCompany;
use App\Models\ChinaAiUnitCostApiLog;
use App\Models\Customer;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderMaterial;
use App\Models\User;
use App\Services\ChinaAiUnitCostQueryService;
use App\UpsShipmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class QuotePdfController extends Controller
{
    /**
     * Existing quote PDF by saved quote/query id.
     * Optional: ?turnaround_time=…&tier=1|2|3 to apply China AI log pricing onto that quote.
     */
    public function show(Request $request, $id, ChinaAiUnitCostQueryService $queryService): Response
    {
        $params = $request->query();
        if (array_key_exists('turnaround_time', $params) || array_key_exists('tier', $params)) {
            $resolved = $this->resolveTurnaroundAndTier($params);
            if ($resolved instanceof Response) {
                return $resolved;
            }

            try {
                $selected = $queryService->selectPricingOption(
                    (int) $id,
                    $resolved['turnaround'],
                    $resolved['tier']
                );
            } catch (HttpException $e) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], $e->getStatusCode());
            }
            $quote = $selected['quote'];
            $details = collect([$selected['detail']]);
        } else {
            $quote = UsCustomerOrderLastest::with('customer', 'sale_represent')->find($id);
            if (!$quote) {
                return response()->json(['status' => 'error', 'message' => 'Quote not found.'], 404);
            }

            $details = UsCustomerOrderLatestDetails::with('material', 'shipmentService')
                ->where('us_customer_order_id', $quote->id)->orderBy('id')->get();
            if ($details->isEmpty()) {
                return response()->json(['status' => 'error', 'message' => 'This quote has no projects.'], 404);
            }
        }

        return $this->streamQuotePdf($request, $quote, $details);
    }

    /**
     * Quote PDF by china-ai/unit-cost reference_id — same PDF output as show().
     * Required: ?turnaround_time=…  Optional: &tier=1|2|3 (default 1)
     */
    public function showByReference(Request $request, $referenceId, ChinaAiUnitCostQueryService $queryService): Response
    {
        $resolved = $this->resolveTurnaroundAndTier($request->query());
        if ($resolved instanceof Response) {
            return $resolved;
        }

        $log = ChinaAiUnitCostApiLog::find((int) $referenceId);
        if (!$log) {
            return response()->json(['status' => 'error', 'message' => 'Reference not found.'], 404);
        }
        if ((int) $log->response_status !== 200 || $log->query_error) {
            return response()->json([
                'status' => 'error',
                'message' => 'No completed pricing is available for this reference.',
            ], 409);
        }

        // Legacy logs that still created a quote — reuse the exact DB path.
        if ($log->query_id) {
            try {
                $selected = $queryService->selectPricingOption(
                    (int) $log->query_id,
                    $resolved['turnaround'],
                    $resolved['tier']
                );
            } catch (HttpException $e) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], $e->getStatusCode());
            }

            return $this->streamQuotePdf($request, $selected['quote'], collect([$selected['detail']]));
        }

        try {
            [$quote, $detail] = $this->hydrateQuoteFromLog($log, $resolved['turnaround'], $resolved['tier']);
        } catch (HttpException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return $this->streamQuotePdf($request, $quote, collect([$detail]));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{turnaround: string, tier: int}|Response
     */
    private function resolveTurnaroundAndTier(array $params): array|Response
    {
        if (!array_key_exists('tier', $params) || $params['tier'] === null || $params['tier'] === '') {
            $params['tier'] = 1;
        }

        $validator = Validator::make($params, [
            'turnaround_time' => ['required', 'string', 'max:100'],
            'tier' => ['nullable', 'integer', 'between:1,3'],
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        $normalize = static fn (string $time) => strtolower(trim(preg_replace('/\s*[-–—]\s*|\s+/u', ' ', $time)));
        $allowed = ChinaAiUnitCostQueryService::selectableTurnaroundTimes();
        $options = array_map($normalize, $allowed);
        $matchIndex = array_search($normalize((string) $params['turnaround_time']), $options, true);
        if ($matchIndex === false) {
            return response()->json([
                'status' => 'error',
                'errors' => ['turnaround_time' => ['Use one of: ' . implode(', ', $allowed) . '.']],
            ], 422);
        }

        return [
            'turnaround' => $allowed[$matchIndex],
            'tier' => (int) ($params['tier'] ?? 1),
        ];
    }

    /**
     * @return array{0: UsCustomerOrderLastest, 1: UsCustomerOrderLatestDetails}
     */
    private function hydrateQuoteFromLog(ChinaAiUnitCostApiLog $log, string $turnaround, int $tier): array
    {
        $options = $log->calculation['pricing_options'] ?? [];
        $option = collect(is_array($options) ? $options : [])->firstWhere('turnaround_time', $turnaround);
        $tiers = is_array($option['tiers'] ?? null) ? $option['tiers'] : [];
        $selected = $this->findTierPrice($tiers, $tier);
        if (!isset($selected['unit_cost'], $selected['total_price'])) {
            throw new HttpException(409, 'Pricing is unavailable for the selected turnaround and tier.');
        }

        $info = is_array($log->query_info) ? $log->query_info : [];
        $requestPayload = is_array($log->request_payload) ? $log->request_payload : [];

        $quote = new UsCustomerOrderLastest();
        $quote->id = (int) $log->id;
        // Query No = (reference_id + 1000)-YYYY-MM from log created_at (via order_ref accessor)
        $quote->ref_order_id = (int) $log->id + 1000;
        $quote->job_date = $log->created_at ?? now();
        $quote->quote_by = 0;
        $quote->sale_representative_id = $log->sale_representative_id
            ?? ($info['sale_representative_id'] ?? null);

        $customerId = $log->customer_id ?? ($info['customer_id'] ?? null);
        $customer = $customerId ? Customer::withoutGlobalScope('is_dispute')->find($customerId) : null;
        if (!$customer) {
            $customerInfo = is_array($info['customer'] ?? null)
                ? $info['customer']
                : (is_array($requestPayload['customer'] ?? null) ? $requestPayload['customer'] : []);
            $customer = new Customer();
            $customer->company_name = $customerInfo['company_name']
                ?? $customerInfo['name']
                ?? null;
            $customer->company_id = (int) ($customerInfo['company_id'] ?? 1);
            $customer->country_id = isset($customerInfo['country_id']) ? (int) $customerInfo['country_id'] : null;
        }
        $quote->setRelation('customer', $customer);

        $saleRep = $quote->sale_representative_id
            ? User::withoutGlobalScope(ActiveScope::class)->find($quote->sale_representative_id)
            : null;
        $quote->setRelation('sale_represent', $saleRep);

        $detail = new UsCustomerOrderLatestDetails();
        $detail->job_name = $info['job_name']
            ?? $requestPayload['job_name']
            ?? ($info['product'] ?? 'Quote');
        $detail->no_of_qty = (int) ($info['no_of_skus'] ?? $log->no_of_skus ?? 1);
        $detail->dimension = json_encode(array_values($info['dimension'] ?? $log->dimension ?? []));
        $detail->sku_qty1 = json_encode($this->asList($info['sku_qty1'] ?? $log->sku_qty1));
        $detail->sku_qty2 = json_encode($this->asList($info['sku_qty2'] ?? $log->sku_qty2));
        $detail->sku_qty3 = json_encode($this->asList($info['sku_qty3'] ?? $log->sku_qty3));
        $detail->first = json_encode($this->asList($info['first'] ?? $log->first));
        $detail->pasting = json_encode($this->asList($info['pasting'] ?? $log->pasting));
        $detail->glass = json_encode($this->asList($info['glass'] ?? $log->glass));
        $detail->extra_finishes = json_encode($this->asList($info['extra_finishes'] ?? $log->extra_finishes));
        $detail->bossing = json_encode([]);
        $detail->barrier_material = json_encode([]);
        $detail->cut = json_encode([]);
        $detail->zipper = $info['zipper'] ?? null;
        $detail->hanghole = (int) ($info['hanghole'] ?? $log->hanghole ?? 0);
        $detail->tear_notch = (int) ($info['tear_notch'] ?? $log->tear_notch ?? 0);
        $detail->quote_by = 0;

        $serviceId = array_search($turnaround, ChinaAiUnitCostQueryService::SHIPMENT_OPTIONS, true);
        if ($serviceId === false) {
            $serviceId = (int) ($info['shipment_service_id'] ?? $log->shipment_service_id ?? 9);
        }
        $detail->ups_service = (int) $serviceId;
        $detail->time = $turnaround;
        $detail->selected_tier = json_encode([$tier]);

        $selectedSource = $selected['source'] ?? 'china';
        $detail->production_country = in_array($selectedSource, ['usa', 'usa_22_day'], true) ? 3 : 2;

        foreach ([1, 2, 3] as $number) {
            $price = $this->findTierPrice($tiers, $number);
            if ($price === null) {
                continue;
            }
            $unit = isset($price['unit_cost']) ? (string) $price['unit_cost'] : null;
            $total = isset($price['total_price']) ? (string) (int) round((float) $price['total_price']) : null;
            $detail->{'unit_cost' . $number} = $unit;
            $detail->{'actual_cost' . $number} = $unit;
            $detail->{'final_unit_price' . $number} = $unit;
            $detail->{'price' . $number} = $total;
            $detail->{'final_price' . $number} = $total;
        }

        $materialId = (int) ($info['material_id'] ?? $log->material_id ?? 0);
        $material = $materialId > 0 ? UsOrderMaterial::find($materialId) : null;
        $detail->setRelation('material', $material);
        $detail->setRelation(
            'shipmentService',
            UpsShipmentService::find((int) $detail->ups_service)
        );

        return [$quote, $detail];
    }

    /**
     * @param  Collection<int, UsCustomerOrderLatestDetails>  $details
     */
    private function streamQuotePdf(Request $request, UsCustomerOrderLastest $quote, Collection $details): Response
    {
        $companyId = $request->query('new_quote') === '1' ? 2 : (int) ($quote->customer?->company_id ?: 1);
        $company = BusinessCompany::find($companyId);
        $logo = resolveCommercialInvoiceImagePath($company?->logo)
            ?? ($companyId === 1 ? public_path('images/newlogo.jpeg') : null);
        $badges = array_filter([
            resolveCommercialInvoiceImagePath($company?->usa_member_logo),
            resolveCommercialInvoiceImagePath($company?->bbb_member_logo),
        ]);

        $pages = $details->map(fn (UsCustomerOrderLatestDetails $detail) => $this->projectPage($quote, $detail));
        $filename = preg_replace('/[^A-Za-z0-9-]/', '-', (string) $quote->order_ref) . '.pdf';

        $response = Pdf::loadView('vendor.voyager.query-to-quotation.api-pdf', compact('quote', 'pages', 'logo', 'badges'))
            ->setPaper('letter', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->stream($filename);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    private function projectPage(UsCustomerOrderLastest $quote, UsCustomerOrderLatestDetails $detail): array
    {
        $selectedTiers = array_map('intval', $this->decodeList($detail->selected_tier));
        $tiers = [];
        foreach (array_intersect([1, 2, 3], $selectedTiers ?: [1, 2, 3]) as $tier) {
            $tiers[] = [
                'quantity' => array_sum($this->decodeList($detail->{'sku_qty' . $tier})),
                'unit_cost' => $detail->{'final_unit_price' . $tier} ?? $detail->{'unit_cost' . $tier},
                'total' => $detail->{'final_price' . $tier} ?? $detail->{'price' . $tier},
            ];
        }

        $dimensions = array_map(
            fn ($dimension) => round((float) $dimension, 4) . ' Inch',
            array_filter($this->decodeList($detail->dimension), 'is_numeric')
        );

        // Legacy quote helpers expect JSON strings or arrays, including on rows that store NULL.
        $finishingDetail = clone $detail;
        foreach (['first', 'pasting', 'bossing', 'barrier_material', 'cut', 'glass', 'extra_finishes'] as $field) {
            $finishingDetail->$field = $this->decodeList($detail->$field);
        }

        $quoteBy = (int) ($detail->quote_by ?? $quote->quote_by);

        return [
            'job_name' => $detail->job_name,
            'sku_count' => $detail->no_of_qty ?? 1,
            'turnaround_label' => quoteTurnaroundTimeLabel($detail->ups_service),
            'turnaround' => $detail->time,
            'shipping' => in_array((int) $detail->ups_service, [5, 10], true)
                ? $detail->shipmentService?->service : 'DAP (Delivered At Place)',
            'stock' => $detail->material?->product_name,
            'size' => implode(' × ', $dimensions),
            'finishes' => mb_strtoupper($finishingDetail->finishes_data),
            'extra_finishes' => mb_strtoupper($finishingDetail->extra_finishes_data),
            'signature' => match ($quoteBy) {
                1 => 'H.E',
                17 => 'S M.',
                0 => '',
                default => 'S M',
            },
            'tiers' => $tiers,
        ];
    }

    /**
     * @param  array<int, array>  $tiers
     */
    private function findTierPrice(array $tiers, int $tier): ?array
    {
        foreach ($tiers as $index => $price) {
            if (!is_array($price)) {
                continue;
            }
            $number = (int) ($price['tier'] ?? ($index + 1));
            if ($number === $tier) {
                return $price;
            }
        }

        return null;
    }

    private function asList(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? array_values($decoded) : [];
        }

        return [];
    }

    private function decodeList(mixed $value): array
    {
        $decoded = is_string($value) ? json_decode($value, true) : $value;

        return is_array($decoded) ? array_values($decoded) : [];
    }
}
