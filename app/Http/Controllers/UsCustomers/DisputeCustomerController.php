<?php

namespace App\Http\Controllers\UsCustomers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\UsCustomerOrderLastest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DisputeCustomerController extends Controller
{
    public function index()
    {
        if (!checkUserRoles('admin', 'developer')) {
            return redirect()->back()->with([
                'message' => 'Access Denied',
                'alert-type' => 'error',
            ]);
        }

        $customers = collect();
        if (Schema::hasColumn('customers', 'is_dispute')) {
            $customers = Customer::query()
                ->onlyDisputed()
                ->where('status_active', 1)
                ->with(['representative_name:id,name'])
                ->orderByDesc('id')
                ->get();
        }

        $matchedIdSet = [];
        foreach ($customers as $customer) {
            foreach ($this->decodeIds($customer->matched_ids) as $id) {
                $matchedIdSet[$id] = true;
            }
            foreach ($this->decodeReasons($customer->matched_reasons) as $reason) {
                $id = $this->reasonCustomerId($reason);
                if ($id > 0) {
                    $matchedIdSet[$id] = true;
                }
            }
        }

        $matchedIdsList = array_keys($matchedIdSet);

        $matchedMap = empty($matchedIdsList)
            ? collect()
            : Customer::query()
                ->withDisputed()
                ->withTrashed()
                ->with(['representative_name:id,name'])
                ->whereIn('id', $matchedIdsList)
                ->get(['id', 'company_name', 'name', 'last_name', 'email', 'phone_no', 'mobile', 'whatsapp', 'sale_representative'])
                ->keyBy('id');

        $activeInvoiceCounts = empty($matchedIdsList)
            ? collect()
            : Invoice::query()
                ->whereIn('customer_id', $matchedIdsList)
                ->where('status', 2)
                ->whereNotIn('po_num', ['manual', 'merge'])
                ->selectRaw('customer_id, COUNT(*) as aggregate')
                ->groupBy('customer_id')
                ->pluck('aggregate', 'customer_id');

        $activeQuotesByCustomer = empty($matchedIdsList)
            ? collect()
            : UsCustomerOrderLastest::query()
                ->whereIn('customer_id', $matchedIdsList)
                ->whereIn('status_order', [4, 5])
                ->select('id', 'ref_order_id', 'job_date', 'customer_id', 'created_at', 'status_order', 'quote_date')
                ->orderByDesc('id')
                ->get()
                ->groupBy('customer_id');

        $rows = $customers->map(function (Customer $customer) use ($matchedMap, $activeInvoiceCounts, $activeQuotesByCustomer) {
            $reasons = $this->decodeReasons($customer->matched_reasons);
            $matchedIds = $this->decodeIds($customer->matched_ids);

            $matchedCustomers = collect($matchedIds)
                ->merge(collect($reasons)->map(fn ($r) => $this->reasonCustomerId($r)))
                ->filter()
                ->unique()
                ->values()
                ->map(function ($id) use ($matchedMap, $activeInvoiceCounts, $activeQuotesByCustomer) {
                    $customerId = (int) $id;
                    $quotes = ($activeQuotesByCustomer->get($customerId) ?? collect())
                        ->map(function ($quote) {
                            return [
                                'id' => (int) $quote->id,
                                'quote_reference' => $quote->order_ref,
                                'date' => $quote->created_at
                                    ? $quote->created_at->format('M d, Y')
                                    : ($quote->job_date ? date('M d, Y', strtotime($quote->job_date)) : null),
                                'status_order' => (int) $quote->status_order,
                            ];
                        })
                        ->values()
                        ->all();

                    $m = $matchedMap->get($customerId);
                    if (!$m) {
                        return [
                            'id' => $customerId,
                            'company_name' => 'Customer #' . $customerId,
                            'name' => '—',
                            'email' => null,
                            'phone' => null,
                            'sale_rep' => '—',
                            'missing' => true,
                            'active_invoices_count' => (int) ($activeInvoiceCounts[$customerId] ?? 0),
                            'active_quotes' => $quotes,
                            'active_quotes_count' => count($quotes),
                        ];
                    }

                    return [
                        'id' => (int) $m->id,
                        'company_name' => $m->company_name ?: ('Customer #' . $m->id),
                        'name' => trim(($m->name ?? '') . ' ' . ($m->last_name ?? '')) ?: '—',
                        'email' => $m->email,
                        'phone' => $m->phone_no ?: ($m->mobile ?: $m->whatsapp),
                        'sale_rep' => optional($m->representative_name)->name ?: '—',
                        'missing' => false,
                        'active_invoices_count' => (int) ($activeInvoiceCounts[$m->id] ?? 0),
                        'active_quotes' => $quotes,
                        'active_quotes_count' => count($quotes),
                    ];
                });

            $reasonLabels = collect($reasons)->map(function ($reason) {
                return [
                    'raw' => $reason,
                    'label' => $this->humanReason($reason),
                    'customer_id' => $this->reasonCustomerId($reason),
                ];
            })->values();

            return [
                'id' => (int) $customer->id,
                'company_name' => $customer->company_name,
                'name' => trim(($customer->name ?? '') . ' ' . ($customer->last_name ?? '')),
                'email' => $customer->email,
                'phone' => $customer->phone_no ?: ($customer->mobile ?: $customer->whatsapp),
                'sale_rep' => optional($customer->representative_name)->name ?: '—',
                'matched_ids' => $matchedIds,
                'reasons' => $reasonLabels,
                'matched_customers' => $matchedCustomers,
            ];
        });

        return view('vendor.voyager.dispute-customers.browse', [
            'rows' => $rows,
            'total' => $rows->count(),
        ]);
    }

