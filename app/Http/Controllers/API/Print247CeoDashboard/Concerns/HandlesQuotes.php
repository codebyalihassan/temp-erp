<?php

namespace App\Http\Controllers\API\Print247CeoDashboard\Concerns;

use App\Audit;
use App\Models\UsCustomerOrderLastest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

trait HandlesQuotes
{
    public function quotes(Request $request): JsonResponse
    {
        $query = UsCustomerOrderLastest::query()
            ->with(['order_Detail']);

        if ($this->excludedCustomerIds()) {
            $query->where(function ($q) {
                $q->whereNull('customer_id')
                    ->orWhereNotIn('customer_id', $this->excludedCustomerIds());
            });
        }

        $filtered = $this->applyListFilters(
            $query,
            $request,
            'created_at',
            false,
            'sale_representative_id',
            'updated_at',
            null,
            '-created_at'
        );

        if ($filtered instanceof JsonResponse) {
            return $filtered;
        }

        if ($request->filled('customer_id')) {
            $filtered->where('customer_id', (int) $request->input('customer_id'));
        }

        if ($request->filled('lead_id') && Schema::hasColumn('us_customer_order_latests', 'lead_id')) {
            $filtered->where('lead_id', (int) $request->input('lead_id'));
        }

        // Raw DB column: us_customer_order_latests.status_order (exposed as order_status).
        if ($request->filled('order_status') || $request->filled('status_order')) {
            $orderStatus = $request->input('order_status', $request->input('status_order'));
            $filtered->where('status_order', (int) $orderStatus);
        } elseif ($request->filled('status')) {
            $status = strtolower((string) $request->input('status'));
            $map = [
                'created' => [0, 1],
                'pricing' => [2, 3],
                'sent' => [4],
                'accepted' => [5],
                'cancel' => [6],
                'cancelled' => [6],
            ];
            if (isset($map[$status])) {
                $filtered->whereIn('status_order', $map[$status]);
            }
        }

        $result = $this->paginateCollection($filtered, $request);

        $data = $result['items']->map(function (UsCustomerOrderLastest $q) {
            return $this->transformQuote($q);
        })->values()->all();

        return $this->listResponse($data, $result['meta']);
    }

    public function quoteEvents(Request $request, $id): JsonResponse
    {
        $id = (int) $id;
        $quote = UsCustomerOrderLastest::find($id);
        if (!$quote) {
            return $this->error('not_found', 'Quote not found', 404);
        }

        $audits = Audit::where('auditable_type', UsCustomerOrderLastest::class)
            ->where('auditable_id', $id)
            ->orderBy('id')
            ->get();

        $events = [];
        $events[] = [
            'at' => $this->toUtcIso($quote->created_at),
            'type' => 'created',
            'rep_id' => $quote->sale_representative_id ? (int) $quote->sale_representative_id : null,
            'detail' => null,
        ];

        foreach ($audits as $audit) {
            $old = json_decode($audit->old_values, true) ?: [];
            $new = json_decode($audit->new_values, true) ?: [];

            if (array_key_exists('status_order', $new)) {
                $newStatus = (int) $new['status_order'];
                if (in_array($newStatus, [2, 3], true)) {
                    $type = 'pricing';
                } elseif ($newStatus === 4) {
                    $type = 'sent';
                } elseif ($newStatus === 5) {
                    $type = 'accepted';
                } elseif ($newStatus === 6) {
                    $type = 'cancel';
                } elseif (in_array($newStatus, [0, 1], true)) {
                    $type = 'created';
                } else {
                    $type = 'status_changed';
                }
                $events[] = [
                    'at' => $this->toUtcIso($audit->created_at),
                    'type' => $type,
                    'rep_id' => $audit->user_id ? (int) $audit->user_id : null,
                    'detail' => [
                        'from_status_order' => $old['status_order'] ?? null,
                        'to_status_order' => $newStatus,
                    ],
                ];
            }

            if (array_key_exists('sale_representative_id', $new)
                && ($old['sale_representative_id'] ?? null) != ($new['sale_representative_id'] ?? null)) {
                $events[] = [
                    'at' => $this->toUtcIso($audit->created_at),
                    'type' => 'reassigned',
                    'rep_id' => isset($new['sale_representative_id']) ? (int) $new['sale_representative_id'] : null,
                    'detail' => [
                        'from_rep_id' => isset($old['sale_representative_id']) ? (int) $old['sale_representative_id'] : null,
                        'to_rep_id' => isset($new['sale_representative_id']) ? (int) $new['sale_representative_id'] : null,
                    ],
                ];
            }
        }

        usort($events, function ($a, $b) {
            return strcmp($a['at'] ?? '', $b['at'] ?? '');
        });

        return $this->itemResponse($events);
    }

