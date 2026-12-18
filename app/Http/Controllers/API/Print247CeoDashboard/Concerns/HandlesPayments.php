<?php

namespace App\Http\Controllers\API\Print247CeoDashboard\Concerns;

use App\InvoicePaymentHead;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait HandlesPayments
{
    public function payments(Request $request): JsonResponse
    {
        // Slim select + light eager loads only (no users/roles M2M on every row).
        $query = InvoicePaymentHead::query()
            ->select([
                'invoice_payment_heads.id',
                'invoice_payment_heads.customer_id',
                'invoice_payment_heads.sale_rep',
                'invoice_payment_heads.commision_month',
                'invoice_payment_heads.total_amount',
                'invoice_payment_heads.customer_payment_method_id',
                'invoice_payment_heads.date',
                'invoice_payment_heads.created_at',
                'invoice_payment_heads.updated_at',
                'invoice_payment_heads.deleted_at',
            ])
            ->with([
                'paymentDetails:id,payment_head_id,invoice_id,amount',
                'customerPaymentMethod:id,name',
            ]);

        if ($this->excludedCustomerIds()) {
            $query->where(function ($q) {
                $q->whereNull('invoice_payment_heads.customer_id')
                    ->orWhereNotIn('invoice_payment_heads.customer_id', $this->excludedCustomerIds());
            });
        }

        if ($this->excludedRepIds()) {
            $query->where(function ($q) {
                $q->whereNull('invoice_payment_heads.sale_rep')
                    ->orWhereNotIn('invoice_payment_heads.sale_rep', $this->excludedRepIds());
            });
        }

        // Main date = commision_month (MobileDashboardRepository::getSaleAnalysis)
        $filtered = $this->applyListFilters(
            $query,
            $request,
            'invoice_payment_heads.commision_month',
            false,
            'invoice_payment_heads.sale_rep',
            'invoice_payment_heads.updated_at',
            'invoice_payment_heads.deleted_at',
            '-commision_month',
            'commission_month'
        );

        if ($filtered instanceof JsonResponse) {
            return $filtered;
        }

        // Re-assert order on qualified column after filters
        $filtered->getQuery()->orders = null;
        $sort = (string) $request->input('sort', '-commision_month');
        $desc = strpos($sort, '-') === 0;
        $filtered->orderBy('invoice_payment_heads.commision_month', $desc ? 'desc' : 'asc')
            ->orderBy('invoice_payment_heads.id', 'desc');

        if ($request->filled('invoice_id')) {
            $invoiceId = (int) $request->input('invoice_id');
            $filtered->whereExists(function ($q) use ($invoiceId) {
                $q->select(DB::raw(1))
                    ->from('us_customer_account_payment_status_detail as d')
                    ->whereColumn('d.payment_head_id', 'invoice_payment_heads.id')
                    ->where('d.invoice_id', $invoiceId)
                    ->whereNull('d.deleted_at');
            });
        }

        if ($request->filled('method')) {
            $method = strtolower((string) $request->input('method'));
            $filtered->whereExists(function ($q) use ($method) {
                $q->select(DB::raw(1))
                    ->from('customer_payment_methods as m')
                    ->whereColumn('m.id', 'invoice_payment_heads.customer_payment_method_id');

                if ($method === 'card') {
                    $q->where(function ($w) {
                        $w->where('m.name', 'like', '%card%')
                            ->orWhere('m.name', 'like', '%stripe%')
                            ->orWhere('m.name', 'like', '%credit%');
                    });
                } elseif ($method === 'ach') {
                    $q->where(function ($w) {
                        $w->where('m.name', 'like', '%ach%')->orWhere('m.name', 'like', '%bank%');
                    });
                } elseif ($method === 'wire') {
                    $q->where(function ($w) {
                        $w->where('m.name', 'like', '%wire%')->orWhere('m.name', 'like', '%transfer%');
                    });
                } elseif ($method === 'check') {
                    $q->where(function ($w) {
                        $w->where('m.name', 'like', '%check%')->orWhere('m.name', 'like', '%cheque%');
                    });
                } elseif ($method === 'cash') {
                    $q->where('m.name', 'like', '%cash%');
                }
            });
        }

        if ($request->filled('status') && strtolower((string) $request->input('status')) === 'refunded') {
            $filtered->whereRaw('1 = 0');
        }

        $result = $this->paginateCollection($filtered, $request);

        $ecomRepIds = $this->ecommerceRepIdSet(
            $result['items']->pluck('sale_rep')->filter()->unique()->values()->all()
        );

        $data = $result['items']->map(function (InvoicePaymentHead $payment) use ($ecomRepIds) {
            // Avoid appends (total_payment_used / invoices_ids) which re-touch paymentDetails
            $payment->setAppends([]);

            return $this->transformPayment($payment, $ecomRepIds);
        })->values()->all();

        return $this->listResponse($data, $result['meta']);
    }

    /**
     * Batch-resolve which sale_rep ids are ecommerce (primary role or user_roles pivot).
     *
     * @param  array<int|string>  $repIds
     * @return array<int, true>  set keyed by rep id
     */
    protected function ecommerceRepIdSet(array $repIds): array
    {
        $repIds = array_values(array_unique(array_filter(array_map('intval', $repIds))));
        if ($repIds === []) {
            return [];
        }

        $fromPivot = DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->whereIn('ur.user_id', $repIds)
            ->where('r.name', 'e_com_user')
            ->pluck('ur.user_id')
            ->all();

        $fromPrimary = DB::table('users as u')
            ->join('roles as r', 'r.id', '=', 'u.role_id')
            ->whereIn('u.id', $repIds)
            ->where('r.name', 'e_com_user')
            ->pluck('u.id')
            ->all();

        $set = [];
        foreach (array_merge($fromPivot, $fromPrimary) as $id) {
            $set[(int) $id] = true;
        }

        return $set;
    }

    protected function transformPayment(InvoicePaymentHead $payment, array $ecomRepIds = []): array
    {
        $methodName = optional($payment->customerPaymentMethod)->name;
        $repId = $payment->sale_rep ? (int) $payment->sale_rep : null;
        $department = ($repId && isset($ecomRepIds[$repId])) ? 'ecommerce' : 'sales';

        $reference = 'PAY-' . $payment->id;
        if ($payment->date) {
            try {
                $reference = sprintf('%04d', $payment->id) . date('-Y-m', strtotime((string) $payment->date));
            } catch (\Exception $e) {
                // keep fallback
            }
        }

        return [
            'id' => (int) $payment->id,
            'reference' => $reference,
            'customer_id' => $payment->customer_id ? (int) $payment->customer_id : null,
            'rep_id' => $repId,
            'received_at' => $this->paymentReceivedAt($payment),
            'commission_month' => $payment->commision_month ? (string) $payment->commision_month : null,
            'amount' => $this->money($payment->total_amount),
            'currency' => $this->currency(),
            'method' => $this->mapPaymentMethod($methodName),
            'payment_method_name' => $methodName ? (string) $methodName : null,
            'status' => 'succeeded',
            'refunded_amount' => 0.00,
            'refunded_at' => null,
            'department' => $department,
            'allocations' => ($payment->paymentDetails ?? collect())->map(function ($d) {
                return [
                    'invoice_id' => (int) $d->invoice_id,
                    'amount' => $this->money($d->amount),
                ];
            })->values()->all(),
            'deleted_at' => $this->toUtcIso($payment->deleted_at ?? null),
        ];
    }

    /**
     * received_at from commission month (getSaleAnalysis), not payment head `date`.
     * Emits business-TZ first-of-month midnight as UTC.
     */
    protected function paymentReceivedAt(InvoicePaymentHead $payment): ?string
    {
        $month = $payment->commision_month ? trim((string) $payment->commision_month) : '';
        if ($month !== '') {
            try {
                if (preg_match('/^\d{4}-\d{2}$/', $month)) {
                    return Carbon::createFromFormat('Y-m-d', $month . '-01', $this->businessTz())
                        ->startOfDay()
                        ->utc()
                        ->format('Y-m-d\TH:i:s\Z');
                }
                if (preg_match('/^\d{4}-\d{2}-\d{2}/', $month)) {
                    return Carbon::createFromFormat(
                        'Y-m-d',
                        Carbon::parse($month)->toDateString(),
                        $this->businessTz()
                    )->startOfDay()->utc()->format('Y-m-d\TH:i:s\Z');
                }
            } catch (\Exception $e) {
                // fall through
            }
        }

        if ($payment->date) {
            try {
                return Carbon::createFromFormat(
                    'Y-m-d',
                    Carbon::parse($payment->date)->toDateString(),
                    $this->businessTz()
                )->startOfDay()->utc()->format('Y-m-d\TH:i:s\Z');
            } catch (\Exception $e) {
                return $this->toUtcIso($payment->created_at);
            }
        }

        return $this->toUtcIso($payment->created_at);
    }
}
