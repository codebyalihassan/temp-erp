<?php

namespace App\Http\Controllers\API\Print247CeoDashboard\Concerns;

use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait HandlesOrders
{
    /**
     * Accepted commercial jobs. In this ERP: active invoice (+ production).
     * Order.id === Invoice.id (fulfillment view).
     */
    public function orders(Request $request): JsonResponse
    {
        $query = Invoice::query()
            ->with([
                'orders:id,inv_no,new_status,ship_status,is_delivered,delivery_date,created_at,updated_at,job_date',
                'children:id,p_id',
                'rfq:id,sale_representative_id',
            ])
            ->whereNull('delete_status')
            ->where(function ($q) {
                $q->where('status', 2)
                    ->orWhere('po_num', 'manual')
                    ->orWhereHas('approvedOrders');
            });

        if ($this->excludedCustomerIds()) {
            $query->whereNotIn('customer_id', $this->excludedCustomerIds());
        }

        $filtered = $this->applyListFilters(
            $query,
            $request,
            'created_at',
            false,
            'sale_rep',
            'updated_at',
            'deleted_at',
            '-created_at'
        );

        if ($filtered instanceof JsonResponse) {
            return $filtered;
        }

        if ($request->filled('customer_id')) {
            $filtered->where('customer_id', (int) $request->input('customer_id'));
        }

        if ($request->filled('stage')) {
            $stage = strtolower((string) $request->input('stage'));
            if ($stage === 'cancelled') {
                $filtered->where(function ($q) {
                    $q->where('status', 1)->orWhereNotNull('delete_status');
                });
            } elseif ($stage === 'production') {
                $filtered->whereHas('approvedOrders');
            } elseif ($stage === 'shipped') {
                $filtered->whereHas('orders', function ($q) {
                    $q->where('ship_status', '>=', 1);
                });
            } elseif ($stage === 'delivered') {
                $filtered->whereHas('orders', function ($q) {
                    $q->where(function ($w) {
                        $w->where('is_delivered', 1)->orWhereNotNull('delivery_date');
                    });
                });
            } elseif ($stage === 'artwork') {
                $filtered->whereDoesntHave('approvedOrders');
            }
        }

        $result = $this->paginateCollection($filtered, $request);

        $data = $result['items']->map(function (Invoice $invoice) {
            $workOrders = $invoice->orders ?? collect();
            $primary = $workOrders->sortByDesc('updated_at')->first();
            $stage = $primary ? $this->mapOrderStage($primary) : 'artwork';

            $productionStarted = $workOrders->first(function ($o) {
                return (int) $o->new_status === 3;
            });
            $shipped = $workOrders->first(function ($o) {
                return (int) ($o->ship_status ?? 0) >= 1;
            });
            $delivered = $workOrders->first(function ($o) {
                return !empty($o->is_delivered) || !empty($o->delivery_date);
            });

            $quoteId = is_numeric($invoice->po_num) ? (int) $invoice->po_num : null;
            $invoiceIds = collect([(int) $invoice->id])
                ->merge(($invoice->children ?? collect())->pluck('id')->map(function ($id) {
                    return (int) $id;
                }))
                ->unique()
                ->values()
                ->all();

            return [
                'id' => (int) $invoice->id,
                'zoho_deal_id' => null,
                'quote_id' => $quoteId,
                'customer_id' => $invoice->customer_id ? (int) $invoice->customer_id : null,
                'rep_id' => $invoice->sale_rep ? (int) $invoice->sale_rep : null,
                'accepted_at' => $this->toUtcIso($invoice->created_at),
                'stage' => $stage,
                'stage_changed_at' => $this->toUtcIso($primary->updated_at ?? $invoice->updated_at),
                'production_started_at' => $productionStarted ? $this->toUtcIso($productionStarted->updated_at ?? $productionStarted->created_at) : null,
                'shipped_at' => $shipped ? $this->toUtcIso($shipped->updated_at) : null,
                'delivered_at' => $delivered ? $this->toUtcIso($delivered->delivery_date ?? $delivered->updated_at) : null,
                'total' => $this->money($invoice->total),
                'currency' => $this->currency(),
                'invoice_ids' => $invoiceIds,
                'deleted_at' => $this->toUtcIso($invoice->deleted_at ?? null),
            ];
        })->values()->all();

        return $this->listResponse($data, $result['meta']);
    }
}
