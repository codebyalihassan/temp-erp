<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use Illuminate\Http\Request;

class ColorWingOrderPriceController extends Controller
{
    public function show(Request $request)
    {
        $orderRef = trim((string) $request->input('order_ref', ''));
        $parsed = $this->parseOrderRef($orderRef);
        if (!$parsed) {
            return response()->json([
                'success' => false,
                'message' => 'Send order_ref like 21726-2026-11.',
            ], 422);
        }

        $orders = UsCustomerOrder::query()
            ->select('id', 'ref_order_id', 'job_date', 'invoice_detail_id')
            ->where('ref_order_id', $parsed['ref_id'])
            ->whereRaw("DATE_FORMAT(job_date, '%Y-%m') = ?", [$parsed['year_month']])
            ->with(['inv_detail:id,invoice_id,heading,unit_quantity,unit_price,line_total,shipping'])
            ->get();

        if ($orders->isNotEmpty()) {
            return response()->json([
                'success' => true,
                'source' => 'order',
                'order_ref' => $parsed['order_ref'],
                'orders' => $orders->map(function (UsCustomerOrder $order) use ($parsed) {
                    return $this->orderPriceRow($order, $parsed['order_ref']);
                })->values(),
            ]);
        }

        $quote = UsCustomerOrderLastest::query()
            ->select('id', 'ref_order_id', 'job_date')
            ->where('ref_order_id', $parsed['ref_id'])
            ->whereRaw("DATE_FORMAT(job_date, '%Y-%m') = ?", [$parsed['year_month']])
            ->first();

        if (!$quote) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found for this order ref.',
            ], 404);
        }

        $projects = UsCustomerOrderLatestDetails::query()
            ->select('id', 'us_customer_order_id', 'job_name', 'unit_price', 'sku_qty1', 'sku_qty2', 'sku_qty3')
            ->where('us_customer_order_id', $quote->id)
            ->get()
            ->map(function ($detail) {
                return $this->quoteProjectRow($detail);
            })
            ->values();

        return response()->json([
            'success' => true,
            'source' => 'quote',
            'order_ref' => $parsed['order_ref'],
            'query_id' => $quote->id,
            'projects' => $projects,
        ]);
    }

    private function parseOrderRef(string $orderRef): ?array
    {
        if (!preg_match('/^0*(\d+)-(\d{4})-(\d{1,2})$/', $orderRef, $match)) {
            return null;
        }

        $month = str_pad($match[3], 2, '0', STR_PAD_LEFT);
        if ((int) $month < 1 || (int) $month > 12) {
            return null;
        }

        $refId = (int) $match[1];

        return [
            'ref_id' => $refId,
            'year_month' => $match[2] . '-' . $month,
            'order_ref' => sprintf('%04d', $refId) . '-' . $match[2] . '-' . $month,
        ];
    }

    private function orderPriceRow(UsCustomerOrder $order, string $orderRef): array
    {
        $detail = $order->inv_detail;
        $qty = $detail ? $this->number($detail->unit_quantity) : null;
        $unitPrice = $detail ? $this->number($detail->unit_price) : null;
        $lineTotal = $detail ? $this->number($detail->line_total) : null;
        $shipping = $detail ? $this->number($detail->shipping) : null;

        if ($lineTotal === null && $unitPrice !== null && $qty !== null) {
            $lineTotal = round($unitPrice * $qty, 4);
        }

        $price = null;
        if ($lineTotal !== null) {
            $price = round($lineTotal + (float) ($shipping ?? 0), 4);
        }

        return [
            'order_id' => $order->id,
            'order_ref' => $orderRef,
            'invoice_id' => $detail->invoice_id ?? null,
            'heading' => $detail->heading ?? null,
            'qty' => $qty,
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal,
            'shipping' => $shipping,
            'price' => $price,
        ];
    }

    private function quoteProjectRow($detail): array
    {
        $unitPrices = $this->decodeList($detail->unit_price);
        $tiers = [];
        for ($tier = 1; $tier <= 3; $tier++) {
            $unitPrice = isset($unitPrices[$tier - 1]) ? $this->number($unitPrices[$tier - 1]) : null;
            $qty = array_sum($this->decodeList($detail->{'sku_qty' . $tier}));
            $tiers[] = [
                'tier' => $tier,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'total' => ($unitPrice !== null) ? round($unitPrice * $qty, 4) : null,
            ];
        }

        return [
            'detail_id' => $detail->id,
            'job_name' => $detail->job_name,
            'tiers' => $tiers,
        ];
    }

    private function decodeList($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    private function number($value): ?float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }
}
