<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl;
use App\Models\UsCustomerOrderLastest;
use App\Services\ProjectAttachmentService;
use App\UpsShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MobileRfqController extends Controller
{
    protected function orderController(): UsCustomerOrderControllerl
    {
        return app(UsCustomerOrderControllerl::class);
    }

    /**
     * Current user + tabs available for mobile browse.
     */
    public function me(Request $request)
    {
        $user = Auth::user();
        $profile = $user->profile_color_and_icon ?? [];

        if (checkUserRoles('dieline')) {
            $tabs = ['pendingDie' => 'Processing'];
        } else {
            // Full status set (same keys as getTabData / desktop browse)
            $tabs = [
                'pendingSup' => 'CEO',
                'pendingManager' => 'Manager',
                'pendingDie' => 'Processing',
                'created' => 'Created',
                'quoteCreated' => 'Quote Created',
                'estimateCreated' => 'Estimate',
                'all' => 'All',
                'cancel' => 'Cancel',
            ];
        }

        $permissionTableName = '_us_customer_order_latests';
        $isAdmin = checkUserRoles('admin');

        if ($isAdmin) {
            $tabs['pendingEstimateApproval'] = 'Pending Shipment';
        }
        if ($user->email === 'david.parker@print247.us') {
            $tabs['davidTags'] = 'Special Tags';
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'initials' => $profile['name'] ?? mb_substr($user->name ?? 'U', 0, 2),
                    'color' => $profile['color'] ?? '#3B82F6',
                ],
                'roles' => [
                    'admin' => $isAdmin,
                    'supervisor' => checkUserRoles('supervisor'),
                    'sales' => checkUserRoles('sales'),
                    'dieline' => checkUserRoles('dieline'),
                ],
                'permissions' => [
                    'calculate_price' => $user->hasPermission('calculateprice' . $permissionTableName) && $isAdmin,
                    'view_quote' => (bool) $user->hasPermission('viewquote' . $permissionTableName),
                    'change_status' => checkUserRoles('admin', 'sales', 'supervisor'),
                ],
                'tabs' => $tabs,
                'date_filters' => array_keys(dateFilters()),
                'default_tab' => checkUserRoles('dieline')
                    ? 'pendingDie'
                    : (($user->id == 17) ? 'pendingManager' : 'pendingSup'),
            ],
        ]);
    }

    /**
     * Browse list — wraps getTabData with api_json=1.
     */
    public function browse(Request $request)
    {
        $request->merge([
            'mobile_app' => 1,
            'api_json' => 1,
            'tab_data' => $request->input('tab_data', 'pendingSup'),
            'date_filter' => $request->input('date_filter', 'last_5_days'),
        ]);

        $result = $this->orderController()->getTabData($request);

        if ($result instanceof \Illuminate\Http\JsonResponse) {
            return $result;
        }

        return response()->json($result);
    }

    /**
     * Change RFQ status — wraps updateStatus.
     */
    public function updateStatus(Request $request, $id)
    {
        $result = $this->orderController()->updateStatus($request, $id);

        if ($result instanceof \Illuminate\Http\JsonResponse) {
            return $result;
        }

        $http = (($result['status'] ?? '') === 'success' || ($result['alert-type'] ?? '') === 'success') ? 200 : 422;

        return response()->json([
            'status' => $result['status'] ?? ($result['alert-type'] ?? 'error'),
            'message' => $result['message'] ?? 'Status update failed',
            'data' => $result,
        ], $http);
    }

    /**
     * Calculator show payload (Phase 1 core fields).
     */
    public function showCalculatePrice(Request $request, $id)
    {
        if (!checkUserRoles('admin') && !checkUserRoles('supervisor')) {
            $user = Auth::user();
            $canCalc = $user && $user->hasPermission('calculateprice_us_customer_order_latests');
            $canView = $user && $user->hasPermission('viewquote_us_customer_order_latests');
            if (!$canCalc && !$canView) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Access Error — calculate price or view quote permission required',
                ], 403);
            }
        }

        $order = UsCustomerOrderLastest::with([
            'order_Detail.material',
            'order_Detail.usOrderdelImg',
            'order_Detail.shipmentService',
            'order_Detail.category',
            'order_Detail.sanalite_category',
            'order_Detail.all_finishing_name',
            'order_Detail.all_finishing.finish_name',
            'customer:id,name,company_name,company_id,country_id,referral_id,referral_commission,credit_charge,address',
            'sale_represent' => function ($q) {
                $q->withoutGlobalScopes()->select('id', 'name', 'color');
            },
        ])->find($id);

        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found',
            ], 404);
        }

        $controller = $this->orderController();
        $hydrate = ['error' => null, 'folding_live' => false];

        // Refresh/load first, THEN hydrate — hydrate sets in-memory unit_price (not DB).
        // Running refresh after hydrate was wiping live calculated prices.
        $order->refresh();
        $order->load([
            'order_Detail.material',
            'order_Detail.usOrderdelImg',
            'order_Detail.shipmentService',
            'order_Detail.category',
            'order_Detail.sanalite_category',
            'order_Detail.all_finishing_name',
            'order_Detail.all_finishing.finish_name',
            'customer',
            'sale_represent',
            'activeInvoice.customer_payment_status_detail',
        ]);

        try {
            if (method_exists($controller, 'prepareMobileCalculatePrice')) {
                $hydrate = $controller->prepareMobileCalculatePrice($order);
            } else {
                if (method_exists($controller, 'weight_calculate')) {
                    $controller->weight_calculate($order);
                }
                if (method_exists($controller, 'shipment_cost2')) {
                    $controller->shipment_cost2($order);
                }
            }
        } catch (\Throwable $e) {
            // Pricing helpers may fail for edge cases; still return editable fields
        }

        $planCalcMap = is_array($order->calculate ?? null) ? $order->calculate : null;
        $planBestMap = $order->best ?? null;

        if ($planCalcMap) {
            $order->calculate = $planCalcMap;
            $order->best = $planBestMap;
        }

        $salesProfile = optional($order->sale_represent)->profile_color_and_icon ?? [];
        $statusLabels = [
            -3 => 'Created',
            0 => 'Created',
            1 => 'Dieline',
            2 => 'Manager',
            3 => 'CEO',
            4 => 'Quote',
            5 => 'Estimate',
            6 => 'Cancel',
        ];

        $details = [];
        $detailSpecialParts = [];
        $foldingLive = !empty($hydrate['folding_live']);
        foreach ($order->order_Detail as $detail) {
            $details[] = $this->serializeCalculatePriceDetail($detail, $order, $foldingLive);
            $sr = trim((string) ($detail->special_requirement ?? ''));
            if ($sr !== '') {
                $detailSpecialParts[] = $sr;
            }
        }

        $planPayload = $this->serializePlanCatalog($order);
        if (checkUserRoles('admin')) {
            $colorwingByDetail = [];
            foreach ($order->order_Detail as $detail) {
                $colorwing = $this->colorwingFoldingForDetail($order, $detail);
                if ($colorwing) {
                    $colorwingByDetail[(int) $detail->id] = $colorwing;
                }
            }
            if ($colorwingByDetail) {
                foreach ($details as $di => $row) {
                    $did = (int) ($row['id'] ?? 0);
                    if ($did && !empty($colorwingByDetail[$did])) {
                        $details[$di]['colorwing_folding'] = $colorwingByDetail[$did];
                    }
                }
            }
        }
        // Web shows China/USA mylar rows from newdevelopment pricing_data (MylorMachine / Cw - Digital).
        // Folding-style order->calculate usually has no CN_/US_ keys for type-2, so inject them here.
        // Also returns per-detail china_/usa_ flat fields (web pricingchina/pricingusa parity).
        $planPayload = $this->mergeMylarCountryPlansIntoCatalog($order, $planPayload);
        $countryPricingByDetail = $planPayload['country_pricing'] ?? [];
        unset($planPayload['country_pricing']);
        if (!empty($countryPricingByDetail)) {
            foreach ($details as $di => $row) {
                $did = (int) ($row['id'] ?? 0);
                if ($did && !empty($countryPricingByDetail[$did]) && is_array($countryPricingByDetail[$did])) {
                    $details[$di] = array_merge($row, $countryPricingByDetail[$did]);
                }
            }
        }

        $orderSpecial = trim((string) (
            $order->special_requirement
                ?: $order->special_requirements
                ?: ''
        ));
        // Web: special requirement is per project (order_Detail), not only on header
        $specialText = $orderSpecial !== ''
            ? $orderSpecial
            : (count($detailSpecialParts)
                ? implode("\n\n", array_values(array_unique($detailSpecialParts)))
                : null);
        $hasSpecialRequirement = $specialText !== null && trim((string) $specialText) !== '';

        $customer = $order->customer;
        $isReferral = !empty(optional($customer)->referral_id) || !empty($order->referral_charge);
        $defaultReferralPct = optional($customer)->referral_commission;
        if ($defaultReferralPct !== null && $defaultReferralPct !== '') {
            $defaultReferralPct = (float) $defaultReferralPct;
        } else {
            $defaultReferralPct = null;
        }

        $shipmentCatalog = $this->serializeShipmentCatalog();

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $order->id,
                'order_ref' => $order->order_ref,
                'status_order' => (int) $order->status_order,
                'status_label' => $statusLabels[(int) $order->status_order] ?? 'Status',
                'customer' => [
                    'id' => optional($customer)->id,
                    'name' => optional($customer)->name,
                    'company_name' => optional($customer)->company_name,
                    'company_id' => optional($customer)->company_id !== null
                        ? (int) optional($customer)->company_id
                        : null,
                    'address' => optional($customer)->address,
                ],
                'customer_name' => optional($customer)->company_name ?: optional($customer)->name,
                'job_date' => $order->job_date
                    ? date('m/d/Y', strtotime($order->job_date))
                    : null,
                'sales' => [
                    'name' => $salesProfile['complete_name'] ?? optional($order->sale_represent)->name,
                    'initials' => $salesProfile['name'] ?? '—',
                    'color' => $salesProfile['color'] ?? '#94a3b8',
                ],
                'manager_comments' => $order->manager_comments,
                'revision_comments' => $this->serializeRevisionComments($order),
                'discuss_with_ceo' => (bool) $order->discuss_with_ceo,
                'tag_names' => $order->tag_names ? (json_decode($order->tag_names, true) ?: []) : [],
                'additional_tags' => $order->additional_tags
                    ? (json_decode($order->additional_tags, true) ?: [])
                    : [],
                // Web parity: Colorwing / Paid / ALU FOIL / Carrugated / 785mm / Spout / New Customer
                'intimations' => $this->serializeIntimations($order),
                'special_requirement' => $specialText,
                'has_special_requirement' => (bool) $hasSpecialRequirement,
                'special_requirement_ack_required' => (bool) $hasSpecialRequirement,
                'is_referral' => (bool) $isReferral,
                'default_referral_percentage' => $defaultReferralPct,
                'is_credit_charge' => !empty(optional($customer)->credit_charge) || !empty($order->credit_charge),
                'credit_charge_percent' => optional($customer)->credit_charge
                    ?: ($order->credit_charge ?? null),
                'details' => $details,
                'folding_live' => (bool) ($hydrate['folding_live'] ?? false),
                'pricing_error' => $hydrate['error'] ?? null,
                'plan_options' => $planPayload['options'],
                'plan_calculation' => $planPayload['calculation'],
                // Same catalogs as web calculate-price (service + TAT dropdowns)
                'shipment_services' => $shipmentCatalog['services'],
                'turnaround_times_by_service' => $shipmentCatalog['turnaround_times_by_service'],
                'actions' => [
                    // Quote Created (4) / Estimate (5) — view only (web status_order < 4)
                    'create_quote' => (int) $order->status_order < 4,
                    'pending_ceo' => (int) $order->status_order < 4,
                ],
            ],
        ]);
    }

    /**
     * Mobile: recalculate shipment after service change (same as web get-shipment-cost).
     * Does not persist — costs stay in-memory until saveCalculatePrice.
     */
    public function getShipmentCost(Request $request, $id, $shipmentId)
    {
        if (!checkUserRoles('admin') && !checkUserRoles('supervisor')) {
            $user = Auth::user();
            $canCalc = $user && $user->hasPermission('calculateprice_us_customer_order_latests');
            if (!$canCalc) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Access Error — calculate price permission required',
                ], 403);
            }
        }

        $order = UsCustomerOrderLastest::with([
            'order_Detail.material',
            'order_Detail.usOrderdelImg',
            'order_Detail.shipmentService',
            'order_Detail.category',
            'order_Detail.sanalite_category',
            'order_Detail.all_finishing_name',
            'order_Detail.all_finishing.finish_name',
            'customer:id,name,company_name,country_id,referral_id,referral_commission,credit_charge,address',
            'sale_represent' => function ($q) {
                $q->withoutGlobalScopes()->select('id', 'name', 'color');
            },
        ])->find($id);

        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found',
            ], 404);
        }

        $shipment = UpsShipmentService::find($shipmentId);
        if (!$shipment) {
            return response()->json([
                'status' => 'error',
                'message' => 'Shipment service not found',
            ], 404);
        }

        $controller = $this->orderController();
        try {
            if (method_exists($controller, 'weight_calculate')) {
                $controller->weight_calculate($order);
            }
            $order->order_Detail->each(function ($detail) use ($shipmentId, $shipment) {
                $detail->ups_service = (int) $shipmentId;
                $detail->setRelation('shipmentService', $shipment);
            });
            if (method_exists($controller, 'shipment_cost2')) {
                $controller->shipment_cost2($order);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to recalculate shipment: ' . $e->getMessage(),
            ], 500);
        }

        $details = [];
        foreach ($order->order_Detail as $detail) {
            $details[] = $this->serializeCalculatePriceDetail($detail, $order, false);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'ups_service' => (int) $shipmentId,
                'shipment_service' => $shipment->service ?? $shipment->name ?? null,
                'default_turnaround_time' => $shipment->time ?? null,
                'time2' => $shipment->time2 ?? null,
                'details' => $details,
            ],
        ]);
    }

    /**
     * Active UPS services + turnaround texts grouped by service (web parity).
     *
     * @return array{services: array<int, array>, turnaround_times_by_service: array<string, array<int, string>>}
     */
    protected function serializeShipmentCatalog(): array
    {
        $services = UpsShipmentService::where('status', 'active')
            ->get()
            ->map(function ($s) {
                return [
                    'id' => (int) $s->id,
                    'service' => (string) ($s->service ?? $s->name ?? ''),
                    'time' => $s->time !== null && $s->time !== '' ? (string) $s->time : null,
                    'time2' => $s->time2 !== null && $s->time2 !== '' ? (string) $s->time2 : null,
                ];
            })
            ->values()
            ->all();

        $byService = [];
        if (function_exists('getTurnaroundTimesByService')) {
            foreach (getTurnaroundTimesByService() as $serviceId => $times) {
                $byService[(string) $serviceId] = array_values(array_filter(
                    array_map('strval', (array) $times)
                ));
            }
        }

        return [
            'services' => $services,
            'turnaround_times_by_service' => $byService,
        ];
    }

    /**
     * AI suggested unit prices (same service as desktop predict-tiers).
     */
    public function predictTiers(Request $request, $detailId)
    {
        return $this->orderController()->predictTiersApi($request, $detailId);
    }

    /**
     * Native Quote V1/V2 payload (Colorwing quote fields — no HTML).
     * Includes previous version so app can highlight changes like live quote.
     */
    public function quoteVersionShow(Request $request, $detailId, $versionId)
    {
        if (!checkUserRoles('admin') && !checkUserRoles('supervisor')) {
            $user = Auth::user();
            $canCalc = $user && $user->hasPermission('calculateprice_us_customer_order_latests');
            $canView = $user && $user->hasPermission('viewquote_us_customer_order_latests');
            if (!$canCalc && !$canView) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Access Error — calculate price or view quote permission required',
                ], 403);
            }
        }

        $detail = \App\Models\UsCustomerOrderLatestDetails::with([
            'versions.material',
            'versions.shipmentService',
            'category',
            'sanalite_category',
        ])->find($detailId);

        if (!$detail) {
            return response()->json(['status' => 'error', 'message' => 'Project not found'], 404);
        }

        $order = UsCustomerOrderLastest::with([
            'customer:id,name,company_name',
            'sale_represent' => function ($q) {
                $q->withoutGlobalScopes()->select('id', 'name');
            },
        ])->find($detail->us_customer_order_id);

        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
        }

        $versions = $detail->versions()->orderBy('id')->get();
        $versionDetail = $versions->firstWhere('id', (int) $versionId);
        if (!$versionDetail) {
            $versionDetail = $versions->find($versionId);
        }
        if (!$versionDetail) {
            return response()->json(['status' => 'error', 'message' => 'Quote version not found'], 404);
        }

        $versionIndex = max(1, $versions->search(function ($v) use ($versionDetail) {
            return (int) $v->id === (int) $versionDetail->id;
        }) + 1);

        $repName = optional($order->sale_represent)->name;
        $payload = $this->serializeNativeQuoteVersion(
            $versionDetail,
            $order,
            $detail,
            $versionIndex,
            $repName
        );

        // Compare with previous quote version (V2 vs V1, etc.) — same idea as live quote
        $idx = $versions->search(function ($v) use ($versionDetail) {
            return (int) $v->id === (int) $versionDetail->id;
        });
        $isLatest = $idx !== false && (int) $idx === ($versions->count() - 1);
        $payload['is_latest'] = (bool) $isLatest;
        if ($idx !== false && $idx > 0) {
            $prev = $versions[$idx - 1];
            $payload['compared_to_version'] = (int) $idx; // 1-based previous label = idx
            $payload['previous'] = $this->serializeNativeQuoteVersion(
                $prev,
                $order,
                $detail,
                (int) $idx,
                $repName
            );
        } else {
            $payload['compared_to_version'] = null;
            $payload['previous'] = null;
        }

        return response()->json([
            'status' => 'success',
            'data' => $payload,
        ]);
    }

    /**
     * Same HTML as web calculate-price Quote V modal
     * (admin/projects/detail-quote-view-HTML/{detail}?version={id}&new=1).
     */
    public function quoteVersionHtml(Request $request, $detailId, $versionId)
    {
        if ($denied = $this->denyUnlessCanViewOrCalcQuote()) {
            return $denied;
        }

        $detail = \App\Models\UsCustomerOrderLatestDetails::with('versions.material')->find($detailId);
        if (!$detail) {
            return response()->json(['status' => 'error', 'message' => 'Project not found'], 404);
        }

        $versions = $detail->versions;
        $versionDetail = $versions->find((int) $versionId);
        if (!$versionDetail) {
            return response()->json(['status' => 'error', 'message' => 'Quote version not found'], 404);
        }

        $order_taking = UsCustomerOrderLastest::with('customer')->find($detail->us_customer_order_id);
        if (!$order_taking) {
            return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
        }

        $versionDetail->versions = $versions;
        $order_taking->order_Detail = collect([$versionDetail]);

        $html = view('vendor.voyager.query-to-quotation.read', compact('order_taking'))->render();
        $html .= $this->buildQuoteAttachmentsHtml($order_taking);

        return $this->wrapQuoteHtmlForMobile($html);
    }

    /**
     * Same HTML as web browse "View Quote"
     * (admin/us-customer-order-latests/{id}/quote) — Print247 or Colorwing.
     */
    public function quoteShowHtml(Request $request, $id)
    {
        if ($denied = $this->denyUnlessCanViewOrCalcQuote()) {
            return $denied;
        }

        $order_taking = UsCustomerOrderLastest::with([
            'order_Detail.material',
            'order_Detail.category_type',
            'order_Detail.shipmentService',
            'customer',
            'usOrderImg',
            'sale_represent' => function ($q) {
                $q->withoutGlobalScopes()->select('id', 'name');
            },
        ])->find($id);

        if (!$order_taking) {
            return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
        }

        // Mirror UsQueryToQuotationController@show pricing hydrate
        try {
            $quoteCtrl = app(\App\Http\Controllers\UsQueryToQuotationController::class);
            if (method_exists($quoteCtrl, 'weight_calculate')) {
                $quoteCtrl->weight_calculate($order_taking);
            }
            foreach ($order_taking->order_Detail as $singleorderdetail) {
                if (in_array((int) $singleorderdetail->type, [1, 2, 3, 4], true)
                    && method_exists($quoteCtrl, 'shipmentPriceOfCountry23')) {
                    $quoteCtrl->shipmentPriceOfCountry23($singleorderdetail, 1);
                }
            }
        } catch (\Throwable $e) {
            // Still return quote HTML even if hydrate fails
        }

        // Mobile app: always use Print247 quote layout (read.blade).
        // Colorwing (read-for-colorwing) does not render correctly in WebView.
        $viewFile = 'vendor.voyager.query-to-quotation.read';
        $html = view($viewFile, compact('order_taking'))->render();
        // Sale-rep project attachments at the end (not subcategory / die-line image)
        $html .= $this->buildQuoteAttachmentsHtml($order_taking);

        return $this->wrapQuoteHtmlForMobile($html, false);
    }

    protected function denyUnlessCanViewOrCalcQuote()
    {
        if (checkUserRoles('admin') || checkUserRoles('supervisor')) {
            return null;
        }
        $user = Auth::user();
        $canCalc = $user && $user->hasPermission('calculateprice_us_customer_order_latests');
        $canView = $user && $user->hasPermission('viewquote_us_customer_order_latests');
        if (!$canCalc && !$canView) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access Error — calculate price or view quote permission required',
            ], 403);
        }

        return null;
    }

    /**
     * Full HTML document for React Native WebView.
     * Print247 blades are fragments; Colorwing blade is already a full HTML doc
     * (do not nest another <html> — that breaks Tailwind/layout).
     */
    protected function wrapQuoteHtmlForMobile(string $html, bool $isFullDocument = false)
    {
        $base = rtrim(url('/'), '/') . '/';
        $html = $this->absolutizeQuoteAssetUrls($html, $base);

        $mobileCss = 'html,body{margin:0;padding:0;background:#fff;}'
            . 'body{padding:8px;overflow-x:auto;}'
            . '.form,.print-container{margin-left:auto!important;margin-right:auto!important;}'
            . '#butn,#butna1,#downloadBtn,#page-title1,.customBtn,.no-print{display:none!important;}'
            . '.quote-attachments{margin:18px 8px 24px;padding:12px;border:1px solid #d1d5db;border-radius:6px;background:#f8fafc;}'
            . '.quote-attachments h3{margin:0 0 10px;font-size:15px;font-weight:700;color:#111;}'
            . '.quote-attachments-project{margin:0 0 12px;}'
            . '.quote-attachments-project-title{font-size:13px;font-weight:600;margin:0 0 8px;color:#374151;}'
            . '.quote-attachments-grid{display:flex;flex-wrap:wrap;gap:10px;}'
            . '.quote-attachment-item{width:140px;border:1px solid #e5e7eb;border-radius:4px;overflow:hidden;background:#fff;text-decoration:none;color:#111;}'
            . '.quote-attachment-item img{display:block;width:100%;height:110px;object-fit:cover;}'
            . '.quote-attachment-item .quote-attachment-file{display:flex;align-items:center;justify-content:center;height:110px;background:#eef2ff;font-size:12px;font-weight:600;padding:8px;text-align:center;}'
            . '.quote-attachment-name{display:block;padding:6px 8px;font-size:11px;line-height:1.3;word-break:break-word;}';

        // Colorwing (and any full doc): inject base + CSS into existing <head>
        if ($isFullDocument || preg_match('/<!DOCTYPE\s+html/i', $html) || preg_match('/<html[\s>]/i', $html)) {
            if (!preg_match('/<base\s/i', $html)) {
                if (preg_match('/<head([^>]*)>/i', $html)) {
                    $html = preg_replace(
                        '/<head([^>]*)>/i',
                        '<head$1><base href="' . e($base) . '">',
                        $html,
                        1
                    );
                } else {
                    $html = '<head><base href="' . e($base) . '"></head>' . $html;
                }
            }
            if (preg_match('/<\/head>/i', $html)) {
                $html = preg_replace(
                    '/<\/head>/i',
                    '<meta name="viewport" content="width=980, initial-scale=0.38, maximum-scale=3, user-scalable=yes">'
                    . '<style>' . $mobileCss . '</style></head>',
                    $html,
                    1
                );
            } else {
                $html = '<style>' . $mobileCss . '</style>' . $html;
            }

            return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
        }

        // Print247 fragment
        $doc = '<!DOCTYPE html><html><head>'
            . '<meta charset="utf-8">'
            . '<meta name="viewport" content="width=980, initial-scale=0.35, maximum-scale=3, user-scalable=yes">'
            . '<base href="' . e($base) . '">'
            . '<style>' . $mobileCss . '</style></head><body>'
            . $html
            . '</body></html>';

        return response($doc, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /** Make /storage and root-relative asset URLs absolute for WebView. */
    protected function absolutizeQuoteAssetUrls(string $html, string $base): string
    {
        $origin = rtrim($base, '/');

        $html = preg_replace_callback(
            '/\b(src|href)=([\'"])(\/[^\'"]+)\2/i',
            function ($m) use ($origin) {
                return $m[1] . '=' . $m[2] . $origin . $m[3] . $m[2];
            },
            $html
        );

        // Laravel Storage::url sometimes returns //host/path
        $html = preg_replace(
            '/\b(src|href)=([\'"])(\/\/[^\'"]+)\2/i',
            '$1=$2https:$3$2',
            $html
        );

        return $html;
    }

    /**
     * Fields for native Quote V modal (current or previous snapshot).
     */
    protected function serializeNativeQuoteVersion($versionDetail, $order, $detail, int $versionIndex, $repName = null): array
    {
        $qty = [];
        $calCost = [];
        $unitCost = [];
        $refUnit = [];
        $creditUnit = [];
        $estimate = [];
        for ($i = 1; $i <= 3; $i++) {
            $skuCol = 'sku_qty' . $i;
            $decoded = json_decode($versionDetail->$skuCol ?? '[]', true);
            $qty[] = is_array($decoded) ? (float) array_sum($decoded) : 0;
            $calCost[] = round((float) ($versionDetail->{'actual_cost' . $i} ?? 0), 4);
            $unitCost[] = round((float) ($versionDetail->{'unit_cost' . $i} ?? 0), 4);
            $estimate[] = round((float) (
                $versionDetail->{'final_price' . $i}
                    ?? $versionDetail->{'price' . $i}
                    ?? 0
            ), 2);
        }

        $refDecoded = json_decode($versionDetail->referral_unitprice ?? '[]', true);
        $creditDecoded = json_decode($versionDetail->credit_unitprice ?? '[]', true);
        for ($i = 0; $i < 3; $i++) {
            $refUnit[] = isset($refDecoded[$i]) && is_numeric($refDecoded[$i])
                ? round((float) $refDecoded[$i], 4)
                : $unitCost[$i];
            $creditUnit[] = isset($creditDecoded[$i]) && is_numeric($creditDecoded[$i])
                ? round((float) $creditDecoded[$i], 4)
                : $unitCost[$i];
        }

        $dims = json_decode($versionDetail->dimension ?? '[]', true);
        $dimNums = [];
        $sizeParts = [];
        if (is_array($dims)) {
            foreach ($dims as $d) {
                if ($d === null || $d === '') {
                    continue;
                }
                $num = round((float) $d, 4);
                $dimNums[] = $num;
                $sizeParts[] = $num . ' Inch';
            }
        }
        $finishedSize = count($sizeParts) ? implode(' × ', $sizeParts) : null;

        $shipping = 'DAP (Delivered At Place)';
        try {
            if (in_array((int) ($versionDetail->ups_service ?? 0), [5, 10], true)) {
                $svc = optional($versionDetail->shipmentService)->service
                    ?? optional($versionDetail->shipmentService)->name;
                if ($svc) {
                    $shipping = (string) $svc;
                }
            }
        } catch (\Throwable $e) {
        }

        $finishes = null;
        $extraFinishes = null;
        try {
            $finishes = $versionDetail->finishes_data ?? null;
            $extraFinishes = $versionDetail->extra_finishes_data ?? null;
        } catch (\Throwable $e) {
        }

        $productName = $versionDetail->job_name
            ?: optional($detail->category)->name
            ?: optional($detail->sanalite_category)->name
            ?: null;

        $area = null;
        try {
            if (isset($versionDetail->area) && $versionDetail->area !== null && $versionDetail->area !== '') {
                $area = round((float) $versionDetail->area, 3);
            } elseif (isset($detail->area) && $detail->area !== null && $detail->area !== '') {
                $area = round((float) $detail->area, 3);
            }
        } catch (\Throwable $e) {
        }

        $shipmentCost = [];
        $productCost = [];
        $totalUnitCost = [];
        for ($i = 1; $i <= 3; $i++) {
            $sc = $versionDetail->{'shipment_cost_' . $i}
                ?? $versionDetail->{'shipment_cost' . $i}
                ?? null;
            $pc = $versionDetail->{'product_cost' . $i}
                ?? null;
            $shipmentCost[] = $sc !== null && $sc !== '' ? round((float) $sc, 4) : 0;
            $productCost[] = $pc !== null && $pc !== '' ? round((float) $pc, 4) : 0;
            $totalUnitCost[] = round($shipmentCost[$i - 1] + $productCost[$i - 1], 4);
        }
        try {
            $pcArr = json_decode($versionDetail->product_cost ?? '[]', true);
            if (is_array($pcArr) && count($pcArr) >= 3) {
                for ($i = 0; $i < 3; $i++) {
                    if (is_numeric($pcArr[$i])) {
                        $productCost[$i] = round((float) $pcArr[$i], 4);
                        $totalUnitCost[$i] = round($shipmentCost[$i] + $productCost[$i], 4);
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        $features = trim(implode(' + ', array_filter([
            $finishes ? strtoupper((string) $finishes) : null,
            $extraFinishes ? strtoupper((string) $extraFinishes) : null,
        ])));

        return [
            'brand' => 'QUOTE',
            'version' => $versionIndex,
            'version_label' => 'Quote V' . $versionIndex,
            'query_no' => trim(($order->order_ref ?? '') . ' / ' . ($detail->order_no ?? 1) . ' (Version ' . $versionIndex . ')'),
            'order_ref' => $order->order_ref,
            'product' => $productName,
            'customer' => optional($order->customer)->company_name
                ?: optional($order->customer)->name,
            'job_name' => $versionDetail->job_name,
            'no_of_skus' => (int) ($versionDetail->no_of_qty ?? 1),
            'area' => $area,
            'turnaround_label' => function_exists('quoteTurnaroundTimeLabel')
                ? quoteTurnaroundTimeLabel($versionDetail->ups_service)
                : 'Turnaround Time',
            'turnaround_time' => $versionDetail->time
                ? ((string) $versionDetail->time . ' (*T&C Applies)')
                : null,
            'shipping' => $shipping,
            'stock' => optional($versionDetail->material)->product_name,
            'material' => optional($versionDetail->material)->product_name,
            'finished_size' => $finishedSize,
            'dimension' => count($dimNums) ? implode(' x ', $dimNums) : null,
            'dimension_values' => $dimNums,
            'finishing' => $finishes ? strtoupper((string) $finishes) : null,
            'extra_finishes' => $extraFinishes ? strtoupper((string) $extraFinishes) : null,
            'features' => $features !== '' ? $features : null,
            'representative' => $repName,
            'tiers' => [
                'quantities' => $qty,
                'shipment_cost' => $shipmentCost,
                'product_cost' => $productCost,
                'total_unit_cost' => $totalUnitCost,
                'cal_cost' => $calCost,
                'unit_cost' => $unitCost,
                'unit_cost_after_ref' => $refUnit,
                'unit_cost_after_credit' => $creditUnit,
                'estimate_price' => $estimate,
            ],
        ];
    }

    /**
     * Calculator save — wraps combineForCalculatePriceUpdate.
     */
    public function saveCalculatePrice(Request $request, $id)
    {
        if (!checkUserRoles('admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Access Error — admin role required',
            ], 403);
        }

        $request->merge(['mobile_app' => 1]);

        // Normalize JSON body into the form arrays combineForCalculatePriceUpdate expects
        $this->normalizeCalculatePricePayload($request);

        // Phase 1: auto-mark new attachments viewed so native save isn't blocked
        try {
            $attachmentService = app(ProjectAttachmentService::class);
            $viewed = $request->input('pricing_viewed_attachment_ids', []);
            if (!is_array($viewed)) {
                $viewed = [];
            }
            $unviewed = $attachmentService->getUnviewedNewAttachmentIds((int) $id, $viewed);
            $request->merge([
                'pricing_viewed_attachment_ids' => array_values(array_unique(array_merge($viewed, $unviewed))),
            ]);
        } catch (\Throwable $e) {
            // keep existing payload
        }

        $result = $this->orderController()->combineForCalculatePriceUpdate($request, $id, 4);

        $ok = ($result['alert-type'] ?? '') === 'success';

        return response()->json([
            'status' => $ok ? 'success' : 'error',
            'message' => $result['message'] ?? ($ok ? 'Update Successfully' : 'Update failed'),
            'alert-type' => $result['alert-type'] ?? ($ok ? 'success' : 'error'),
        ], $ok ? 200 : 422);
    }

    protected function serializeCalculatePriceDetail($detail, $order = null, bool $foldingLive = false): array
    {
        $qty = [
            $this->sumSkuQty($detail->sku_qty1),
            $this->sumSkuQty($detail->sku_qty2),
            $this->sumSkuQty($detail->sku_qty3),
        ];

        $wps = $this->decodeNumericList($detail->wps, 3);
        $skuNames = $this->decodeList($detail->sku_name);
        $sku1 = $this->decodeList($detail->sku_qty1);
        $sku2 = $this->decodeList($detail->sku_qty2);
        $sku3 = $this->decodeList($detail->sku_qty3);

        $skus = [];
        $skuCount = max(count($skuNames), count($sku1), count($sku2), count($sku3));
        for ($i = 0; $i < $skuCount; $i++) {
            $skus[] = [
                'name' => (string) ($skuNames[$i] ?? ('SKU ' . ($i + 1))),
                'qty' => [
                    (float) ($sku1[$i] ?? 0),
                    (float) ($sku2[$i] ?? 0),
                    (float) ($sku3[$i] ?? 0),
                ],
            ];
        }

        $dimensions = [];
        try {
            $asArray = $detail->dimensions_as_array ?? null;
            if (is_array($asArray) && count($asArray) > 0) {
                foreach ($asArray as $dim) {
                    if (!is_array($dim)) {
                        continue;
                    }
                    $inch = $dim['inch'] ?? null;
                    if ($inch === null || $inch === '') {
                        continue;
                    }
                    $inchNum = is_numeric($inch) ? (float) $inch : null;
                    $old = $dim['old'] ?? null;
                    $dimensions[] = [
                        'name' => (string) ($dim['name'] ?? 'Dim'),
                        'inch' => $inchNum !== null ? $inchNum : (string) $inch,
                        'mm' => isset($dim['mm']) && is_numeric($dim['mm'])
                            ? (float) $dim['mm']
                            : ($inchNum !== null ? round($inchNum * 25.4, 2) : null),
                        'old' => $old !== null && $old !== ''
                            ? (is_numeric($old) ? (float) $old : (string) $old)
                            : null,
                    ];
                }
            }
        } catch (\Throwable $e) {
            $dimensions = [];
        }

        if (count($dimensions) === 0) {
            $dimNames = $this->decodeList(optional($detail->usOrderdelImg)->dimension_name);
            $dimValues = $this->decodeList($detail->dimension);
            $dimCount = max(count($dimNames), count($dimValues));
            for ($i = 0; $i < $dimCount; $i++) {
                $inch = $dimValues[$i] ?? null;
                $name = $dimNames[$i] ?? ('Dim ' . ($i + 1));
                if ($inch === null || $inch === '') {
                    continue;
                }
                $inchNum = is_numeric($inch) ? (float) $inch : null;
                $dimensions[] = [
                    'name' => (string) $name,
                    'inch' => $inchNum !== null ? $inchNum : (string) $inch,
                    'mm' => $inchNum !== null ? round($inchNum * 25.4, 2) : null,
                    'old' => null,
                ];
            }
        }

        $dimensionDisplay = count($dimensions)
            ? implode(' × ', array_map(static function ($d) {
                return (string) $d['inch'];
            }, $dimensions))
            : $this->formatScalarOrList($detail->dimension);

        $type = (int) $detail->type;
        if ($type === 1) {
            $categoryName = 'Boxes';
        } elseif ($type === 2) {
            $categoryName = 'Mylor Bags';
        } else {
            $categoryName = optional($detail->category)->name
                ?? optional($detail->sanalite_category)->name
                ?? ('Type ' . $type);
        }

        $productName = optional($detail->usOrderdelImg)->img_name
            ?? optional($detail->sanalite_category)->name
            ?? $detail->job_name;

        $finishes = [];
        // Only hide pricing-only folding rows (CIP / Die Making / Striping)
        $pricingOnlyFinishIds = function_exists('onlyPricingFinishIds')
            ? onlyPricingFinishIds()
            : [];

        // Web parity: QueryDetailFinishing.value → "Spout(8mm)" / "Magnet(2)" etc.
        $finishValueById = [];
        $finishValueByName = [];
        try {
            foreach ($detail->all_finishing ?? [] as $row) {
                $rawVal = $row->value ?? null;
                if ($rawVal === null || $rawVal === '' || $rawVal === false) {
                    continue;
                }
                $val = trim((string) $rawVal);
                if ($val === '' || $val === '0' || strtolower($val) === 'null') {
                    continue;
                }
                $fid = (int) ($row->finishing_id ?? 0);
                if ($fid > 0) {
                    $finishValueById[$fid] = $val;
                }
                $fname = optional($row->finish_name)->name
                    ?? optional($row->finish_name)->option_name
                    ?? null;
                if ($fname) {
                    $finishValueByName[strtolower(trim((string) $fname))] = $val;
                }
            }
        } catch (\Throwable $e) {
            $finishValueById = [];
            $finishValueByName = [];
        }

        $appendFinishValue = static function (string $label, int $finishId = 0) use ($finishValueById, $finishValueByName): string {
            // Already has "(…)" from a previous pass / legacy string
            if (preg_match('/\([^)]+\)\s*$/', $label)) {
                return $label;
            }
            $val = null;
            if ($finishId > 0 && isset($finishValueById[$finishId])) {
                $val = $finishValueById[$finishId];
            } else {
                $key = strtolower(trim($label));
                if (isset($finishValueByName[$key])) {
                    $val = $finishValueByName[$key];
                }
            }
            if ($val === null || $val === '') {
                return $label;
            }
            return $label . '(' . $val . ')';
        };

        try {
            foreach ($detail->all_finishing_name ?? [] as $finish) {
                $finishId = (int) ($finish->id ?? $finish->finishing_id ?? 0);
                if ($finishId && in_array($finishId, $pricingOnlyFinishIds, true)) {
                    continue;
                }
                $label = $finish->name
                    ?? $finish->option_name
                    ?? $finish->finishing_name
                    ?? null;
                if ($label) {
                    $finishes[] = $appendFinishValue((string) $label, $finishId);
                }
            }
        } catch (\Throwable $e) {
            $finishes = [];
        }

        // Legacy finish JSON columns (web view).
        // Web: hanghole==0 → omit hole type; hanghole==1 → "Hang Hole ($hole)".
        // Do not emit bare `hole` when hang hole is No (stale Round/Euro otherwise).
        $hangholeRaw = $detail->hanghole ?? null;
        $hangholeOn = false;
        if ($hangholeRaw !== null && $hangholeRaw !== '' && $hangholeRaw !== '0' && $hangholeRaw !== 0) {
            $hangholeDecoded = is_string($hangholeRaw)
                ? (json_decode($hangholeRaw, true) ?: $hangholeRaw)
                : $hangholeRaw;
            if (is_array($hangholeDecoded)) {
                foreach ($hangholeDecoded as $item) {
                    if (!is_scalar($item)) {
                        continue;
                    }
                    $label = strtolower(trim((string) $item));
                    if ($label === '' || $label === '0' || $label === 'no'
                        || $label === 'hang hole no' || $label === 'hanghole no') {
                        continue;
                    }
                    if ($label === '1' || $label === 'yes' || str_contains($label, 'yes')
                        || $label === 'hang hole' || $label === 'hanghole') {
                        $hangholeOn = true;
                        break;
                    }
                    // Any other non-empty hanghole token (e.g. "Hang Hole Yes")
                    $hangholeOn = true;
                    break;
                }
            } elseif (is_scalar($hangholeDecoded)) {
                $label = strtolower(trim((string) $hangholeDecoded));
                $hangholeOn = $label !== '' && $label !== '0' && $label !== 'no'
                    && $label !== 'hang hole no' && $label !== 'hanghole no';
            }
        }

        foreach (['first', 'glass', 'pasting', 'cut', 'bossing', 'zipper', 'tear_notch', 'hanghole', 'hole'] as $finishCol) {
            if ($finishCol === 'hole' && !$hangholeOn) {
                continue;
            }
            $raw = $detail->{$finishCol} ?? null;
            if ($raw === null || $raw === '' || $raw === '0' || $raw === 0) {
                continue;
            }
            $decoded = is_string($raw) ? (json_decode($raw, true) ?: $raw) : $raw;
            if (is_array($decoded)) {
                foreach ($decoded as $item) {
                    if (is_scalar($item) && (string) $item !== '') {
                        $finishes[] = $appendFinishValue((string) $item);
                    }
                }
            } elseif (is_scalar($decoded) && (string) $decoded !== '') {
                $finishes[] = $appendFinishValue((string) $decoded);
            }
        }

        // Ensure valued finishes show as Name(value); upgrade bare names already listed
        try {
            foreach ($detail->all_finishing ?? [] as $row) {
                $fid = (int) ($row->finishing_id ?? 0);
                if ($fid && in_array($fid, $pricingOnlyFinishIds, true)) {
                    continue;
                }
                if ($fid <= 0 || !isset($finishValueById[$fid])) {
                    continue;
                }
                $fname = optional($row->finish_name)->name
                    ?? optional($row->finish_name)->option_name
                    ?? null;
                if (!$fname) {
                    continue;
                }
                $labeled = $appendFinishValue((string) $fname, $fid);
                $found = false;
                foreach ($finishes as $idx => $existing) {
                    $base = preg_replace('/\s*\([^)]*\)\s*$/', '', (string) $existing);
                    if (strcasecmp(trim((string) $base), trim((string) $fname)) === 0) {
                        $finishes[$idx] = $labeled;
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $finishes[] = $labeled;
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $finishes = array_values(array_unique($finishes));

        $unitCost = [
            round((float) ($detail->unit_cost1 ?? 0), 3),
            round((float) ($detail->unit_cost2 ?? 0), 3),
            round((float) ($detail->unit_cost3 ?? 0), 3),
        ];

        // Web: Calc input = live unit_price (or folding layout calc); Old tooltip = saved actual_cost*
        $oldActualCost = [
            round((float) ($detail->actual_cost1 ?? 0), 3),
            round((float) ($detail->actual_cost2 ?? 0), 3),
            round((float) ($detail->actual_cost3 ?? 0), 3),
        ];
        $actualCost = $this->resolveDisplayCalculatedCost($detail, $order, $foldingLive, $oldActualCost);

        $productCost = $this->tierValues(
            $detail->product_cost,
            $detail->product_cost1 ?? null,
            $detail->product_cost2 ?? null,
            $detail->product_cost3 ?? null
        );
        $shipmentCostUnit = $this->tierValues(
            $detail->shipment_cost_unit,
            $detail->shipment_cost_1 ?? ($detail->shipment_cost1 ?? null),
            $detail->shipment_cost_2 ?? ($detail->shipment_cost2 ?? null),
            $detail->shipment_cost_3 ?? ($detail->shipment_cost3 ?? null)
        );
        // Web mylar: live hydrate sets in-memory ship_cost (not always DB shipment_cost_unit)
        if (is_array($detail->ship_cost ?? null)) {
            $liveShip = $this->normalizeUnitPriceTriplet($detail->ship_cost, [0, 0, 0]);
            if (array_sum($liveShip) > 0) {
                $shipmentCostUnit = $liveShip;
            }
        }
        $shipmentCostPerKg = $this->tierValues($detail->shipment_cost_per_kg);
        $totalShipmentCost = $this->tierValues($detail->total_shipment_cost);
        $productCostPerKg = $this->tierValues($detail->product_cost_per_kg);
        $totalProductCost = $this->tierValues($detail->total_product_cost);
        $totalUnitPrice = $this->tierValues($detail->total_unit_price);
        $finalCost = $this->tierValues(
            $detail->final_cost,
            $detail->final_cost1 ?? null,
            $detail->final_cost2 ?? null,
            $detail->final_cost3 ?? null
        );
        $premiumPercentage = $this->tierDisplayList($detail->premium_percentage);
        $premiumAmount = $this->tierValues($detail->premium_amount);
        $extraPrices = $this->tierValues($detail->extra_prices);
        $startupCharges = $this->tierValues($detail->startup_charges);
        // Web Product Cost / Unit = unit_price − ship − startup when product_cost empty
        $hasProduct = false;
        foreach ($productCost as $pc) {
            if ((float) $pc > 0) {
                $hasProduct = true;
                break;
            }
        }
        if (!$hasProduct && is_array($detail->unit_price ?? null)) {
            $up = $this->normalizeUnitPriceTriplet($detail->unit_price, [0, 0, 0]);
            for ($i = 0; $i < 3; $i++) {
                $net = round(
                    (float) $up[$i]
                    - (float) ($shipmentCostUnit[$i] ?? 0)
                    - (float) ($startupCharges[$i] ?? 0),
                    3
                );
                if ($net > 0) {
                    $productCost[$i] = $net;
                }
            }
        }
        $plans = $this->tierDisplayList($detail->plans);

        // Folding live: mirror web applyBest → updatePrices (Prod/Ship/Premium/Final were zeros on mobile)
        if ($foldingLive && $order) {
            try {
                $controller = $this->orderController();
                if (method_exists($controller, 'mobileFoldingLiveCostBreakdown')) {
                    $bd = $controller->mobileFoldingLiveCostBreakdown($order, $detail);
                    if (is_array($bd) && isset($bd[1], $bd[2], $bd[3])) {
                        $hasSavedPlans = false;
                        foreach ($plans as $p) {
                            if ($p !== null && $p !== '') {
                                $hasSavedPlans = true;
                                break;
                            }
                        }
                        for ($i = 0; $i < 3; $i++) {
                            $tier = $i + 1;
                            $row = $bd[$tier];
                            $productCost[$i] = (float) ($row['product_unit'] ?? 0);
                            $shipmentCostUnit[$i] = (float) ($row['ship_unit'] ?? 0);
                            $productCostPerKg[$i] = (float) ($row['product_per_kg'] ?? 0);
                            $totalProductCost[$i] = (float) ($row['product_total'] ?? 0);
                            $totalShipmentCost[$i] = (float) ($row['shipment_total'] ?? 0);
                            $shipmentCostPerKg[$i] = (float) ($row['ship_per_kg'] ?? 0);
                            $totalUnitPrice[$i] = (float) ($row['total_unit'] ?? 0);
                            $pct = (float) ($row['premium_pct'] ?? 0);
                            $premiumPercentage[$i] = $pct > 0 ? ($pct . ' %') : null;
                            $premiumAmount[$i] = (float) ($row['premium_amount'] ?? 0);
                            $actualCost[$i] = (float) ($row['calc_unit'] ?? $actualCost[$i] ?? 0);
                            if (!$hasSavedPlans && !empty($row['plan'])) {
                                $plans[$i] = (string) $row['plan'];
                            }
                            // Web updateCalculatedPrice Suggested:
                            // plans/previousSuggested → saved unit_cost + extra; else Calc
                            $ex = (float) ($extraPrices[$i] ?? 0);
                            if ($hasSavedPlans && ((float) ($unitCost[$i] ?? 0)) > 0) {
                                $unitCost[$i] = round((float) $unitCost[$i] + $ex, 3);
                            } else {
                                $unitCost[$i] = round((float) ($actualCost[$i] ?? 0), 3);
                            }
                            $wpsVal = (float) ($wps[$i] ?? 0);
                            if ($wpsVal <= 0) {
                                $wpsVal = 1.0;
                            }
                            $q = (float) ($qty[$i] ?? 0);
                            $finalCost[$i] = (int) (((float) $unitCost[$i] * $q) / $wpsVal);
                        }
                    }
                }
            } catch (\Throwable $e) {
                // keep DB values
            }
        }

        // Web JS: if unit_cost empty/0 → seed Suggested from Calc (unit_price)
        for ($i = 0; $i < 3; $i++) {
            if (!($unitCost[$i] > 0) && isset($actualCost[$i]) && (float) $actualCost[$i] > 0) {
                $unitCost[$i] = round((float) $actualCost[$i], 3);
            }
        }
        $selectedTiers = array_values(array_filter(array_map('intval', $this->decodeList($detail->selected_tier))));
        $oldSuggested = $this->tierValues($detail->old_suggested);
        $oldSuggestedPrice = $this->tierValues($detail->old_suggested_price);
        $oldFinalCost = $this->tierValues($detail->old_final_cost);
        $oldTotal = $this->tierValues($detail->old_total);

        $referralUnit = $this->tierValues($detail->referral_unitprice);
        $referralTotal = $this->tierValues($detail->referral_totalprice);
        $referralPct = $detail->referral_percentage !== null && $detail->referral_percentage !== ''
            ? (float) $detail->referral_percentage
            : null;
        // Web fills referral via JS from suggested × % — hydrate when customer is referral
        try {
            $customer = $order ? ($order->customer ?? null) : null;
            $isReferral = $customer && (!empty($customer->referral_id) || !empty($order->referral_charge ?? null));
            if ($isReferral) {
                if ($referralPct === null && $customer->referral_commission !== null && $customer->referral_commission !== '') {
                    $referralPct = (float) $customer->referral_commission;
                }
                $sumRef = array_sum(array_map('floatval', $referralUnit));
                if ($sumRef <= 0 && $referralPct !== null && $referralPct > 0) {
                    $referralUnit = [
                        round(((float) ($unitCost[0] ?? 0)) * $referralPct / 100, 3),
                        round(((float) ($unitCost[1] ?? 0)) * $referralPct / 100, 3),
                        round(((float) ($unitCost[2] ?? 0)) * $referralPct / 100, 3),
                    ];
                    $referralTotal = [
                        round($referralUnit[0] * (float) ($qty[0] ?? 0), 2),
                        round($referralUnit[1] * (float) ($qty[1] ?? 0), 2),
                        round($referralUnit[2] * (float) ($qty[2] ?? 0), 2),
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        $creditUnit = $this->tierValues($detail->credit_unitprice);
        $creditTotal = $this->tierValues($detail->credit_totalprice);

        $price = [
            $this->nullableFloat($detail->price1) ?? round($unitCost[0] * $qty[0], 2),
            $this->nullableFloat($detail->price2) ?? round($unitCost[1] * $qty[1], 2),
            $this->nullableFloat($detail->price3) ?? round($unitCost[2] * $qty[2], 2),
        ];

        $weightList = $this->decodeList($detail->single_unit_weight ?? $detail->weight ?? null);
        $weight = null;
        if (count($weightList)) {
            $weight = is_numeric($weightList[0]) ? (float) $weightList[0] : null;
        } elseif (is_numeric($detail->weight ?? null)) {
            $weight = (float) $detail->weight;
        }

        $layFlat = null;
        if ($type === 2 && count($dimensions) >= 2) {
            $d0 = $dimensions[0]['inch'] ?? null;
            $d1 = $dimensions[1]['inch'] ?? null;
            if (is_numeric($d0) && is_numeric($d1)) {
                $layFlat = round(((float) $d0 + (float) $d1) * 2, 2);
            }
        }

        return [
            'id' => $detail->id,
            'job_name' => $detail->job_name,
            'product_name' => $productName,
            'category_name' => $categoryName,
            'type' => $type,
            'is_boxes' => $type === 1,
            'is_mylar' => $type === 2,
            'dimension' => $dimensionDisplay,
            'dimensions' => $dimensions,
            'no_of_qty' => $detail->no_of_qty,
            'area' => $detail->area !== null ? (float) $detail->area : null,
            'layflat' => $layFlat,
            'ups_service' => $detail->ups_service,
            'shipment_service' => optional($detail->shipmentService)->service
                ?? optional($detail->shipmentService)->name
                ?? null,
            'turnaround_time' => $detail->time,
            'board_id' => $detail->board_id,
            'material_name' => optional($detail->material)->product_name
                ?? optional($detail->material)->name
                ?? null,
            'thickness_micro' => $detail->thickness_micro ?? null,
            'thickness_mil' => $detail->thickness_mil ?? null,
            'print_machine' => $detail->print_machine ?? null,
            'production_country' => $detail->production_country ?? null,
            'finishes' => $finishes,
            'skus' => $skus,
            'plans' => $plans,
            'order_no' => $detail->order_no ?? null,
            'qty' => $qty,
            'wps' => $wps,
            'selected_tiers' => $selectedTiers,
            'unit_cost' => $unitCost,
            'actual_cost' => $actualCost,
            // Saved calculated cost (web change_actual_price / tooltip Old)
            'old_actual_cost' => $oldActualCost,
            'price' => $price,
            'total_price' => $price,
            'weight' => $weight,
            'vol_weight' => $this->nullableFloat($detail->vol_weight ?? null),
            'product_cost' => $productCost,
            'product_cost_per_kg' => $productCostPerKg,
            'total_product_cost' => $totalProductCost,
            'total_unit_price' => $totalUnitPrice,
            'shipment_cost' => $shipmentCostUnit,
            'shipment_cost_unit' => $shipmentCostUnit,
            'shipment_cost_per_kg' => $shipmentCostPerKg,
            'total_shipment_cost' => $totalShipmentCost,
            'startup_charges' => $startupCharges,
            'extra_prices' => $extraPrices,
            'premium_percentage' => $premiumPercentage,
            'premium_amount' => $premiumAmount,
            'final_cost' => $finalCost,
            'old_suggested' => $oldSuggested,
            'old_suggested_price' => $oldSuggestedPrice,
            'old_final_cost' => $oldFinalCost,
            'old_total' => $oldTotal,
            'referral_percentage' => $referralPct,
            'referral_unit_price' => $referralUnit,
            'referral_total_price' => $referralTotal,
            'credit_unit_price' => $creditUnit,
            'credit_total_price' => $creditTotal,
            'final_unit_price' => [
                $this->nullableFloat($detail->final_unit_price1 ?? null),
                $this->nullableFloat($detail->final_unit_price2 ?? null),
                $this->nullableFloat($detail->final_unit_price3 ?? null),
            ],
            'final_total_price' => [
                $this->nullableFloat($detail->final_price1 ?? null),
                $this->nullableFloat($detail->final_price2 ?? null),
                $this->nullableFloat($detail->final_price3 ?? null),
            ],
            'special_requirement' => (($sr = trim((string) ($detail->special_requirement ?? ''))) !== '')
                ? $sr
                : null,
            // Sale-rep project attachments only (query_detail_attachments / Firebase).
            // Do NOT include subcategory die-line (usOrderdelImg) here.
            'attachments' => $this->serializeDetailAttachments($detail, $order),
            // From UsCustomerOrderLatestDetails audit accessors (same as web calculate-price)
            'audit_changes' => $this->buildDetailAuditChanges($detail, $qty, $oldActualCost, $actualCost),
            'quote_versions' => $this->serializeQuoteVersions((int) $detail->id),
        ];
    }

    /**
     * Append sale-rep project attachments at the end of mobile quote HTML.
     * Uses QueryDetailAttachment (Firebase) — not subcategory / usOrderdelImg.
     */
    protected function buildQuoteAttachmentsHtml($order): string
    {
        try {
            $details = $order->order_Detail ?? collect();
            if (!$details || count($details) === 0) {
                return '';
            }

            $service = app(ProjectAttachmentService::class);
            $sections = '';
            $total = 0;

            foreach ($details as $index => $detail) {
                $attachments = $service->getByDetailId((int) $detail->id);
                if (empty($attachments)) {
                    continue;
                }
                $total += count($attachments);
                $label = trim((string) ($detail->job_name ?? ''));
                if ($label === '') {
                    $label = 'Project ' . ((int) $index + 1);
                }

                $items = '';
                foreach ($attachments as $row) {
                    $url = trim((string) ($row['url'] ?? ''));
                    if ($url === '') {
                        continue;
                    }
                    $name = e((string) ($row['name'] ?? 'Attachment'));
                    $type = strtolower((string) ($row['type'] ?? $row['file_type'] ?? ''));
                    $mime = strtolower((string) ($row['mime'] ?? ''));
                    $isImage = $type === 'image'
                        || strpos($mime, 'image/') === 0
                        || preg_match('/\.(jpe?g|png|gif|webp|bmp)(\?|$)/i', $url);

                    if ($isImage) {
                        $preview = '<img src="' . e($url) . '" alt="' . $name . '">';
                    } else {
                        $badge = strtoupper($type !== '' ? $type : 'FILE');
                        $preview = '<div class="quote-attachment-file">' . e($badge) . '</div>';
                    }

                    $items .= '<a class="quote-attachment-item" href="' . e($url) . '" target="_blank" rel="noopener">'
                        . $preview
                        . '<span class="quote-attachment-name">' . $name . '</span>'
                        . '</a>';
                }

                if ($items === '') {
                    continue;
                }

                $sections .= '<div class="quote-attachments-project">'
                    . '<div class="quote-attachments-project-title">' . e($label) . '</div>'
                    . '<div class="quote-attachments-grid">' . $items . '</div>'
                    . '</div>';
            }

            if ($sections === '' || $total === 0) {
                return '';
            }

            return '<div class="quote-attachments">'
                . '<h3>Project Attachments (' . (int) $total . ')</h3>'
                . $sections
                . '</div>';
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Project attachments for native price calculator (Firebase URLs).
     */
    protected function serializeDetailAttachments($detail, $order = null): array
    {
        try {
            $service = app(ProjectAttachmentService::class);
            $attachments = $service->getByDetailId((int) $detail->id);
            $queryId = (int) (
                $order->id
                    ?? $detail->us_customer_order_id
                    ?? 0
            );
            $newIds = $queryId > 0
                ? $service->getNewAttachmentIdsForDetail($queryId, (int) $detail->id)
                : [];
            $newLookup = array_fill_keys(array_map('intval', $newIds), true);

            return array_map(static function (array $row) use ($newLookup) {
                $id = isset($row['id']) ? (int) $row['id'] : null;
                $row['is_new'] = $id !== null && isset($newLookup[$id]);

                return $row;
            }, $attachments);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Same data as web revision-comments-panel (pending_approvals + comments_for_manager).
     */
    protected function serializeRevisionComments($order): array
    {
        $rows = [];
        try {
            $pending = function_exists('loadQueryRevisionComments')
                ? loadQueryRevisionComments($order->id)
                : DB::table('pending_approvals')
                    ->where('module', 'query')
                    ->where('module_id', $order->id)
                    ->orderByDesc('id')
                    ->get(['id', 'comments', 'created_at']);

            $entries = function_exists('formatQueryApprovalDisplayEntries')
                ? formatQueryApprovalDisplayEntries($pending)
                : [];

            foreach ($entries as $entry) {
                $rows[] = [
                    'text' => $entry['text'] ?? '',
                    'date' => $entry['time'],
                    'date_label' => date('M d, Y H:i', strtotime((string) $entry['time'])),
                    'user' => $entry['user'] ?? null,
                    'type' => $entry['type'] ?? 'revision',
                    'badge' => $entry['badge'] ?? null,
                    'title' => $entry['title'] ?? null,
                    'subtitle' => $entry['subtitle'] ?? null,
                    'faults' => $entry['faults'] ?? [],
                    'request' => $entry['request'] ?? '',
                    'approval' => $entry['approval'] ?? '',
                ];
            }

            $forManager = json_decode($order->comments_for_manager ?? '[]', true);
            if (is_array($forManager)) {
                foreach ($forManager as $ts => $text) {
                    $text = trim((string) $text);
                    if ($text === '') {
                        continue;
                    }
                    $rows[] = [
                        'text' => $text,
                        'date' => (string) $ts,
                        'date_label' => date('M d, Y H:i', strtotime((string) $ts)),
                        'user' => null,
                        'type' => 'manager',
                        'badge' => 'Manager',
                    ];
                }
            }

            usort($rows, function ($a, $b) {
                return strtotime($b['date'] ?: '1970-01-01') <=> strtotime($a['date'] ?: '1970-01-01');
            });
        } catch (\Throwable $e) {
            return [];
        }

        return $rows;
    }

    /**
     * Historical quote snapshots for a project line (web Quote V1 / V2 buttons).
     */
    protected function serializeQuoteVersions(int $detailId): array
    {
        try {
            $versions = DB::table('quote_versions')
                ->where('query_detail_id', $detailId)
                ->orderBy('id')
                ->get([
                    'id',
                    'unit_cost1',
                    'unit_cost2',
                    'unit_cost3',
                    'actual_cost1',
                    'actual_cost2',
                    'actual_cost3',
                    'approved',
                    'created_at',
                ]);
        } catch (\Throwable $e) {
            return [];
        }

        $out = [];
        foreach ($versions as $i => $row) {
            $out[] = [
                'id' => (int) $row->id,
                'version' => $i + 1,
                'label' => 'Quote V' . ($i + 1),
                'unit_cost' => [
                    round((float) ($row->unit_cost1 ?? 0), 4),
                    round((float) ($row->unit_cost2 ?? 0), 4),
                    round((float) ($row->unit_cost3 ?? 0), 4),
                ],
                'actual_cost' => [
                    round((float) ($row->actual_cost1 ?? 0), 4),
                    round((float) ($row->actual_cost2 ?? 0), 4),
                    round((float) ($row->actual_cost3 ?? 0), 4),
                ],
                'approved' => (int) ($row->approved ?? 0),
                'created_at' => $row->created_at ?? null,
                'date_label' => !empty($row->created_at)
                    ? date('M d, Y H:i', strtotime((string) $row->created_at))
                    : null,
            ];
        }

        return $out;
    }

    /**
     * Old→New from model accessors: finishes_changed / changed_finishings,
     * changed_material, change_area, change_qty, noofsku, thickness, dimensions_as_array, previous_ups_service,
     * plus calculated cost (change_actual_price vs live unit_price).
     */
    protected function buildDetailAuditChanges($detail, array $currentQty, array $oldActualCost = [], array $newActualCost = []): array
    {
        $rows = [];

        try {
            // Only vs last quote snapshot (previous_finishes) — not cumulative audit history
            $fc = $detail->finishes_changed ?? null;
            if (is_object($fc)) {
                $fc = (array) $fc;
            }
            $add = array_values(array_filter((array) ($fc['add'] ?? [])));
            $remove = array_values(array_filter((array) ($fc['remove'] ?? [])));
            if (!empty($add) || !empty($remove)) {
                $rows[] = [
                    'label' => 'Finishing',
                    'old' => !empty($remove) ? implode(', ', $remove) : '—',
                    'new' => !empty($add) ? implode(', ', $add) : '—',
                    'add' => $add,
                    'remove' => $remove,
                ];
            }
        } catch (\Throwable $e) {
        }

        try {
            $mat = $detail->changed_material ?? null;
            if (is_object($mat)) {
                $mat = (array) $mat;
            }
            if (is_array($mat) && !empty($mat['is_changed'])) {
                $oldName = (string) ($mat['name'] ?? '');
                $newName = (string) (
                    optional($detail->material)->product_name
                    ?? optional($detail->material)->name
                    ?? ''
                );
                if ($oldName !== '' || $newName !== '') {
                    $rows[] = [
                        'label' => 'Material',
                        'old' => $oldName !== '' ? $oldName : '—',
                        'new' => $newName !== '' ? $newName : '—',
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        try {
            $oldArea = $detail->change_area();
            $newArea = $detail->area;
            if ($oldArea !== null && $oldArea !== '' && is_numeric($oldArea) && is_numeric($newArea)
                && (float) $oldArea != (float) $newArea && (float) $oldArea != 0
            ) {
                $rows[] = [
                    'label' => 'Area',
                    'old' => (string) round((float) $oldArea, 4),
                    'new' => (string) round((float) $newArea, 4),
                ];
            }
        } catch (\Throwable $e) {
        }

        try {
            $oldQty = $detail->change_qty();
            if (is_array($oldQty)) {
                $oldNorm = [
                    (float) ($oldQty[0] ?? 0),
                    (float) ($oldQty[1] ?? 0),
                    (float) ($oldQty[2] ?? 0),
                ];
                $newNorm = [
                    (float) ($currentQty[0] ?? 0),
                    (float) ($currentQty[1] ?? 0),
                    (float) ($currentQty[2] ?? 0),
                ];
                if ($oldNorm !== $newNorm && array_sum($oldNorm) > 0) {
                    $rows[] = [
                        'label' => 'Qty (tiers)',
                        'old' => implode(' / ', $oldNorm),
                        'new' => implode(' / ', $newNorm),
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        try {
            $oldSku = $detail->noofsku();
            $newSku = $detail->no_of_qty;
            if ($oldSku && is_numeric($oldSku) && is_numeric($newSku) && (int) $oldSku !== (int) $newSku) {
                $rows[] = [
                    'label' => 'SKU count',
                    'old' => (string) (int) $oldSku,
                    'new' => (string) (int) $newSku,
                ];
            }
        } catch (\Throwable $e) {
        }

        try {
            $oldThickness = $detail->thickness();
            $newThickness = $detail->thickness_micro;
            if ($oldThickness && is_numeric($oldThickness) && is_numeric($newThickness)
                && (int) $oldThickness !== (int) $newThickness
            ) {
                $rows[] = [
                    'label' => 'Thickness (µ)',
                    'old' => (string) (int) $oldThickness,
                    'new' => (string) (int) $newThickness,
                ];
            }
        } catch (\Throwable $e) {
        }

        try {
            $dims = $detail->dimensions_as_array ?? [];
            if (is_array($dims)) {
                $oldParts = [];
                $newParts = [];
                foreach ($dims as $dim) {
                    if (!is_array($dim)) {
                        continue;
                    }
                    $old = $dim['old'] ?? null;
                    $inch = $dim['inch'] ?? null;
                    $name = (string) ($dim['name'] ?? '');
                    if ($old === null || $old === '' || $inch === null || $inch === '') {
                        continue;
                    }
                    if ((string) $old === (string) $inch) {
                        continue;
                    }
                    $oldParts[] = trim($name . ' ' . $old);
                    $newParts[] = trim($name . ' ' . $inch);
                }
                if (!empty($oldParts)) {
                    $rows[] = [
                        'label' => 'Size / Dimension',
                        'old' => implode(' · ', $oldParts),
                        'new' => implode(' · ', $newParts),
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        try {
            $prevUps = $detail->previous_ups_service;
            if ($prevUps !== null && (int) $prevUps !== (int) ($detail->ups_service ?? 0)) {
                $oldName = optional(\App\UpsShipmentService::find($prevUps))->service
                    ?? optional(\App\UpsShipmentService::find($prevUps))->name
                    ?? ('#' . $prevUps);
                $newName = optional($detail->shipmentService)->service
                    ?? optional($detail->shipmentService)->name
                    ?? ('#' . ($detail->ups_service ?? ''));
                $rows[] = [
                    'label' => 'Service',
                    'old' => (string) $oldName,
                    'new' => (string) $newName,
                ];
            }
        } catch (\Throwable $e) {
        }

        // Calculated Unit Price: Old = saved actual_cost (change_actual_price), New = live unit_price
        try {
            if (count($oldActualCost) >= 3 && count($newActualCost) >= 3) {
                $oldFmt = [
                    round((float) ($oldActualCost[0] ?? 0), 3),
                    round((float) ($oldActualCost[1] ?? 0), 3),
                    round((float) ($oldActualCost[2] ?? 0), 3),
                ];
                $newFmt = [
                    round((float) ($newActualCost[0] ?? 0), 3),
                    round((float) ($newActualCost[1] ?? 0), 3),
                    round((float) ($newActualCost[2] ?? 0), 3),
                ];
                $sumOld = array_sum($oldFmt);
                if ($sumOld > 0 && $oldFmt !== $newFmt) {
                    $rows[] = [
                        'label' => 'Calc',
                        'old' => implode(' / ', $oldFmt),
                        'new' => implode(' / ', $newFmt),
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        // Suggested: old_suggested vs current unit_cost
        try {
            $oldSug = $this->tierValues($detail->old_suggested);
            $newSug = [
                round((float) ($detail->unit_cost1 ?? 0), 3),
                round((float) ($detail->unit_cost2 ?? 0), 3),
                round((float) ($detail->unit_cost3 ?? 0), 3),
            ];
            $oldSugFmt = [
                round((float) ($oldSug[0] ?? 0), 3),
                round((float) ($oldSug[1] ?? 0), 3),
                round((float) ($oldSug[2] ?? 0), 3),
            ];
            if (array_sum($oldSugFmt) > 0 && $oldSugFmt !== $newSug) {
                $rows[] = [
                    'label' => 'Suggested',
                    'old' => implode(' / ', $oldSugFmt),
                    'new' => implode(' / ', $newSug),
                ];
            }
        } catch (\Throwable $e) {
        }

        return $rows;
    }

    protected function resolveFinishLabels(array $items): array
    {
        $ids = [];
        $labels = [];
        foreach ($items as $item) {
            if (is_numeric($item)) {
                $ids[] = (int) $item;
            } else {
                $labels[] = (string) $item;
            }
        }
        if ($ids) {
            $names = \Illuminate\Support\Facades\DB::table('finishing_options')
                ->whereIn('id', $ids)
                ->pluck('name', 'id');
            foreach ($ids as $id) {
                $labels[] = (string) ($names[$id] ?? $id);
            }
        }

        return array_values(array_unique(array_filter($labels)));
    }

    /**
     * Calc row: same as web getDisplayCalculatedUnitTriplet (folding layout → unit_price → DB actual_cost).
     *
     * @return array{0: float, 1: float, 2: float}
     */
    protected function resolveDisplayCalculatedCost($detail, $order, bool $foldingLive, array $fallback): array
    {
        try {
            $controller = $this->orderController();
            if ($order && method_exists($controller, 'mobileCalculatedUnitTriplet')) {
                $trip = $controller->mobileCalculatedUnitTriplet($order, $detail, $foldingLive);
                if (is_array($trip) && count($trip) >= 3) {
                    return [
                        round((float) ($trip[0] ?? 0), 3),
                        round((float) ($trip[1] ?? 0), 3),
                        round((float) ($trip[2] ?? 0), 3),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // fall through
        }

        return $this->normalizeUnitPriceTriplet($detail->unit_price ?? null, $fallback);
    }

    /**
     * Normalize live unit_price whether keys are 0,1,2 or 1,2,3.
     *
     * @return array{0: float, 1: float, 2: float}
     */
    protected function normalizeUnitPriceTriplet($up, array $fallback): array
    {
        if (!is_array($up)) {
            return [
                round((float) ($fallback[0] ?? 0), 3),
                round((float) ($fallback[1] ?? 0), 3),
                round((float) ($fallback[2] ?? 0), 3),
            ];
        }
        if (array_key_exists(0, $up) && array_key_exists(1, $up) && array_key_exists(2, $up)) {
            return [
                round((float) $up[0], 3),
                round((float) $up[1], 3),
                round((float) $up[2], 3),
            ];
        }
        if (array_key_exists(1, $up) && array_key_exists(2, $up) && array_key_exists(3, $up)) {
            return [
                round((float) $up[1], 3),
                round((float) $up[2], 3),
                round((float) $up[3], 3),
            ];
        }
        $vals = array_values($up);
        if (count($vals) >= 3) {
            return [
                round((float) $vals[0], 3),
                round((float) $vals[1], 3),
                round((float) $vals[2], 3),
            ];
        }

        return [
            round((float) ($fallback[0] ?? 0), 3),
            round((float) ($fallback[1] ?? 0), 3),
            round((float) ($fallback[2] ?? 0), 3),
        ];
    }

    /**
     * Prefer JSON tier array; fall back to three scalar columns.
     */
    protected function tierValues($jsonOrList, $a = null, $b = null, $c = null): array
    {
        $list = $this->decodeList($jsonOrList);
        if (count($list) > 0) {
            $out = [];
            for ($i = 0; $i < 3; $i++) {
                $v = $list[$i] ?? null;
                if ($v === null || $v === '') {
                    $out[] = null;
                } elseif (is_numeric($v)) {
                    $out[] = round((float) $v, 4);
                } else {
                    // strip % etc.
                    $num = preg_replace('/[^0-9.\-]/', '', (string) $v);
                    $out[] = is_numeric($num) ? round((float) $num, 4) : null;
                }
            }

            return $out;
        }

        return [
            $this->nullableFloat($a),
            $this->nullableFloat($b),
            $this->nullableFloat($c),
        ];
    }

    protected function tierDisplayList($jsonOrList): array
    {
        $list = $this->decodeList($jsonOrList);
        $out = [];
        for ($i = 0; $i < 3; $i++) {
            $v = $list[$i] ?? null;
            $out[] = ($v === null || $v === '') ? null : (string) $v;
        }

        return $out;
    }

    protected function decodeList($raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        if (is_array($raw)) {
            return array_values($raw);
        }
        if (is_numeric($raw)) {
            return [(float) $raw];
        }
        if (!is_string($raw)) {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values($decoded);
        }

        return [$raw];
    }

    protected function decodeNumericList($raw, int $len = 3): array
    {
        $list = $this->decodeList($raw);
        $out = [];
        for ($i = 0; $i < $len; $i++) {
            $v = $list[$i] ?? 0;
            $out[] = is_numeric($v) ? (float) $v : 0.0;
        }

        return $out;
    }

    protected function formatScalarOrList($raw): string
    {
        if ($raw === null || $raw === '') {
            return '';
        }
        $list = $this->decodeList($raw);
        if (!$list) {
            return is_scalar($raw) ? (string) $raw : '';
        }

        return implode(' × ', array_map(static function ($v) {
            return is_scalar($v) ? (string) $v : '';
        }, $list));
    }

    protected function nullableFloat($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }

        return round((float) $value, 4);
    }

    protected function sumSkuQty($raw): int
    {
        if ($raw === null || $raw === '') {
            return 0;
        }
        if (is_numeric($raw)) {
            return (int) $raw;
        }
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (!is_array($decoded)) {
            return 0;
        }

        return (int) array_sum($decoded);
    }

    /**
     * Accept either legacy form fields or a cleaner JSON body matching web calculate_price save.
     * { thisstatus, details: [{ id, unit_cost, actual_cost, product_cost, shipment_*, ... }], ... }
     */
    protected function normalizeCalculatePricePayload(Request $request): void
    {
        if ($request->has('details') && is_array($request->input('details'))) {
            $editIds = [];
            $suggested = [];
            $calculated = [];
            $unit1 = $unit2 = $unit3 = [];
            $actual1 = $actual2 = $actual3 = [];
            $price1 = $price2 = $price3 = [];
            $turnaround = [];
            $selectedTierMap = [];
            $planByIndex = [];
            $productCost = [];
            $productCostPerKg = [];
            $totalProductCost = [];
            $totalUnitPrice = [];
            $shipmentCostUnit = [];
            $shipmentCostPerKg = [];
            $totalShipmentCost = [];
            $premiumPercentage = [];
            $premiumAmount = [];
            $finalCost = [];
            $wps = [];
            $weight = [];
            $startupCharges = [];
            $extraPrice = [];
            $oldSuggested = [];
            $oldFinalCost = [];
            $oldTotal = [];
            $referralUnit = [];
            $referralTotal = [];
            $referralPct = [];
            $creditUnit = [];
            $creditTotal = [];
            $finalUnitWithCredit = [];
            $upsService = [];
            $printMachine = [];
            $countries = [];

            foreach ($request->input('details') as $index => $row) {
                $editIds[] = $row['id'] ?? null;
                $unit = $this->padTierValues($row['unit_cost'] ?? [0, 0, 0], 0);
                $actual = $this->padTierValues($row['actual_cost'] ?? [0, 0, 0], 0);
                $qty = $this->padTierValues($row['qty'] ?? [0, 0, 0], 0);

                $suggested[$index] = $unit;
                $calculated[$index] = $actual;
                $unit1[] = $unit[0];
                $unit2[] = $unit[1];
                $unit3[] = $unit[2];
                $actual1[] = $actual[0];
                $actual2[] = $actual[1];
                $actual3[] = $actual[2];

                $priceRow = $this->padTierValues($row['price'] ?? $row['total_price'] ?? null, null);
                for ($i = 0; $i < 3; $i++) {
                    if ($priceRow[$i] === null || $priceRow[$i] === '') {
                        $q = (float) ($qty[$i] ?? 0);
                        $priceRow[$i] = $q > 0 ? round(((float) $unit[$i]) * $q, 3) : (float) $unit[$i];
                    }
                }
                $price1[] = $priceRow[0];
                $price2[] = $priceRow[1];
                $price3[] = $priceRow[2];
                $turnaround[] = $row['turnaround_time'] ?? null;

                $detailId = $row['id'] ?? null;
                if ($detailId != null && isset($row['selected_tiers']) && is_array($row['selected_tiers'])) {
                    $selectedTierMap[$detailId] = array_values(array_map('intval', $row['selected_tiers']));
                } elseif ($detailId != null) {
                    $selectedTierMap[$detailId] = [1, 2, 3];
                }

                if (isset($row['plans']) && is_array($row['plans'])) {
                    $planByIndex[$index] = array_values($row['plans']);
                }

                $productCost[$index] = $this->padTierValues(
                    $row['product_cost'] ?? null,
                    null
                );
                $productCostPerKg[$index] = $this->padTierValues($row['product_cost_per_kg'] ?? null, null);
                $totalProductCost[$index] = $this->padTierValues($row['total_product_cost'] ?? null, null);
                $totalUnitPrice[$index] = $this->padTierValues($row['total_unit_price'] ?? null, null);
                $shipmentCostUnit[$index] = $this->padTierValues(
                    $row['shipment_cost_unit'] ?? $row['shipment_cost'] ?? null,
                    null
                );
                $shipmentCostPerKg[$index] = $this->padTierValues($row['shipment_cost_per_kg'] ?? null, null);
                $totalShipmentCost[$index] = $this->padTierValues($row['total_shipment_cost'] ?? null, null);
                $premiumPercentage[$index] = $this->padTierValues($row['premium_percentage'] ?? null, null);
                $premiumAmount[$index] = $this->padTierValues($row['premium_amount'] ?? null, null);
                $finalCost[$index] = $this->padTierValues($row['final_cost'] ?? null, null);
                $wps[$index] = $this->padTierValues($row['wps'] ?? null, null);

                $weightVal = $row['weight'] ?? null;
                if (is_array($weightVal)) {
                    $weight[$index] = $this->padTierValues($weightVal, null);
                } elseif ($weightVal !== null && $weightVal !== '') {
                    $w = is_numeric($weightVal) ? (float) $weightVal : $weightVal;
                    $weight[$index] = [$w, $w, $w];
                } else {
                    $weight[$index] = [null, null, null];
                }

                $startupCharges[$index] = $this->padTierValues($row['startup_charges'] ?? null, null);
                $extraPrice[$index] = $this->padTierValues($row['extra_prices'] ?? $row['extra_price'] ?? null, null);
                $oldSuggested[$index] = $this->padTierValues($row['old_suggested'] ?? null, null);
                $oldFinalCost[$index] = $this->padTierValues($row['old_final_cost'] ?? null, null);
                $oldTotal[$index] = $this->padTierValues($row['old_total'] ?? null, null);

                $refUnitRaw = $row['referral_unit_price'] ?? $row['referral_unitprice'] ?? null;
                if (is_array($refUnitRaw)) {
                    $referralUnit[$index] = $this->padTierValues($refUnitRaw, 0);
                    $referralTotal[$index] = $this->padTierValues(
                        $row['referral_total_price'] ?? $row['referral_totalprice'] ?? null,
                        0
                    );
                    $referralPct[$index] = $row['referral_percentage'] ?? 0;
                }

                $creditUnitRaw = $row['credit_unit_price'] ?? $row['credit_unitprice'] ?? null;
                if (is_array($creditUnitRaw)) {
                    $creditUnit[$index] = $this->padTierValues($creditUnitRaw, 0);
                    $creditTotal[$index] = $this->padTierValues(
                        $row['credit_total_price'] ?? $row['credit_totalprice'] ?? $row['credit_charge_total'] ?? null,
                        0
                    );
                }

                $finalUnitRaw = $row['final_unit_price_with_credit'] ?? $row['final_unit_price'] ?? null;
                if (is_array($finalUnitRaw)) {
                    $finalUnitWithCredit[$index] = $this->padTierValues($finalUnitRaw, null);
                }

                if (array_key_exists('ups_service', $row) && $row['ups_service'] !== null && $row['ups_service'] !== '') {
                    $upsService[$index] = $row['ups_service'];
                }

                if (isset($row['print_machine'])) {
                    $pm = $row['print_machine'];
                    if (is_string($pm)) {
                        $decoded = json_decode($pm, true);
                        $pm = is_array($decoded) ? $decoded : $pm;
                    }
                    $printMachine[$index] = is_array($pm)
                        ? $this->padTierValues($pm, null)
                        : [$pm, $pm, $pm];
                }

                if ($detailId != null && isset($row['production_country']) && $row['production_country'] !== null && $row['production_country'] !== '') {
                    $countries[$detailId] = $row['production_country'];
                }
            }

            $merge = [
                'editid' => $editIds,
                'suggested_price' => $suggested,
                'calculate_price' => $calculated,
                'unit_cost1' => $unit1,
                'unit_cost2' => $unit2,
                'unit_cost3' => $unit3,
                'actual_cost1' => $actual1,
                'actual_cost2' => $actual2,
                'actual_cost3' => $actual3,
                'price1' => $price1,
                'price2' => $price2,
                'price3' => $price3,
                'turnaroundtime' => $turnaround,
                'product_cost_new' => $productCost,
                'product_cost' => $productCost,
                'product_cost_per_kg' => $productCostPerKg,
                'total_product_cost' => $totalProductCost,
                'total_unit_price' => $totalUnitPrice,
                'shipment_cost_unit' => $shipmentCostUnit,
                'shipment_cost_per_kg' => $shipmentCostPerKg,
                'total_shipment_cost' => $totalShipmentCost,
                'premium_percentage' => $premiumPercentage,
                'premium_amount' => $premiumAmount,
                'final_cost' => $finalCost,
                'wps' => $wps,
                'weight' => $weight,
                'startup_charges_overall' => $startupCharges,
                'extra_price' => $extraPrice,
                'old_suggested' => $oldSuggested,
                'old_final_cost' => $oldFinalCost,
                'old_total' => $oldTotal,
                'isMobile' => 1,
                'mobile_app' => 1,
            ];

            if (!empty($selectedTierMap)) {
                $merge['selected_tier'] = $selectedTierMap;
            }
            if (!empty($planByIndex)) {
                $merge['plan'] = $planByIndex;
            }
            if (!empty($referralUnit)) {
                $merge['referral_unitprice'] = $referralUnit;
                $merge['referral_totalprice'] = $referralTotal;
                $merge['referral_percentage'] = $referralPct;
            }
            if (!empty($creditUnit)) {
                $merge['credit_unit_price'] = $creditUnit;
                $merge['credit_charge_total'] = $creditTotal;
            }
            if (!empty($finalUnitWithCredit)) {
                $merge['final_unit_price_with_credit'] = $finalUnitWithCredit;
            }
            if (!empty($upsService)) {
                $merge['ups_service'] = $upsService;
            }
            if (!empty($printMachine)) {
                $merge['print_machine'] = $printMachine;
            }
            if (!empty($countries)) {
                $merge['country'] = $countries;
            }

            $request->merge($merge);
        }

        if ($request->boolean('discuss_with_ceo') || $request->input('discuss_with_ceo') === true) {
            $request->merge(['discuss_with_ceo' => 'on']);
        }

        if (!$request->has('savestatus')) {
            $request->merge(['savestatus' => 0]);
        }

        if (!$request->has('pricing_viewed_attachment_ids')) {
            $request->merge(['pricing_viewed_attachment_ids' => []]);
        }
    }

    /** @return array{0:mixed,1:mixed,2:mixed} */
    protected function padTierValues($raw, $fallback = null): array
    {
        $src = is_array($raw) ? array_values($raw) : [];

        return [
            array_key_exists(0, $src) ? $src[0] : $fallback,
            array_key_exists(1, $src) ? $src[1] : $fallback,
            array_key_exists(2, $src) ? $src[2] : $fallback,
        ];
    }

    /**
     * Slim plan catalog for mobile pickers (matches web planCalculation JSON).
     *
     * @return array{options: string[], calculation: array<string, array<int, array{id:?int, lines: array<string, array{product_total:?float, shipment:?float, qty:?int}>}>>}
     */
    protected function serializePlanCatalog($order): array
    {
        $calc = $order->calculate ?? null;
        if (!is_array($calc) || $calc === []) {
            return ['options' => [], 'calculation' => []];
        }

        $options = array_values(array_map('strval', array_keys($calc)));
        $out = [];

        foreach ($calc as $planName => $tiers) {
            if (!is_array($tiers)) {
                continue;
            }
            $planKey = (string) $planName;
            $out[$planKey] = [];
            foreach ([1, 2, 3] as $tier) {
                $block = $tiers[$tier] ?? $tiers[(string) $tier] ?? null;
                if (!is_array($block)) {
                    continue;
                }
                $lines = [];
                $sources = [];
                if (isset($block['individual']) && is_array($block['individual'])) {
                    $sources[] = $block['individual'];
                }
                if (isset($block['all']['details']) && is_array($block['all']['details'])) {
                    $sources[] = $block['all']['details'];
                }
                foreach ($sources as $source) {
                    foreach ($source as $orderNo => $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $key = (string) $orderNo;
                        if (isset($lines[$key])) {
                            continue;
                        }
                        $lines[$key] = [
                            'product_total' => isset($row['total']) && is_numeric($row['total'])
                                ? round((float) $row['total'], 3)
                                : null,
                            'shipment' => isset($row['shipment']) && is_numeric($row['shipment'])
                                ? round((float) $row['shipment'], 3)
                                : null,
                            'qty' => isset($row['qty']) && is_numeric($row['qty'])
                                ? (int) $row['qty']
                                : null,
                        ];
                    }
                }
                $out[$planKey][$tier] = [
                    'id' => isset($block['id']) ? (int) $block['id'] : null,
                    'lines' => $lines,
                ];
            }
        }

        $machine29Methods = $this->machine29PlanMethods($order);
        if ($machine29Methods) {
            $options = array_values(array_filter($options, function ($name) use ($machine29Methods) {
                return empty($machine29Methods[$name]);
            }));
            foreach (array_keys($out) as $planKey) {
                if (!empty($machine29Methods[$planKey])) {
                    unset($out[$planKey]);
                }
            }
        }

        return ['options' => $options, 'calculation' => $out];
    }

    /**
     * Plan names that belong to machine 29, including the gang key with _individual removed.
     *
     * @return array<string, true>
     */
    protected function machine29PlanMethods($order): array
    {
        $methods = [];
        try {
            $order->loadMissing('plans');
        } catch (\Throwable $e) {
            return [];
        }
        foreach ($order->plans ?? [] as $plan) {
            if ((int) ($plan->machine_id ?? 0) !== 29) {
                continue;
            }
            $method = (string) $plan->plan_method;
            $methods[$method] = true;
            $methods[str_replace('_individual', '', $method)] = true;
        }

        return $methods;
    }

    /**
     * Same ColorWing Folding rows as the web price calculator. Admin only.
     *
     * @return array{label:string,product_cost:array,unit_cost:array,total_price:array,plan_id:array}|null
     */
    protected function colorwingFoldingForDetail($order, $detail): ?array
    {
        $calc = is_array($order->calculate ?? null) ? $order->calculate : null;
        if (!$calc) {
            return null;
        }
        $method = null;
        foreach (array_keys($this->machine29PlanMethods($order)) as $planMethod) {
            if (!empty($calc[$planMethod]) && strpos((string) $planMethod, '_individual') !== false) {
                $method = (string) $planMethod;
                break;
            }
        }
        if ($method === null) {
            foreach (array_keys($this->machine29PlanMethods($order)) as $planMethod) {
                if (!empty($calc[$planMethod])) {
                    $method = (string) $planMethod;
                    break;
                }
            }
        }
        if ($method === null) {
            return null;
        }

        $orderNo = $detail->order_no;
        $product = [null, null, null];
        $unit = [null, null, null];
        $total = [null, null, null];
        $planIds = [null, null, null];
        $any = false;
        foreach ([1, 2, 3] as $tier) {
            $block = $calc[$method][$tier] ?? $calc[$method][(string) $tier] ?? null;
            if (!is_array($block)) {
                continue;
            }
            $planIds[$tier - 1] = isset($block['id']) ? (int) $block['id'] : null;
            $individual = $block['individual'] ?? null;
            if (!is_array($individual)) {
                continue;
            }
            $line = $individual[$orderNo] ?? $individual[(string) $orderNo] ?? null;
            if (!is_array($line)) {
                continue;
            }
            $base = (float) ($line['main_total'] ?? 0);
            $qty = (float) ($line['qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $premium = $base + (($base / 100) * (float) getPercentageOfPrice($base, 0));
            $product[$tier - 1] = round($base / $qty, 3);
            $unit[$tier - 1] = round($premium / $qty, 3);
            $total[$tier - 1] = (int) round($premium, 0);
            $any = true;
        }
        if (!$any) {
            return null;
        }

        return [
            'label' => 'ColorWing Folding',
            'product_cost' => $product,
            'unit_cost' => $unit,
            'total_price' => $total,
            'plan_id' => $planIds,
        ];
    }

    /**
     * Fuzzy-match a machine block inside newdevelopment pricing_data.
     *
     * @param  array<string,mixed> $machines
     * @param  array<int,string> $aliases
     * @return array<string,mixed>|null
     */
    protected function findPricingMachineBlock(array $machines, array $aliases): ?array
    {
        foreach ($aliases as $alias) {
            if (isset($machines[$alias]) && is_array($machines[$alias])) {
                return $machines[$alias];
            }
        }
        $want = [];
        foreach ($aliases as $alias) {
            $want[] = strtoupper(preg_replace('/[\s\-_]+/', '', (string) $alias));
        }
        foreach ($machines as $name => $block) {
            if (!is_array($block)) {
                continue;
            }
            $norm = strtoupper(preg_replace('/[\s\-_]+/', '', (string) $name));
            if (in_array($norm, $want, true)) {
                return $block;
            }
        }
        return null;
    }

    /**
     * Build web-style unit rows from a machine pricing block (totals → /qty).
     *
     * @param  array<string,mixed> $block
     * @param  array<int,int> $qtys
     * @return array{
     *   running_meter: array<int, float|null>,
     *   product_cost: array<int, float|null>,
     *   shipment_cost: array<int, float|null>,
     *   unit_cost: array<int, float|null>,
     *   total_price: array<int, int|null>
     * }|null
     */
    protected function buildMylarCountryFlatFromBlock(array $block, array $qtys): ?array
    {
        $running = [null, null, null];
        $productUnit = [null, null, null];
        $shipUnit = [null, null, null];
        $unitCost = [null, null, null];
        $totalPrice = [null, null, null];
        $any = false;

        for ($i = 0; $i < 3; $i++) {
            $product = $block['product_cost'][$i] ?? $block['product_cost'][(string) $i] ?? null;
            $ship = $block['shipment_cost'][$i] ?? $block['shipment_cost'][(string) $i] ?? null;
            if (!is_numeric($product) && !is_numeric($ship)) {
                continue;
            }
            $product = is_numeric($product) ? (float) $product : 0.0;
            $ship = is_numeric($ship) ? (float) $ship : 0.0;
            $combined = $product + $ship;
            $qty = (int) ($qtys[$i] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $any = true;
            $rm = $block['running_meter'][$i] ?? $block['running_meter'][(string) $i] ?? null;
            $running[$i] = is_numeric($rm) ? round((float) $rm, 3) : null;
            // Web blade: Product Cost = price/qty (price already includes shipment)
            $productUnit[$i] = round($combined / $qty, 3);
            $shipUnit[$i] = round($ship / $qty, 3);
            $pct = function_exists('getPercentageOfPrice')
                ? (float) getPercentageOfPrice($combined, 0)
                : 0.0;
            $withPremium = $combined + (($combined / 100) * $pct);
            $unitCost[$i] = round($withPremium / $qty, 3);
            $totalPrice[$i] = (int) round($withPremium);
        }

        if (!$any) {
            return null;
        }

        return [
            'running_meter' => $running,
            'product_cost' => $productUnit,
            'shipment_cost' => $shipUnit,
            'unit_cost' => $unitCost,
            'total_price' => $totalPrice,
        ];
    }

    /**
     * Inject CN_MylorMachine / US_Cw - Digital into plan_calculation (web parity for type-2).
     * Also builds per-detail china_/usa_ flat fields for the app (when plan match fails).
     *
     * @param  mixed $order
     * @param  array{options: array<int,string>, calculation: array<string,mixed>} $planPayload
     * @return array{options: array<int,string>, calculation: array<string,mixed>, country_pricing?: array<int,array>}
     */
    protected function mergeMylarCountryPlansIntoCatalog($order, array $planPayload): array
    {
        $hasMylar = false;
        foreach ($order->order_Detail ?? [] as $detail) {
            if ((int) ($detail->type ?? 0) === 2) {
                $hasMylar = true;
                break;
            }
        }
        if (!$hasMylar) {
            return $planPayload;
        }

        try {
            $priced = $this->orderController()->newdevelopment((int) $order->id, 1);
        } catch (\Throwable $e) {
            return $planPayload;
        }

        if ($priced === 'ups issue' || !$priced || empty($priced->pricing_data) || !is_array($priced->pricing_data)) {
            return $planPayload;
        }

        $detailById = [];
        foreach ($priced->order_Detail ?? $order->order_Detail ?? [] as $detail) {
            $detailById[(int) $detail->id] = $detail;
        }

        // Web controller uses exact "MylorMachine" / "Cw - Digital"; also accept aliases.
        $machineToPlan = [
            'CN_MylorMachine' => [
                'aliases' => ['MylorMachine', 'MylarMachine', 'Mylor Machine', 'Mylar Machine'],
                'prefix' => 'china',
            ],
            'US_Cw - Digital' => [
                'aliases' => ['Cw - Digital', 'Cw Digital', 'CW-Digital', 'CW Digital'],
                'prefix' => 'usa',
            ],
        ];

        $options = $planPayload['options'] ?? [];
        $calculation = $planPayload['calculation'] ?? [];
        if (!is_array($options)) {
            $options = [];
        }
        if (!is_array($calculation)) {
            $calculation = [];
        }
        $countryPricing = [];
        // Web parity: track Cw - Digital tier mismatch so USA rows can be
        // withheld (and blockers surfaced) the same way as price_calulate_sku.
        $notmatchByDetail = [];
        $usaCompatibleByDetail = [];
        $usaHasPriceByDetail = [];

        foreach ($priced->pricing_data as $detailId => $machines) {
            if (!is_array($machines)) {
                continue;
            }
            $detail = $detailById[(int) $detailId] ?? null;
            $orderNo = $detail ? (string) ($detail->order_no ?? $detail->id) : (string) $detailId;
            $qtys = [0, 0, 0];
            if ($detail) {
                foreach ([1, 2, 3] as $ti) {
                    $col = 'sku_qty' . $ti;
                    $raw = $detail->{$col} ?? null;
                    $decoded = is_string($raw) ? (json_decode($raw, true) ?: []) : (is_array($raw) ? $raw : []);
                    $qtys[$ti - 1] = is_array($decoded) ? (int) array_sum($decoded) : (int) $decoded;
                }
            }

            $usaBlock = $this->findPricingMachineBlock($machines, $machineToPlan['US_Cw - Digital']['aliases']);
            // Web: detailNotmatch only when "Cw - Digital" machine key is absent.
            $usaNotmatch = !is_array($usaBlock);
            $usaCompatible = false;
            if (is_array($usaBlock)) {
                for ($i = 0; $i < 3; $i++) {
                    $pid = $usaBlock['plan_id'][$i] ?? $usaBlock['plan_id'][(string) $i] ?? null;
                    if (!is_numeric($pid)) {
                        continue;
                    }
                    try {
                        $mylorPlan = class_exists(\App\MylorPlan::class)
                            ? \App\MylorPlan::find((int) $pid)
                            : null;
                        if ($mylorPlan && (int) ($mylorPlan->compitable ?? 0) === 1) {
                            $usaCompatible = true;
                        }
                    } catch (\Throwable $e) {
                        // ignore plan lookup failures
                    }
                }
            }
            $notmatchByDetail[(int) $detailId] = $usaNotmatch;
            $usaHasPriceByDetail[(int) $detailId] = !$usaNotmatch;
            $usaCompatibleByDetail[(int) $detailId] = !$usaNotmatch && $usaCompatible;

            foreach ($machineToPlan as $planKey => $meta) {
                $block = $this->findPricingMachineBlock($machines, $meta['aliases']);
                if (!is_array($block)) {
                    continue;
                }
                // Web hides USA rows when plan missing or not compatible —
                // do not inject USA plan/flat numbers so the app cannot show them.
                if ($meta['prefix'] === 'usa' && ($usaNotmatch || !$usaCompatible)) {
                    continue;
                }
                if (!isset($calculation[$planKey]) || !is_array($calculation[$planKey])) {
                    $calculation[$planKey] = [];
                }
                if (!in_array($planKey, $options, true)) {
                    $options[] = $planKey;
                }

                for ($i = 0; $i < 3; $i++) {
                    $product = $block['product_cost'][$i] ?? $block['product_cost'][(string) $i] ?? null;
                    $ship = $block['shipment_cost'][$i] ?? $block['shipment_cost'][(string) $i] ?? null;
                    if (!is_numeric($product) && !is_numeric($ship)) {
                        continue;
                    }
                    $tier = $i + 1;
                    $rm = $block['running_meter'][$i] ?? $block['running_meter'][(string) $i] ?? null;
                    $planId = $block['plan_id'][$i] ?? $block['plan_id'][(string) $i] ?? null;
                    $qty = $qtys[$i] > 0 ? $qtys[$i] : null;

                    if (!isset($calculation[$planKey][$tier]) || !is_array($calculation[$planKey][$tier])) {
                        $calculation[$planKey][$tier] = [
                            'id' => is_numeric($planId) ? (int) $planId : null,
                            'lines' => [],
                        ];
                    }
                    $calculation[$planKey][$tier]['lines'][$orderNo] = [
                        'product_total' => is_numeric($product) ? round((float) $product, 3) : null,
                        'shipment' => is_numeric($ship) ? round((float) $ship, 3) : null,
                        'qty' => $qty,
                        'running_meter' => is_numeric($rm) ? round((float) $rm, 3) : null,
                    ];
                    if (is_numeric($planId)) {
                        $calculation[$planKey][$tier]['id'] = (int) $planId;
                    }
                    // Also key by detail id so app lineForDetail can match either
                    $calculation[$planKey][$tier]['lines'][(string) $detailId] = $calculation[$planKey][$tier]['lines'][$orderNo];
                }

                $flat = $this->buildMylarCountryFlatFromBlock($block, $qtys);
                if ($flat) {
                    $did = (int) $detailId;
                    if (!isset($countryPricing[$did])) {
                        $countryPricing[$did] = [];
                    }
                    $prefix = $meta['prefix'];
                    $countryPricing[$did][$prefix . '_running_meter'] = $flat['running_meter'];
                    $countryPricing[$did][$prefix . '_product_cost'] = $flat['product_cost'];
                    $countryPricing[$did][$prefix . '_shipment_cost'] = $flat['shipment_cost'];
                    $countryPricing[$did][$prefix . '_unit_cost'] = $flat['unit_cost'];
                    $countryPricing[$did][$prefix . '_total_price'] = $flat['total_price'];
                }
            }
        }

        // Attach USA eligibility + blocker reasons (Flat Bottom / zipper height / …)
        // so the app can hide USA prices and show the same yellow banner as web.
        $reasonsByDetail = [];
        if (function_exists('collectMylorBagUsaPricingBlockersByDetail')) {
            try {
                // Diagnostics need finishing + material on each detail (lazy-load ok,
                // but eager-load when available to avoid N+1).
                if (method_exists($priced, 'loadMissing')) {
                    $priced->loadMissing([
                        'order_Detail.all_finishing.finish_name',
                        'order_Detail.material',
                    ]);
                }
                $reasonsByDetail = collectMylorBagUsaPricingBlockersByDetail(
                    $priced,
                    $priced,
                    $notmatchByDetail
                );
            } catch (\Throwable $e) {
                $reasonsByDetail = [];
            }
        }

        foreach ($detailById as $did => $detail) {
            if ((int) ($detail->type ?? 0) !== 2) {
                continue;
            }
            $did = (int) $did;
            if (!isset($countryPricing[$did])) {
                $countryPricing[$did] = [];
            }
            $hasPrice = !empty($usaHasPriceByDetail[$did]);
            $compatible = !empty($usaCompatibleByDetail[$did]);
            $reasons = [];
            if (isset($reasonsByDetail[$did]) && is_array($reasonsByDetail[$did])) {
                $reasons = array_values(array_filter(array_map('strval', $reasonsByDetail[$did])));
            } elseif (isset($reasonsByDetail[(string) $did]) && is_array($reasonsByDetail[(string) $did])) {
                $reasons = array_values(array_filter(array_map('strval', $reasonsByDetail[(string) $did])));
            }
            // Only surface reasons when USA should be withheld (web banner rules).
            $eligible = $hasPrice && $compatible;
            if ($eligible) {
                $reasons = [];
            } elseif (empty($reasons)) {
                $reasons = ['USA price is not available.'];
            }
            $countryPricing[$did]['usa_has_price'] = $hasPrice;
            $countryPricing[$did]['usa_compatible'] = $compatible;
            $countryPricing[$did]['usa_eligible'] = $eligible;
            $countryPricing[$did]['usa_pricing_reasons'] = $reasons;
        }

        return [
            'options' => array_values($options),
            'calculation' => $calculation,
            'country_pricing' => $countryPricing,
        ];
    }

    /**
     * Web calculate-price intimations (helpers.php) as JSON chips for folding + mylar.
     * Same rules as showColorWingTag / payStatus / aluFoilAlert / alertCarrugated /
     * alert785mmJb / alertSpout + New Customer blinking alert.
     *
     * @return array<int, array{key:string,label:string,tone:string}>
     */
    protected function serializeIntimations($order): array
    {
        $tags = [];
        $customer = $order->customer ?? null;
        $detailIds = collect($order->order_Detail ?? [])->pluck('id')->filter()->map(static function ($id) {
            return (int) $id;
        })->values()->all();
        $boardIds = collect($order->order_Detail ?? [])->pluck('board_id')->filter()->map(static function ($id) {
            return (int) $id;
        })->unique()->values()->all();

        // showColorWingTag — company_id == 2 (same order as web blade)
        if ($customer && (int) ($customer->company_id ?? 0) === 2) {
            $tags[] = [
                'key' => 'colorwing',
                'label' => 'Colorwing',
                'tone' => 'colorwing',
            ];
        }

        // payStatus — Paid / Partially Paid when invoice has received payments
        try {
            $invoice = $order->activeInvoice
                ?? $order->activeInvoice()->with('customer_payment_status_detail')->first();
            if ($invoice) {
                $received = (float) collect($invoice->customer_payment_status_detail ?? [])->sum('amount');
                if ($received > 0) {
                    $total = (float) ($invoice->total ?? 0);
                    $remaining = $total - $received;
                    $tags[] = [
                        'key' => $remaining > 2 ? 'partially_paid' : 'paid',
                        'label' => $remaining > 2 ? 'Partially Paid' : 'Paid',
                        'tone' => $remaining > 2 ? 'partial' : 'paid',
                    ];
                }
            }
        } catch (\Throwable $e) {
            // ignore pay status failures
        }

        // aluFoilAlert / alertCarrugated — us_order_materials flags
        if (!empty($boardIds)) {
            try {
                if (DB::table('us_order_materials')->whereIn('id', $boardIds)->where('alufoil', 1)->exists()) {
                    $tags[] = [
                        'key' => 'alu_foil',
                        'label' => 'ALU FOIL',
                        'tone' => 'warning',
                    ];
                }
            } catch (\Throwable $e) {
                // ignore
            }
            try {
                if (DB::table('us_order_materials')->whereIn('id', $boardIds)->where('carrugated', 1)->exists()) {
                    $tags[] = [
                        'key' => 'carrugated',
                        'label' => 'Carrugated',
                        'tone' => 'carrugated',
                    ];
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        // alert785mmJb — USA mylar plan used 785mm web width
        try {
            $hasMylar = collect($order->order_Detail ?? [])->contains(static function ($d) {
                return (int) ($d->type ?? 0) === 2;
            });
            if ($hasMylar && class_exists(\App\MylorPlan::class)) {
                $has785 = \App\MylorPlan::query()
                    ->where('query_id', (int) $order->id)
                    ->where('size_used', 785)
                    ->exists();
                if ($has785) {
                    $tags[] = [
                        'key' => 'web_width_785',
                        'label' => 'Web Width 785mm Used',
                        'tone' => 'web785',
                    ];
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // Finishing-based — calculate-price blade only uses alertSpout
        // (query blade also has Embosoing/PMold; not on main calculate-price)
        if (!empty($detailIds) && class_exists(\App\QueryDetailFinishing::class)) {
            try {
                $spoutFound = \App\QueryDetailFinishing::query()
                    ->whereIn('query_detail_id', $detailIds)
                    ->whereIn('finishing_id', [16, 239, 295])
                    ->exists();
                if ($spoutFound) {
                    $tags[] = [
                        'key' => 'spout',
                        'label' => 'Spout',
                        'tone' => 'spout',
                    ];
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        // New Customer! — blinking alert near company (web parity)
        if ($customer) {
            try {
                $isNew = !$customer->payments()->exists();
            } catch (\Throwable $e) {
                $isNew = false;
            }
            if ($isNew) {
                $tags[] = [
                    'key' => 'new_customer',
                    'label' => 'New Customer!',
                    'tone' => 'new_customer',
                ];
            }
        }

        return $tags;
    }
}