    protected function transformQuote(UsCustomerOrderLastest $quote): array
    {
        $statusOrder = (int) ($quote->status_order ?? 0);
        $status = $this->mapQuoteStatus($statusOrder, false);

        $details = $quote->order_Detail ?? collect();

        $subtotal = $this->money($details->sum(function ($d) {
            $tier = $this->quoteDetailTier($d);
            $field = 'final_price' . $tier;

            return (float) ($d->{$field} ?? $d->final_price1 ?? 0);
        }));

        $products = $details->map(function ($d) {
            $name = $d->job_name ?? $d->product_name ?? $d->name ?? 'Product';
            $tier = $this->quoteDetailTier($d);

            $qty = 0;
            if (method_exists($d, 'kitTierQty')) {
                $qty = (int) $d->kitTierQty($tier);
            }
            if ($qty <= 0) {
                $qtyKey = 'sku_qty' . $tier;
                $decoded = json_decode($d->{$qtyKey} ?? '[]', true);
                if (is_array($decoded)) {
                    $qty = (int) array_sum($decoded);
                }
            }
            if ($qty <= 0 && isset($d->no_of_qty)) {
                $qty = (int) $d->no_of_qty;
            }

            $productId = null;
            if (!empty($d->board_id)) {
                $productId = (int) $d->board_id;
            } elseif (!empty($d->product_id)) {
                $productId = (int) $d->product_id;
            }

            return [
                'product_id' => $productId,
                'name' => (string) $name,
                'quantity' => $qty,
            ];
        })->values()->all();

        $jobNumber = $quote->ref_order_id ? (string) $quote->ref_order_id : null;

        return [
            'id' => (int) $quote->id,
            'zoho_id' => null,
            'job_number' => $jobNumber,
            'lead_id' => isset($quote->lead_id) && $quote->lead_id ? (int) $quote->lead_id : null,
            'customer_id' => $quote->customer_id ? (int) $quote->customer_id : null,
            'order_id' => null,
            'raised_by_rep_id' => $quote->quote_by ? (int) $quote->quote_by : ($quote->sale_representative_id ? (int) $quote->sale_representative_id : null),
            'owner_rep_id' => $quote->sale_representative_id ? (int) $quote->sale_representative_id : null,
            'rfq_received_at' => $this->toUtcIso($quote->created_at),
            'assigned_at' => $this->toUtcIso($quote->created_at),
            'priced_at' => in_array($statusOrder, [2, 3, 4, 5], true) ? $this->toUtcIso($quote->updated_at) : null,
            'sent_at' => in_array($statusOrder, [4, 5], true) ? $this->toUtcIso($quote->updated_at) : null,
            'accepted_at' => $statusOrder === 5 ? $this->toUtcIso($quote->updated_at) : null,
            'rejected_at' => null,
            'expired_at' => null,
            'order_status' => $statusOrder,
            'status' => $status,
            'version_count' => max(1, (int) ($quote->version ?? 1)),
            'subtotal' => $subtotal,
            'tax' => 0.00,
            'total' => $subtotal,
            'currency' => $this->currency(),
            'follow_up_count' => 0,
            'last_follow_up_at' => null,
            'lost_reason' => null,
            'products' => $products,
            'deleted_at' => null,
        ];
    }

    /** Selected pricing tier (1–3) from quote detail. */
    protected function quoteDetailTier($detail): int
    {
        $tier = 1;
        if (!empty($detail->selected_tier)) {
            $selected = is_array($detail->selected_tier)
                ? $detail->selected_tier
                : (json_decode($detail->selected_tier, true) ?: []);
            if (!empty($selected[0])) {
                $tier = (int) $selected[0];
            }
        }

        return max(1, min(3, $tier));
    }
}
