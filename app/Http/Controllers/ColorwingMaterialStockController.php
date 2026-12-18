<?php

namespace App\Http\Controllers;

use App\MylorPlan;
use App\Models\UsCustomerOrder;
use App\Services\OrderPlanPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class ColorwingMaterialStockController extends Controller
{
    /**
     * Whole page (and its ajax endpoints) is for admin and design-manager only.
     */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!checkUserRoles('admin', 'design-manager')) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['message' => 'You are not allowed to view this page.'], 403);
                }
                abort(403, 'You are not allowed to view this page.');
            }

            return $next($request);
        });
    }

    /**
     * Pick a Print247 order, then a ColorWing lamination and material,
     * and see what stock is left for that new order.
     */
    public function index(Request $request)
    {
        $primary = [];
        $secondary = [];
        $error = null;

        try {
            $response = Http::timeout(60)->get($this->portalApiUrl('erp-material-stock'), [
                'token' => (string) config('colorwing_order_price.token'),
            ]);

            if ($response->status() === 401) {
                $error = 'ColorWing API rejected the token.';
            } elseif (!$response->successful()) {
                $error = 'ColorWing API returned ' . $response->status() . '.';
            } else {
                $primary = $this->attachRollWidth($response->json('primary') ?: []);
                $secondary = $this->attachRollWidth($response->json('secondary') ?: []);
            }
        } catch (Throwable $e) {
            report($e);
            $error = config('app.debug')
                ? $e->getMessage()
                : 'ColorWing API could not be reached.';
        }

        return view('vendor.voyager.colorwing-material-stock.index', compact('primary', 'secondary', 'error'));
    }

    public function orders(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        // Only mylar bag orders (query detail type 2).
        $query = UsCustomerOrder::with('customer')
            ->whereHas('queryDetail', function ($detail) {
                $detail->where('type', 2);
            });

        if ($q === '') {
            // Nothing typed yet: list the latest orders so no typing is needed.
            $query->orderByDesc('id');
        } elseif (preg_match('/(\d{1,8})/', $q, $match)) {
            // Exact order number first, then orders that start with the typed digits.
            $digits = ltrim($match[1], '0');
            if ($digits === '') {
                return response()->json([]);
            }
            $query->where('ref_order_id', 'like', $digits . '%')
                ->orderByRaw('ref_order_id = ? desc', [(int) $digits])
                ->orderByDesc('id');
        } else {
            return response()->json([]);
        }

        $orders = $query->limit(15)->get();

        $rows = [];
        foreach ($orders as $order) {
            $rows[] = [
                'id' => (int) $order->id,
                'order_no' => $order->job_date
                    ? sprintf('%04d', $order->ref_order_id) . date('-Y-m', strtotime($order->job_date))
                    : (string) $order->ref_order_id,
                'customer' => (string) optional($order->customer)->company_name,
            ];
        }

        return response()->json($rows);
    }

    public function orderUse(Request $request)
    {
        $erpOrderId = (int) $request->query('order_id');
        $rollWidth = (int) $request->query('width');
        $order = UsCustomerOrder::find($erpOrderId);

        $portal = ['meters' => 0, 'already_counted' => false, 'plan_ref' => null];
        try {
            $response = Http::timeout(30)->get($this->portalApiUrl('erp-material-stock'), [
                'token' => (string) config('colorwing_order_price.token'),
                'erp_order_id' => $erpOrderId,
            ]);
            if ($response->successful() && is_array($response->json('order_use'))) {
                $portal = $response->json('order_use');
            }
        } catch (Throwable $e) {
            report($e);
        }

        $plan = null;
        if ($order) {
            try {
                $plan = app(OrderPlanPdf::class)->cwDigitalPlan($order);
            } catch (Throwable $e) {
                report($e);
            }
        }

        $planMeters = 0.0;
        $planWidth = null;
        if ($plan) {
            $plan->loadMissing('layouts');
            $planMeters = (float) $plan->layouts->sum('total_running_meter');
            if ($planMeters <= 0) {
                $planMeters = (float) $plan->layouts->sum('running_meter');
            }
            $planWidth = (int) $plan->size_used ?: null;
        }

        // The Cw - Digital plan (same one shown on the page) wins; the portal figure is the fallback.
        $portalMeters = (float) ($portal['meters'] ?? 0);
        $baseMeters = $planMeters > 0 ? $planMeters : $portalMeters;
        $basis = 'plan';
        $meters = $baseMeters;
        $usedWidth = $planWidth;
        if ($rollWidth > 0 && $plan && $rollWidth !== (int) $planWidth) {
            $dynamic = $this->metersForRollWidth($plan, $rollWidth);
            $usedWidth = $rollWidth;
            if ($dynamic === null) {
                $basis = 'too_narrow';
                $meters = 0;
            } else {
                $basis = 'roll';
                $meters = $dynamic;
            }
        }

        $cwPlan = null;
        if ($plan) {
            $cwPlan = [
                'ref' => (string) $plan->plan_ref,
                'url' => route('admin.colorwing-material-stock.order-plan', ['order_id' => $order->id]),
            ];
        }

        return response()->json([
            'meters' => round((float) $meters, 2),
            'plan_meters' => round($baseMeters, 2),
            'plan_width' => $planWidth,
            'roll_width' => $usedWidth,
            'meter_basis' => $basis,
            'already_counted' => (bool) ($portal['already_counted'] ?? false),
            'plan_ref' => $portal['plan_ref'] ?? null,
            'cw_digital_plan' => $cwPlan,
            'whatsapp' => ($order && $rollWidth <= 0) ? $this->whatsappFields($order) : null,
        ]);
    }

    /**
     * Running meters if this order is printed on a roll of $width mm
     * instead of the width saved on the Cw - Digital plan.
     */
    private function metersForRollWidth(MylorPlan $plan, int $width): ?float
    {
        $detail = $plan->details;
        if (!$detail) {
            return null;
        }
        $detail->loadMissing(['sku_all', 'all_finishing.finish_name', 'usOrderdelImg']);
        $machine = $plan->machine_name ?: \App\XmlMachine::find($plan->machine);
        $tier = (int) $plan->tier;
        $skus = $detail->sku_all->sortBy('tier' . $tier)->values()->toArray();
        $computed = mylor_plan_compute_for_detail($detail, $tier, $skus, $machine, $width);
        if (!is_array($computed)) {
            return null;
        }

        $sum = 0.0;
        foreach ($computed['jobs'] as $job) {
            if (is_array($job)) {
                $sum += (float) ($job['total_running_meter'] ?? 0);
            }
        }

        return round($sum, 2);
    }

    /**
     * The order's Cw - Digital plan as a PDF (opened inside the page).
     */
    public function orderPlan(Request $request)
    {
        $order = UsCustomerOrder::find((int) $request->query('order_id'));
        abort_if(!$order, 404);

        try {
            $plan = app(OrderPlanPdf::class)->make($order, true); // no pricing on this page
        } catch (Throwable $e) {
            report($e);
            abort(404, 'Cw - Digital plan could not be prepared.');
        }
        abort_if(!is_array($plan) || empty($plan['binary']), 404, 'No Cw - Digital plan for this order.');

        return response($plan['binary'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . ($plan['filename'] ?? 'cw-digital-plan.pdf') . '"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Same fields as the Create Work Order WhatsApp text.
     * Material is filled on the page from the primary and secondary selects.
     */
    private function whatsappFields(UsCustomerOrder $order): array
    {
        $blank = [
            'order_no' => $order->job_date
                ? sprintf('%04d', $order->ref_order_id) . date('-Y-m', strtotime($order->job_date))
                : (string) $order->ref_order_id,
            'company' => (string) optional($order->customer)->company_name,
            'product' => '',
            'dimensions' => '',
            'sku' => '',
            'material' => '',
            'finishings' => '',
            'thickness' => '',
            'qty' => '',
            'qr_serial' => '',
        ];

        try {
            $estimate = $order->inv_detail;
            $detail = $estimate ? $estimate->MainRfqQueryDetail : null;
            if (!$detail) {
                return $blank;
            }

            $productImg = $detail->us_orderdel_img ?? null;
            if (!$productImg && method_exists($detail, 'usOrderdelImg')) {
                $productImg = $detail->usOrderdelImg;
            }

            $dimValues = $detail->dimension ?? null;
            if (is_string($dimValues)) {
                $decoded = json_decode($dimValues, true);
                $dimValues = is_array($decoded) ? $decoded : [];
            } elseif (is_object($dimValues)) {
                $dimValues = (array) $dimValues;
            }
            $dimensionParts = [];
            foreach ((array) $dimValues as $dimValue) {
                if (!is_scalar($dimValue) || $dimValue === '' || $dimValue === null) {
                    continue;
                }
                $dimensionParts[] = $dimValue;
            }

            $finishingText = trim(foldingCartonFinishingLine($detail));
            if ($finishingText === '') {
                $finishNames = [];
                $finishRows = $detail->all_finishing ?? [];
                if (!is_array($finishRows) && !($finishRows instanceof \Traversable)) {
                    $finishRows = [];
                }
                foreach ($finishRows as $finishRow) {
                    if (is_array($finishRow)) {
                        $finishRow = (object) $finishRow;
                    }
                    if (!is_object($finishRow)) {
                        continue;
                    }
                    $option = $finishRow->finish_name ?? null;
                    if (is_array($option)) {
                        $option = (object) $option;
                    }
                    $label = '';
                    if (is_object($option) && !empty($option->name)) {
                        $label = trim((string) $option->name);
                    }
                    $extra = trim((string) ($finishRow->value ?? ''));
                    if ($extra !== '' && strtolower($extra) !== 'null') {
                        $label = $label !== '' ? $label . ' ' . $extra : $extra;
                    }
                    if ($label === '' || stripos($label, 'tear notch') !== false || stripos($label, 'hang hole') !== false) {
                        continue;
                    }
                    $finishNames[] = $label;
                }
                $color = trim((string) ($detail->color ?? ''));
                if ($color !== '' && strtolower($color) !== 'null') {
                    $hasColor = false;
                    foreach ($finishNames as $finishName) {
                        if (stripos($finishName, $color) !== false) {
                            $hasColor = true;
                            break;
                        }
                    }
                    if (!$hasColor) {
                        array_splice($finishNames, min(1, count($finishNames)), 0, [$color]);
                    }
                }
                $finishingText = implode(', ', $finishNames);
            }

            $thicknessText = '';
            if (!empty($detail->thickness_micro)) {
                $thicknessText = $detail->thickness_micro . ' Micron';
            }
            if (!empty($detail->thickness_mil)) {
                $thicknessText .= ($thicknessText !== '' ? ' / ' : '') . $detail->thickness_mil . ' Mil';
            }

            $unitQty = $estimate->unit_quantity ?? null;
            $orderPrice = $estimate->line_total ?? null;
            if (($orderPrice === null || $orderPrice === '') && $unitQty !== null && $unitQty !== '' && isset($estimate->unit_price) && $estimate->unit_price !== '') {
                $orderPrice = (float) $estimate->unit_price * (float) $unitQty;
            }
            $orderPrice = (float) str_replace([',', '$', ' '], '', (string) $orderPrice);
            $qrSerial = orderPriceQrSerial($orderPrice);

            $qtyText = ($unitQty !== null && $unitQty !== '') ? (string) $unitQty : '';
            if (is_numeric($qtyText)) {
                $qtyText = (string) (int) round((float) $qtyText);
            }

            $materialName = $this->orderMaterialName($order, $detail);

            return [
                'order_no' => $blank['order_no'],
                'company' => $blank['company'],
                'product' => (string) ($productImg->img_name ?? ''),
                'dimensions' => $dimensionParts ? implode(' x ', $dimensionParts) : '',
                'sku' => (string) ($detail->no_of_qty ?? ''),
                'material' => $materialName,
                'finishings' => $finishingText,
                'thickness' => $thicknessText,
                'qty' => $qtyText,
                'qr_serial' => $qrSerial,
            ];
        } catch (Throwable $e) {
            report($e);

            return $blank;
        }
    }

    /**
     * The order's own material name. Older invoices keep the detail as plain JSON (no
     * `material` relation), so fall back to looking the material up by board id.
     */
    private function orderMaterialName(UsCustomerOrder $order, $detail): string
    {
        if ($detail instanceof \Illuminate\Database\Eloquent\Model) {
            $name = trim((string) (optional($detail->material)->product_name ?? ''));
            if ($name !== '') {
                return $name;
            }
        }

        $boardIds = [];
        if (is_object($detail) && !empty($detail->board_id)) {
            $boardIds[] = (int) $detail->board_id;
        }
        $json = optional($order->inv_detail)->json;
        if (!empty($json)) {
            $decoded = is_string($json) ? json_decode($json) : $json;
            if (is_object($decoded) && !empty($decoded->board_id)) {
                $boardIds[] = (int) $decoded->board_id;
            }
        }
        if ($order->queryDetail && !empty($order->queryDetail->board_id)) {
            $boardIds[] = (int) $order->queryDetail->board_id;
        }

        foreach (array_unique($boardIds) as $boardId) {
            $name = trim((string) DB::table('us_order_materials')->where('id', $boardId)->value('product_name'));
            if ($name !== '') {
                return $name;
            }
        }

        return '';
    }

    /**
     * Keep the roll width stored on the ColorWing product.
     * Older API responses omit it, so a name such as "Gloss 500 (25 Micron)" still yields 500.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, array>
     */
    private function attachRollWidth(array $items): array
    {
        $rows = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $width = (int) ($item['width'] ?? 0);
            if ($width <= 0) {
                $width = $this->widthFromMaterialName((string) ($item['name'] ?? ''));
            }
            $item['width'] = $width > 0 ? $width : null;
            $rows[] = $item;
        }

        return $rows;
    }

    private function widthFromMaterialName(string $name): int
    {
        if (preg_match('/(\d{3,4})\s*mm/i', $name, $match)) {
            return (int) $match[1];
        }

        $rolls = [500, 510, 600, 620, 630, 640, 707, 745, 760, 770, 785, 800, 820, 830, 850];
        if (preg_match_all('/\d{3,4}/', $name, $nums)) {
            foreach ($nums[0] as $num) {
                $n = (int) $num;
                if (in_array($n, $rolls, true)) {
                    return $n;
                }
            }
        }

        return 0;
    }

    private function portalApiUrl(string $path): string
    {
        $base = rtrim((string) config('colorwing_order_price.portal_api', 'https://portal.colorwing.com/api'), '/');

        return $base . '/' . ltrim($path, '/');
    }
}
