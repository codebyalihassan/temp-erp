<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\MylorPlan;
use App\Services\MylorBagForUsaPricing;
use App\Services\MylorBagPricing;
use App\Services\UsaOrderDynamicJobsPricingService;
use App\Services\UsaOrderPricingService;
use App\XmlMachine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UsaOrderPricingController extends Controller
{
    public function calculate(Request $request, $orderNo): JsonResponse
    {
        $customerOrder = $this->resolveCustomerOrder((string) $orderNo);

        if (!$customerOrder) {
            return response()->json([
                'status'  => false,
                'message' => 'Order not found in us_customer_order for order no: ' . $orderNo,
            ], 404);
        }

        $query = $this->resolveQueryFromCustomerOrder($customerOrder);

        if (!$query) {
            return response()->json([
                'status'             => false,
                'message'            => 'Linked pricing query not found for this order.',
                'customer_order_id'  => $customerOrder->id,
                'customer_order_ref' => $customerOrder->order_ref,
            ], 404);
        }

        $firstDetail = $query->order_Detail->first();
        if (!$firstDetail) {
            return response()->json([
                'status'             => false,
                'message'            => 'Linked query has no line items.',
                'customer_order_ref' => $customerOrder->order_ref,
            ], 422);
        }

        if ((int) $firstDetail->type !== 2) {
            return response()->json([
                'status'             => false,
                'message'            => 'USA pricing is only available for Mylar bag orders (type 2).',
                'customer_order_ref' => $customerOrder->order_ref,
                'query_ref'          => $query->order_ref,
                'type'               => (int) $firstDetail->type,
            ], 422);
        }

        $tierByDetail = $this->resolveInvoicedTiersByDetail($customerOrder);

        $payload = app(UsaOrderPricingService::class)->buildWithLogs($query->id, $tierByDetail);

        if (empty($payload['status'])) {
            $payload['customer_order_id']  = $customerOrder->id;
            $payload['customer_order_ref'] = $customerOrder->order_ref;
            $payload['query_id']           = $query->id;
            $payload['query_ref']          = $query->order_ref;

            return response()->json($payload, 422);
        }

        $payload['customer_order_id']  = $customerOrder->id;
        $payload['customer_order_ref'] = $customerOrder->order_ref;
        $payload['query_id']           = $query->id;
        $payload['query_ref']          = $query->order_ref;

        return response()->json($payload);
    }

    public function machineRates(Request $request, $orderNo): JsonResponse
    {
        $customerOrder = $this->resolveCustomerOrder((string) $orderNo);

        if (!$customerOrder) {
            return response()->json([
                'status'  => false,
                'message' => 'Order not found in us_customer_order for order no: ' . $orderNo,
            ], 404);
        }

        $query = $this->resolveQueryFromCustomerOrder($customerOrder);

        if (!$query) {
            return response()->json([
                'status'             => false,
                'message'            => 'Linked pricing query not found for this order.',
                'customer_order_id'  => $customerOrder->id,
                'customer_order_ref' => $customerOrder->order_ref,
            ], 404);
        }

        $firstDetail = $query->order_Detail->first();
        if (!$firstDetail) {
            return response()->json([
                'status'             => false,
                'message'            => 'Linked query has no line items.',
                'customer_order_ref' => $customerOrder->order_ref,
            ], 422);
        }

        if ((int) $firstDetail->type !== 2) {
            return response()->json([
                'status'             => false,
                'message'            => 'Machine rate comparison is only available for Mylar bag orders (type 2).',
                'customer_order_ref' => $customerOrder->order_ref,
                'query_ref'          => $query->order_ref,
                'type'               => (int) $firstDetail->type,
            ], 422);
        }

        $tierByDetail = $this->resolveInvoicedTiersByDetail($customerOrder);

        $payload = app(UsaOrderPricingService::class)->buildMachineRates($query->id, $tierByDetail);

        if (empty($payload['status'])) {
            $payload['customer_order_id']  = $customerOrder->id;
            $payload['customer_order_ref'] = $customerOrder->order_ref;
            $payload['query_id']           = $query->id;
            $payload['query_ref']          = $query->order_ref;

            return response()->json($payload, 422);
        }

        $payload['customer_order_id']  = $customerOrder->id;
        $payload['customer_order_ref'] = $customerOrder->order_ref;
        $payload['query_id']           = $query->id;
        $payload['query_ref']          = $query->order_ref;

        return response()->json($payload);
    }

    public function calculateWithDynamicJobs(Request $request, $orderNo): JsonResponse
    {
        $customerOrder = $this->resolveCustomerOrder((string) $orderNo);

        if (!$customerOrder) {
            return response()->json([
                'status'  => false,
                'message' => 'Order not found in us_customer_order for order no: ' . $orderNo,
            ], 404);
        }

        $query = $this->resolveQueryFromCustomerOrder($customerOrder);

        if (!$query) {
            return response()->json([
                'status'             => false,
                'message'            => 'Linked pricing query not found for this order.',
                'customer_order_id'  => $customerOrder->id,
                'customer_order_ref' => $customerOrder->order_ref,
            ], 404);
        }

        $firstDetail = $query->order_Detail->first();
        if (!$firstDetail) {
            return response()->json([
                'status'             => false,
                'message'            => 'Linked query has no line items.',
                'customer_order_ref' => $customerOrder->order_ref,
            ], 422);
        }

        if ((int) $firstDetail->type !== 2) {
            return response()->json([
                'status'             => false,
                'message'            => 'USA pricing is only available for Mylar bag orders (type 2).',
                'customer_order_ref' => $customerOrder->order_ref,
                'query_ref'          => $query->order_ref,
                'type'               => (int) $firstDetail->type,
            ], 422);
        }

        $jobs = $request->input('jobs');
        if (!is_array($jobs) || empty($jobs)) {
            return response()->json([
                'status'  => false,
                'message' => 'jobs array is required in request body.',
            ], 422);
        }

        $tierByDetail = $this->resolveInvoicedTiersByDetail($customerOrder);

        $payload = app(UsaOrderDynamicJobsPricingService::class)->buildWithDynamicJobs(
            $query->id,
            $tierByDetail,
            $request->only(['jobs', 'size_used', 'total_ups_on_roll','repeat_size'])
        );

        if (empty($payload['status'])) {
            $payload['customer_order_id']  = $customerOrder->id;
            $payload['customer_order_ref'] = $customerOrder->order_ref;
            $payload['query_id']           = $query->id;
            $payload['query_ref']          = $query->order_ref;

            return response()->json($payload, 422);
        }

        $payload['customer_order_id']  = $customerOrder->id;
        $payload['customer_order_ref'] = $customerOrder->order_ref;
        $payload['query_id']           = $query->id;
        $payload['query_ref']          = $query->order_ref;

        return response()->json($payload);
    }

    /**
     * ColorWing planning cost sheet PDF (same layout as usa-order-pricing-plan).
     * POST /api/usa-order-pricing-plan/{orderNo}/dynamic-jobs?format=download
     */
    public function planWithDynamicJobs(Request $request, $orderNo)
    {
        $customerOrder = $this->resolveCustomerOrder((string) $orderNo);

        if (!$customerOrder) {
            return response()->json([
                'status'  => false,
                'message' => 'Order not found in us_customer_order for order no: ' . $orderNo,
            ], 404);
        }

        $query = $this->resolveQueryFromCustomerOrder($customerOrder);

        if (!$query) {
            return response()->json([
                'status'             => false,
                'message'            => 'Linked pricing query not found for this order.',
                'customer_order_id'  => $customerOrder->id,
                'customer_order_ref' => $customerOrder->order_ref,
            ], 404);
        }

        $jobs = $request->input('jobs');
        if (!is_array($jobs) || empty($jobs)) {
            return response()->json([
                'status'  => false,
                'message' => 'jobs array is required in request body.',
            ], 422);
        }

        $resolved = $this->resolveCwDigitalPlanContext((string) $orderNo);
        if ($resolved instanceof Response) {
            return $resolved;
        }

        $payload = app(UsaOrderDynamicJobsPricingService::class)->overlayColorwingJobsOnPlan(
            $resolved['plan'],
            $request->only(['jobs', 'size_used', 'total_ups_on_roll', 'repeat_size'])
        );

        if (empty($payload['status'])) {
            $payload['customer_order_id']  = $customerOrder->id;
            $payload['customer_order_ref'] = $customerOrder->order_ref;
            $payload['query_id']           = $query->id;
            $payload['query_ref']          = $query->order_ref;

            return response()->json($payload, 422);
        }

        $plan = $payload['plan'];
        $pricingData = $payload['pricingData'];
        $format = strtolower((string) $request->query('format', 'pdf'));

        if ($format === 'html') {
            $autoPdf = false;

            return view('vendor.voyager.us_customer_order_leatest.query.mylar-plan', compact('plan', 'pricingData', 'autoPdf'));
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'vendor.voyager.us_customer_order_leatest.query.mylar-plan-pdf',
            compact('plan', 'pricingData')
        )->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
            ]);

        $filename = preg_replace('/[\\\\\/:*?"<>|]+/', '-', (string) ($plan->plan_ref ?: 'cw-cost-sheet')) . '.pdf';
        $pdfBinary = $pdf->output();

        if ($format === 'download') {
            return $pdf->download($filename);
        }

        return response()->json([
            'status'             => true,
            'machine'            => 'Cw - Digital',
            'customer_order_id'  => $customerOrder->id,
            'customer_order_ref' => $customerOrder->order_ref,
            'query_id'           => $query->id,
            'query_ref'          => $query->order_ref,
            'filename'           => $filename,
            'mime'               => 'application/pdf',
            'pdf_base64'         => base64_encode($pdfBinary),
        ]);
    }

    private function resolveCustomerOrder(string $orderNo): ?UsCustomerOrder
    {
        $orderNo = trim($orderNo);

        if (preg_match('/^(\d+)-(\d{4}-\d{2})$/', $orderNo, $matches)) {
            $refOrderId = (int) ltrim($matches[1], '0');

            return UsCustomerOrder::where('id', $refOrderId)
                ->whereRaw("DATE_FORMAT(job_date, '%Y-%m') = ?", [$matches[2]])
                ->orderByDesc('id')
                ->first();
        }

        if (ctype_digit($orderNo)) {
            $numeric = (int) $orderNo;

            $byRef = UsCustomerOrder::where('id', $numeric)
                ->orderByDesc('id')
                ->first();

            if ($byRef) {
                return $byRef;
            }

            return UsCustomerOrder::find($numeric);
        }

        $refOrderId = (int) ltrim(explode('-', $orderNo)[0], '0');

        return $refOrderId > 0
            ? UsCustomerOrder::where('id', $refOrderId)->orderByDesc('id')->first()
            : null;
    }

    private function resolveQueryFromCustomerOrder(UsCustomerOrder $customerOrder): ?UsCustomerOrderLastest
    {
        $customerOrder->loadMissing([
            'inv_detail.invoice_main',
            'queryDetail',
        ]);

        $queryId = null;
        $invDetail = $customerOrder->inv_detail;
        $invoiceMain = $invDetail ? $invDetail->invoice_main : null;

        if ($invoiceMain && !empty($invoiceMain->po_num)) {
            $queryId = (int) $invoiceMain->po_num;
        } elseif ($customerOrder->queryDetail && !empty($customerOrder->queryDetail->us_customer_order_id)) {
            $queryId = (int) $customerOrder->queryDetail->us_customer_order_id;
        }

        if (!$queryId) {
            return null;
        }

        return UsCustomerOrderLastest::with('order_Detail')->find($queryId);
    }

    /**
     * Order form par usually ek hi tier hoti hai — invoice line ki selectedtier.
     *
     * @return array<int, int> query_detail_id => tier (1|2|3)
     */
    private function resolveInvoicedTiersByDetail(UsCustomerOrder $customerOrder): array
    {
        $customerOrder->loadMissing(['inv_detail', 'queryDetail']);

        $map = [];
        $inv = $customerOrder->inv_detail;

        if ($inv && !empty($inv->query_detail_id) && !empty($inv->selectedtier)) {
            $tier = (int) $inv->selectedtier;
            if ($tier >= 1 && $tier <= 3) {
                $map[(int) $inv->query_detail_id] = $tier;
            }

            return $map;
        }

        if ($customerOrder->queryDetail) {
            $tier = ($inv && !empty($inv->selectedtier)) ? (int) $inv->selectedtier : 1;
            if ($tier >= 1 && $tier <= 3) {
                $map[(int) $customerOrder->queryDetail->id] = $tier;
            }
        }

        return $map;
    }
    public function plan(Request $request, $orderNo)
    {
        $resolved = $this->resolveCwDigitalPlanContext((string) $orderNo);
        if ($resolved instanceof Response) {
            return $resolved;
        }

        /** @var array $resolved */
        $plan = $resolved['plan'];
        $detail = $resolved['detail'];
        $customerOrder = $resolved['customer_order'];
        $query = $resolved['query'];
        $tier = $resolved['tier'];
        $detailId = $resolved['detail_id'];

        $format = strtolower((string) $request->query('format', 'pdf'));

        $pricingData = app(MylorBagForUsaPricing::class)->CalculateMylorPlanPrice($plan, []);

        if ($format === 'json') {
            return response()->json([
                'status'             => true,
                'machine'            => 'Cw - Digital',
                'customer_order_id'  => $customerOrder->id,
                'customer_order_ref' => $customerOrder->order_ref,
                'query_id'           => $query->id,
                'query_ref'          => $query->order_ref,
                'detail_id'          => $detailId,
                'tier'               => $tier,
                'job_name'           => $detail->job_name ?? null,
                'plan_id'            => $plan->id,
                'plan_ref'           => $plan->plan_ref,
                'size_used'          => $plan->size_used,
                'compitable'         => $plan->compitable,
                'plan'               => $plan,
                'view_url'           => url('api/usa-order-pricing-plan/' . $orderNo . '?format=html'),
                'pdf_url'            => url('api/usa-order-pricing-plan/' . $orderNo),
                'download_url'       => url('api/usa-order-pricing-plan/' . $orderNo . '?format=download'),
            ]);
        }

        // Same content as admin/show-mylar-plan/{id}
        if ($format === 'html') {
            $autoPdf = false;

            return view('vendor.voyager.us_customer_order_leatest.query.mylar-plan', compact('plan', 'pricingData', 'autoPdf'));
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'vendor.voyager.us_customer_order_leatest.query.mylar-plan-pdf',
            compact('plan', 'pricingData')
        )->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
            ]);

        $filename = preg_replace('/[\\\\\/:*?"<>|]+/', '-', (string) ($plan->plan_ref ?: 'mylar-plan')) . '.pdf';
        $pdfBinary = $pdf->output();

        if ($format === 'download') {
            return $pdf->download($filename);
        }

        // Default: pdf / base64 — return base64 for API/mobile clients
        return response()->json([
            'status'             => true,
            'machine'            => 'Cw - Digital',
            'customer_order_id'  => $customerOrder->id,
            'customer_order_ref' => $customerOrder->order_ref,
            'query_id'           => $query->id,
            'query_ref'          => $query->order_ref,
            'detail_id'          => $detailId,
            'tier'               => $tier,
            'plan_id'            => $plan->id,
            'plan_ref'           => $plan->plan_ref,
            'filename'           => $filename,
            'mime'               => 'application/pdf',
            'pdf_base64'         => base64_encode($pdfBinary),
            'view_url'           => url('api/usa-order-pricing-plan/' . $orderNo . '?format=html'),
            'download_url'       => url('api/usa-order-pricing-plan/' . $orderNo . '?format=download'),
        ]);
    }

    /**
     * Commercial invoice PDF for a USA customer order.
     * GET /api/usa-order-invoice/{orderNo}?format=download|json
     */
    public function invoice(Request $request, $orderNo)
    {
        $customerOrder = $this->resolveCustomerOrder((string) $orderNo);

        if (! $customerOrder) {
            return response()->json([
                'status'  => false,
                'message' => 'Order not found in us_customer_order for order no: ' . $orderNo,
            ], 404);
        }

        $customerOrder->loadMissing(['inv_detail.invoice_main']);
        $invoice = $customerOrder->inv_detail ? $customerOrder->inv_detail->invoice_main : null;

        if (! $invoice) {
            return response()->json([
                'status'             => false,
                'message'            => 'Invoice not found for this order.',
                'customer_order_id'  => $customerOrder->id,
                'customer_order_ref' => $customerOrder->order_ref,
            ], 404);
        }

        $invoice = Invoice::withCommercialInvoiceRelations()->find($invoice->id);
        if (! $invoice) {
            return response()->json([
                'status'  => false,
                'message' => 'Invoice not found.',
            ], 404);
        }

        Invoice::prepareForCommercialInvoicePdf($invoice);
        $pdf = makeCommercialInvoicePdf($invoice);
        $pdfBinary = $pdf->output();
        $filename = 'Inv-' . preg_replace('/[\\\\\/:*?"<>|]+/', '-', (string) ($invoice->inv_ref ?: $invoice->id)) . '.pdf';
        $format = strtolower((string) $request->query('format', 'pdf'));

        if ($format === 'download') {
            return $pdf->download($filename);
        }

        return response()->json([
            'status'             => true,
            'customer_order_id'  => $customerOrder->id,
            'customer_order_ref' => $customerOrder->order_ref,
            'invoice_id'         => $invoice->id,
            'invoice_ref'        => $invoice->inv_ref,
            'filename'           => $filename,
            'mime'               => 'application/pdf',
            'pdf_base64'         => base64_encode($pdfBinary),
            'download_url'       => url('api/usa-order-invoice/' . $orderNo . '?format=download'),
        ]);
    }

    /**
     * @return array{customer_order:UsCustomerOrder,query:UsCustomerOrderLastest,detail:UsCustomerOrderLatestDetails,plan:MylorPlan,detail_id:int,tier:int}|JsonResponse
     */
    private function resolveCwDigitalPlanContext(string $orderNo)
    {
        $customerOrder = $this->resolveCustomerOrder($orderNo);

        if (! $customerOrder) {
            return response()->json([
                'status'  => false,
                'message' => 'Order not found in us_customer_order for order no: ' . $orderNo,
            ], 404);
        }

        $query = $this->resolveQueryFromCustomerOrder($customerOrder);

        if (! $query) {
            return response()->json([
                'status'             => false,
                'message'            => 'Linked pricing query not found for this order.',
                'customer_order_id'  => $customerOrder->id,
                'customer_order_ref' => $customerOrder->order_ref,
            ], 404);
        }

        $tierByDetail = $this->resolveInvoicedTiersByDetail($customerOrder);
        if (empty($tierByDetail)) {
            return response()->json([
                'status'             => false,
                'message'            => 'No invoiced tier found for this order.',
                'customer_order_ref' => $customerOrder->order_ref,
                'query_ref'          => $query->order_ref,
            ], 422);
        }

        $detailId = (int) array_key_first($tierByDetail);
        $tier = (int) $tierByDetail[$detailId];
        $detail = UsCustomerOrderLatestDetails::with('usOrderdelImg')->find($detailId);

        if (! $detail) {
            return response()->json([
                'status'    => false,
                'message'   => 'Query detail not found for invoiced tier.',
                'detail_id' => $detailId,
                'tier'      => $tier,
            ], 404);
        }

        $cwMachine = XmlMachine::where('name', 'Cw - Digital')->where('status', 1)->first();
        if (! $cwMachine) {
            return response()->json([
                'status'  => false,
                'message' => 'Machine Cw - Digital not found.',
            ], 404);
        }

        $plan = $this->findCwDigitalPlan((int) $query->id, $detailId, $tier, (int) $cwMachine->id);

        if (! $plan) {
            $orderTaking = UsCustomerOrderLastest::with(['order_Detail', 'usOrderImg'])->find($query->id);
            // Status 5 (estimate): do not recreate plans — only use existing DB plans.
            if ($orderTaking && (int) $orderTaking->status_order !== 5) {
                app(MylorBagPricing::class)->mylarMachineSelected($orderTaking->order_Detail);
                mylorplancreate($orderTaking);
                $plan = $this->findCwDigitalPlan((int) $query->id, $detailId, $tier, (int) $cwMachine->id);
            }
        }

        if (! $plan) {
            return response()->json([
                'status'             => false,
                'message'            => 'Cw - Digital plan not found for this order tier.',
                'customer_order_id'  => $customerOrder->id,
                'customer_order_ref' => $customerOrder->order_ref,
                'query_id'           => $query->id,
                'query_ref'          => $query->order_ref,
                'detail_id'          => $detailId,
                'tier'               => $tier,
                'machine'            => 'Cw - Digital',
            ], 404);
        }

        $plan->loadMissing([
            'layouts.layout_details',
            'machine_name',
            'details.usOrderdelImg',
            'details.all_finishing',
            'details.material',
            'main_query.order_Detail',
        ]);

        return [
            'customer_order' => $customerOrder,
            'query' => $query,
            'detail' => $detail,
            'plan' => $plan,
            'detail_id' => $detailId,
            'tier' => $tier,
        ];
    }

    private function findCwDigitalPlan(int $queryId, int $detailId, int $tier, int $machineId): ?MylorPlan
    {
        return MylorPlan::with([
            'layouts.layout_details',
            'machine_name',
            'details.usOrderdelImg',
            'details.all_finishing',
            'details.material',
            'main_query.order_Detail',
        ])
            ->where('query_id', $queryId)
            ->where('query_detail_id', $detailId)
            ->where('tier', $tier)
            ->where('machine', $machineId)
            ->first();
    }
}