    public function resolve(Request $request, $id)
    {
        if (!checkUserRoles('admin', 'developer')) {
            return response()->json(['success' => false, 'message' => 'Access Denied'], 403);
        }

        $customer = Customer::query()
            ->withDisputed()
            ->whereKey((int) $id)
            ->where('is_dispute', 1)
            ->first();

        if (!$customer) {
            return response()->json(['success' => false, 'message' => 'Dispute customer not found.'], 404);
        }

        $customer->is_dispute = 0;
        $customer->dispute_resolve = 1;
        $customer->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Dispute resolved successfully.',
            ]);
        }

        return redirect()
            ->route('admin.dispute-customers.index')
            ->with(['message' => 'Dispute resolved successfully.', 'alert-type' => 'success']);
    }

    public function inactive(Request $request, $id)
    {
        if (!checkUserRoles('admin', 'developer')) {
            return response()->json(['success' => false, 'message' => 'Access Denied'], 403);
        }

        $customer = Customer::query()
            ->withDisputed()
            ->whereKey((int) $id)
            ->first();

        if (!$customer) {
            return response()->json(['success' => false, 'message' => 'Customer not found.'], 404);
        }

        $customer->status_active = 0;
        $customer->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Customer marked inactive.',
            ]);
        }

        return redirect()
            ->route('admin.dispute-customers.index')
            ->with(['message' => 'Customer marked inactive.', 'alert-type' => 'success']);
    }

    /**
     * Re-run duplicate email/phone check against current DB and refresh dispute flags.
     */
    public function recheck(Request $request, $id)
    {
        if (!checkUserRoles('admin', 'developer')) {
            return response()->json(['success' => false, 'message' => 'Access Denied'], 403);
        }

        $customer = Customer::query()
            ->withDisputed()
            ->whereKey((int) $id)
            ->first();

        if (!$customer) {
            return response()->json(['success' => false, 'message' => 'Customer not found.'], 404);
        }

        $result = $this->refreshCustomerDisputeFromDatabase($customer);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'still_disputed' => (bool) $result['is_dispute'],
                'matched_ids' => $result['matched_ids'],
                'reasons' => $result['reasons'],
                'message' => $result['is_dispute']
                    ? 'Recheck complete — still disputed (' . count($result['matched_ids']) . ' match' . (count($result['matched_ids']) === 1 ? '' : 'es') . ').'
                    : 'Recheck complete — no duplicate email/phone found. Dispute cleared.',
            ]);
        }

        return redirect()
            ->route('admin.dispute-customers.index')
            ->with([
                'message' => $result['is_dispute']
                    ? 'Recheck complete — still disputed.'
                    : 'Recheck complete — dispute cleared.',
                'alert-type' => 'success',
            ]);
    }

    /**
     * Fresh DB duplicate check (email + phone_no/mobile/whatsapp digits).
     * Updates is_dispute / matched_* on the customer and saves.
     *
     * @return array{is_dispute: bool, matched_ids: int[], reasons: string[]}
     */
    protected function refreshCustomerDisputeFromDatabase(Customer $customer): array
    {
        $email = trim((string) ($customer->email ?? ''));
        $phoneKeys = [];
        foreach (['phone_no', 'mobile', 'whatsapp'] as $col) {
            foreach (phoneDigitMatchKeys($customer->{$col} ?? '') as $key) {
                $phoneKeys[$key] = true;
            }
        }
        $phoneKeys = array_keys($phoneKeys);

        $matches = $this->findDuplicateCustomersForRecheck(
            $email !== '' ? $email : null,
            $phoneKeys,
            (int) $customer->id
        );

        if ($matches->isEmpty()) {
            $customer->is_dispute = 0;
            $customer->matched_ids = json_encode([]);
            $customer->matched_reasons = json_encode([]);
            $customer->save();

            return ['is_dispute' => false, 'matched_ids' => [], 'reasons' => []];
        }

        $reasons = [];
        $emailKey = $email !== '' ? strtolower($email) : '';

        foreach ($matches as $existing) {
            $existingEmail = strtolower(trim((string) ($existing->email ?? '')));
            if ($emailKey !== '' && $existingEmail !== '' && $emailKey === $existingEmail) {
                $reasons[] = 'email:' . $existing->id;
            }
            foreach (['phone_no', 'whatsapp', 'mobile'] as $col) {
                $existingKeys = phoneDigitMatchKeys($existing->{$col} ?? '');
                if ($phoneKeys && $existingKeys && array_intersect($phoneKeys, $existingKeys)) {
                    $reasons[] = 'phone:' . $col . ':' . $existing->id;
                }
            }
        }

        $reasons = array_values(array_unique($reasons));
        $matchedIds = $matches->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        $customer->is_dispute = 1;
        $customer->dispute_resolve = 0;
        $customer->matched_ids = json_encode($matchedIds);
        $customer->matched_reasons = json_encode($reasons);
        $customer->save();

        return [
            'is_dispute' => true,
            'matched_ids' => $matchedIds,
            'reasons' => $reasons,
        ];
    }

    /**
     * Find other customers sharing email (ci) or phone digits (phone_no / mobile / whatsapp).
     */
    protected function findDuplicateCustomersForRecheck(?string $email, array $phoneKeys, int $excludeCustomerId)
    {
        $email = trim((string) $email);

        if ($email === '' && empty($phoneKeys)) {
            return collect();
        }

        $query = Customer::query()
            ->withDisputed()
            ->withTrashed()
            ->where('status_active', 1)
            ->select(['id', 'email', 'phone_no', 'whatsapp', 'mobile', 'company_name'])
            ->where('id', '!=', $excludeCustomerId)
            ->where(function ($q) use ($email, $phoneKeys) {
                if ($email !== '') {
                    $q->orWhereRaw('LOWER(TRIM(email)) = ?', [strtolower($email)]);
                }

                if (!empty($phoneKeys)) {
                    $q->orWhere(function ($phoneQ) use ($phoneKeys) {
                        foreach (['phone_no', 'whatsapp', 'mobile'] as $col) {
                            $digitsExpr = $this->sqlStripNonDigitsExpr($col);
                            foreach ($phoneKeys as $key) {
                                $phoneQ->orWhereRaw("{$digitsExpr} = ?", [$key])
                                    ->orWhereRaw('RIGHT(' . $digitsExpr . ', ?) = ?', [strlen($key), $key]);
                            }
                        }
                    });
                }
            });

        return $query->get()->filter(function ($existing) use ($email, $phoneKeys) {
            $emailMatch = $email !== ''
                && strtolower(trim((string) ($existing->email ?? ''))) === strtolower($email);

            $phoneMatch = false;
            if (!empty($phoneKeys)) {
                foreach (['phone_no', 'whatsapp', 'mobile'] as $col) {
                    $existingKeys = phoneDigitMatchKeys($existing->{$col} ?? '');
                    if ($existingKeys && array_intersect($phoneKeys, $existingKeys)) {
                        $phoneMatch = true;
                        break;
                    }
                }
            }

            return $emailMatch || $phoneMatch;
        })->values();
    }

    protected function sqlStripNonDigitsExpr(string $column): string
    {
        $safe = preg_replace('/[^a-z0-9_]/i', '', $column) ?: 'phone_no';

        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE("
            . "COALESCE(`{$safe}`, ''), "
            . "'+', ''), '-', ''), ' ', ''), '(', ''), ')', ''), '.', ''), '/', ''), 'x', '')";
    }

    protected function decodeIds($raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(array_map('intval', $raw)));
        }
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded)
            ? array_values(array_filter(array_map('intval', $decoded)))
            : [];
    }

    protected function decodeReasons($raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter($raw, 'is_string'));
        }
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded)
            ? array_values(array_filter($decoded, 'is_string'))
            : [];
    }

    protected function reasonCustomerId(string $reason): int
    {
        // Formats: email:6182 | phone:phone_no:6182
        if (preg_match('/:(\d+)\s*$/', $reason, $m)) {
            return (int) $m[1];
        }

        return 0;
    }

    protected function humanReason(string $reason): string
    {
        $parts = explode(':', $reason);
        $type = strtolower($parts[0] ?? '');

        if ($type === 'email') {
            return 'Duplicate Email' . (isset($parts[1]) ? ' #' . $parts[1] : '');
        }
        if ($type === 'phone') {
            $field = $parts[1] ?? 'phone';
            $id = $parts[2] ?? '';
            $fieldLabel = match ($field) {
                'phone_no' => 'Phone',
                'mobile' => 'Mobile',
                'whatsapp' => 'WhatsApp',
                default => ucfirst($field),
            };

            return 'Duplicate ' . $fieldLabel . ($id !== '' ? ' #' . $id : '');
        }

        return $reason;
    }
}
