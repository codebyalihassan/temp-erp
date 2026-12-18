<?php

namespace App\Http\Controllers;

use App\Exhibition;
use App\InvoicePaymentHead;
use App\Models\Customer;
use App\Models\CustomerReportCache;
use App\Models\Invoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class LeadCustomerController extends Controller
{
    public function index(Request $request)
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        if ($request->query('reset')) {
            session()->forget(['crm_sync_logs', 'crm_sync_batch_no', 'crm_sync_total_processed', 'crm_sync_total_saved']);
            return redirect()->route('admin.lead-customers.index');
        }

        if ($request->query('resync')) {
            $ecommerceUserIds = $this->ecommerceSaleRepIds();
            $resetQuery = Customer::query();
            $this->excludeEcommerceCustomers($resetQuery, $ecommerceUserIds);
            $this->excludeAssignedExhibitionCustomers($resetQuery);
            $resetQuery->where('created_at', '>=', $this->crmMatchFromDate());
            $resetQuery->update([
                'crm_match_count' => null,
                'crm_match_lead_ids' => null,
                'crm_match_tags' => null,
            ]);
            session()->forget(['crm_sync_logs', 'crm_sync_batch_no', 'crm_sync_total_processed', 'crm_sync_total_saved']);
            return redirect()->route('admin.lead-customers.index');
        }

        $ecommerceUserIds = $this->ecommerceSaleRepIds();

        $pendingQuery = Customer::with('contact_first');
        $this->excludeEcommerceCustomers($pendingQuery, $ecommerceUserIds);
        $this->excludeAssignedExhibitionCustomers($pendingQuery);
        $pendingQuery
            ->where('created_at', '>=', $this->crmMatchFromDate())
            ->whereNull('crm_match_count')
            ->orderBy('id', 'desc');

        $remainingBefore = (clone $pendingQuery)->count();
        $logs = session('crm_sync_logs', []);
        $batchNo = (int) session('crm_sync_batch_no', 0);
        $totalProcessed = (int) session('crm_sync_total_processed', 0);
        $totalSaved = (int) session('crm_sync_total_saved', 0);
        $waitSeconds = 60;
        $done = false;
        $error = null;
        $savedThisBatch = [];

        if ($remainingBefore === 0) {
            $done = true;
            $logs[] = [
                'time' => Carbon::now()->format('Y-m-d H:i:s'),
                'message' => 'Sync complete. No pending customers left.',
            ];
        } else {
            $baseUrl = rtrim(config('services.crm_ai.base_url') ?: 'https://zoho-ai-backend.vercel.app/api', '/');
            $loginEmail = config('services.crm_ai.email') ?: getenv('CRM_AI_EMAIL') ?: 'biztekapps@gmail.com';
            $loginPassword = config('services.crm_ai.password') ?: getenv('CRM_AI_PASSWORD') ?: 'Biztek@#$%&apps';

            $loginResponse = Http::timeout(60)->post($baseUrl . '/auth/login', [
                'email' => $loginEmail,
                'password' => $loginPassword,
            ]);

            $token = $loginResponse->json('token');

            if (!$loginResponse->ok() || empty($token)) {
                $error = 'Login failed: ' . ($loginResponse->status() . ' ' . json_encode($loginResponse->json() ?: $loginResponse->body()));
                $logs[] = [
                    'time' => Carbon::now()->format('Y-m-d H:i:s'),
                    'message' => $error,
                ];
            } else {
                $customers = (clone $pendingQuery)->limit(200)->get();
                $batchNo++;

                $nulledEmails = 0;
                $nulledPhones = 0;
                $records = $customers->map(function ($customer) use (&$nulledEmails, &$nulledPhones) {
                    $contact = $customer->contact_first;
                    $email = $customer->email ?: optional($contact)->email;
                    $phone = $customer->phone_no ?: optional($contact)->phone_no ?: optional($contact)->phone;

                    if ($this->isBlockedSyncEmail($email)) {
                        $email = null;
                        $nulledEmails++;
                    }

                    if ($this->isBlockedSyncPhone($phone)) {
                        $phone = null;
                        $nulledPhones++;
                    }

                    return [
                        'ref' => (string) $customer->id,
                        'email' => $email,
                        'phone' => $phone,
                    ];
                })->values()->all();

                $matchResponse = Http::timeout(180)
                    ->withToken($token)
                    ->post($baseUrl . '/records/match', [
                        'records' => $records,
                    ]);

                if ($matchResponse->status() === 401) {
                    $loginResponse = Http::timeout(60)->post($baseUrl . '/auth/login', [
                        'email' => $loginEmail,
                        'password' => $loginPassword,
                    ]);
                    $token = $loginResponse->json('token');
                    $matchResponse = Http::timeout(180)
                        ->withToken($token)
                        ->post($baseUrl . '/records/match', [
                            'records' => $records,
                        ]);
                }

                $payload = $matchResponse->json();

                if (!is_array($payload) || !$matchResponse->ok()) {
                    $error = 'Match API failed: ' . $matchResponse->status() . ' ' . json_encode($payload ?: $matchResponse->body());
                    $logs[] = [
                        'time' => Carbon::now()->format('Y-m-d H:i:s'),
                        'message' => $error,
                    ];
                } else {
                    $seen = [];
                    $processed = 0;
                    $savedCount = 0;
                    $customersById = $customers->keyBy(function ($customer) {
                        return (string) $customer->id;
                    });

                    foreach ($payload['results'] ?? [] as $result) {
                        $matchCount = (int) ($result['matchCount'] ?? 0);
                        $customerId = $result['ref'] ?? null;

                        if (empty($customerId)) {
                            continue;
                        }

                        $seen[$customerId] = true;
                        $processed++;

                        $leadIds = [];
                        $tags = [];
                        $customerTags = $this->parseCustomerTags(
                            optional($customersById->get((string) $customerId))->zoho_tags
                        );

                        foreach ($result['matches'] ?? [] as $match) {
                            $leadId = $match['zohoId'] ?? $match['id'] ?? null;
                            if (!empty($leadId)) {
                                $leadId = (string) $leadId;
                                $leadTags = [];
                                foreach ((array) ($match['tags'] ?? []) as $tag) {
                                    if ($tag !== null && $tag !== '') {
                                        $leadTags[] = (string) $tag;
                                    }
                                }
                                if (!isset($leadIds[$leadId])) {
                                    $leadIds[$leadId] = [
                                        'id' => $leadId,
                                        'source' => $match['source']
                                            ?? $match['Lead_Source']
                                            ?? $match['leadSource']
                                            ?? $match['lead_source']
                                            ?? $match['leadsource']
                                            ?? null,
                                        'type' => $match['type'] ?? null,
                                        'tags' => array_values(array_unique($leadTags)),
                                        'customer_tags' => $customerTags,
                                    ];
                                } else {
                                    $leadIds[$leadId]['tags'] = array_values(array_unique(array_merge(
                                        $leadIds[$leadId]['tags'] ?? [],
                                        $leadTags
                                    )));
                                }
                            }

                            foreach ((array) ($match['tags'] ?? []) as $tag) {
                                if ($tag !== null && $tag !== '') {
                                    $tags[] = (string) $tag;
                                }
                            }
                        }

                        $leadIds = array_values($leadIds);
                        $tags = array_values(array_unique($tags));

                        $update = [
                            'crm_match_count' => $matchCount,
                        ];

                        if ($matchCount >= 1) {
                            $update['crm_match_lead_ids'] = json_encode($leadIds);
                            $update['crm_match_tags'] = json_encode($tags);
                            $savedCount++;
                            $savedThisBatch[] = [
                                'customer_id' => $customerId,
                                'crm_match_count' => $matchCount,
                                'tags' => $tags,
                            ];
                        }

                        $this->updateUnassignedMatch($customerId, $update);
                    }

                    foreach ($customers as $customer) {
                        if (!isset($seen[(string) $customer->id])) {
                            $this->updateUnassignedMatch($customer->id, ['crm_match_count' => 0]);
                            $processed++;
                        }
                    }

                    $totalProcessed += $processed;
                    $totalSaved += $savedCount;
                    $autoAssigned = $this->autoAssignExhibitionsByCustomerEmail($customers);
                    $remainingAfter = (clone $pendingQuery)->count();
                    $done = $remainingAfter === 0;

                    $idFrom = $customers->min('id');
                    $idTo = $customers->max('id');

                    $logs[] = [
                        'time' => Carbon::now()->format('Y-m-d H:i:s'),
                        'message' => 'Batch #' . $batchNo . ' saved. Sent ' . count($records)
                            . ', processed ' . $processed
                            . ', tagged ' . $savedCount
                            . ', email nulled ' . $nulledEmails
                            . ', phone nulled ' . $nulledPhones
                            . ', ids ' . $idFrom . '-' . $idTo
                            . ', remaining ' . $remainingAfter
                            . ($autoAssigned ? (', auto-assigned exhibition ' . $autoAssigned) : '')
                            . ($done ? '. Sync complete.' : '. Waiting 1 minute for next hit.'),
                    ];
                }
            }
        }

        $logs = array_slice($logs, -80);
        session([
            'crm_sync_logs' => $logs,
            'crm_sync_batch_no' => $batchNo,
            'crm_sync_total_processed' => $totalProcessed,
            'crm_sync_total_saved' => $totalSaved,
        ]);

        $remaining = (clone $pendingQuery)->count();
        $autoReload = empty($error) && !$done && $remaining > 0;

        return view('vendor.voyager.lead-customers.sync', compact(
            'logs',
            'batchNo',
            'totalProcessed',
            'totalSaved',
            'remaining',
            'waitSeconds',
            'autoReload',
            'done',
            'error',
            'savedThisBatch'
        ));
    }

    public function matches(Request $request)
    {
        $tagFilter = trim((string) $request->input('tag', ''));
        $sourceFilter = trim((string) $request->input('source', ''));

        $ecommerceUserIds = $this->ecommerceSaleRepIds();

        $baseQuery = Customer::with(['representative_name', 'contact_first'])
            ->where('crm_match_count', '>=', 1)
            ->where('created_at', '>=', $this->crmMatchFromDate());
        $this->excludeEcommerceCustomers($baseQuery, $ecommerceUserIds);
        if (Schema::hasColumn('customers', 'crm_assigned_exhibition_id')) {
            $baseQuery->whereNull('crm_assigned_exhibition_id');
        }

        $tags = [];
        foreach ((clone $baseQuery)->pluck('crm_match_tags') as $json) {
            foreach ((array) json_decode($json, true) as $tag) {
                $tag = trim((string) $tag);
                if ($tag !== '') {
                    $tags[$tag] = $tag;
                }
            }
        }
        ksort($tags, SORT_NATURAL | SORT_FLAG_CASE);

        $customers = (clone $baseQuery)
            ->when($tagFilter !== '', function ($q) use ($tagFilter) {
                $q->where('crm_match_tags', 'like', '%' . $tagFilter . '%');
            })
            ->orderBy('crm_match_count', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $autoAssignedCount = $this->autoAssignExhibitionsByCustomerEmail($customers);
        if ($autoAssignedCount > 0) {
            $customers = (clone $baseQuery)
                ->when($tagFilter !== '', function ($q) use ($tagFilter) {
                    $q->where('crm_match_tags', 'like', '%' . $tagFilter . '%');
                })
                ->orderBy('crm_match_count', 'desc')
                ->orderBy('id', 'desc')
                ->get();
        }

        $customerIds = $customers->pluck('id')->toArray();
        $today = Carbon::now()->format('Y-m-d');
        $fromDate = '2023-01-01';

        $liveRevenue = collect();
        $cachedSales = collect();

        if (!empty($customerIds)) {
            $liveRevenue = InvoicePaymentHead::whereIn('customer_id', $customerIds)
                ->whereNull('deleted_at')
                ->whereDate('date', '>=', $fromDate)
                ->whereDate('date', '<=', $today)
                ->groupBy('customer_id')
                ->select('customer_id', DB::raw('SUM(total_amount) as revenue'))
                ->pluck('revenue', 'customer_id');

            $cachedSales = CustomerReportCache::whereIn('customer_id', $customerIds)
                ->where('report_date', '>=', $fromDate)
                ->where('report_date', '<=', $today)
                ->select(
                    'customer_id',
                    DB::raw('SUM(sales) as total_sales'),
                    DB::raw('SUM(revenue) as total_revenue')
                )
                ->groupBy('customer_id')
                ->get()
                ->keyBy('customer_id');
        }

        foreach ($customers as $customer) {
            $cacheRow = $cachedSales->get($customer->id);
            $customer->total_revenue = round((float) ($liveRevenue->get($customer->id, optional($cacheRow)->total_revenue ?? 0)), 2);
            $customer->total_sales = round((float) (optional($cacheRow)->total_sales ?? 0), 2);
            $customer->lead_sources = $this->customerLeadSources($customer);
        }

        $sourceStats = [];
        foreach ($customers as $customer) {
            $sources = $customer->lead_sources;
            if (empty($sources)) {
                $sources = ['(no source)'];
            }
            foreach (array_unique($sources) as $source) {
                if (!isset($sourceStats[$source])) {
                    $sourceStats[$source] = [
                        'source' => $source,
                        'customers' => 0,
                        'sales' => 0,
                        'revenue' => 0,
                    ];
                }
                $sourceStats[$source]['customers']++;
                $sourceStats[$source]['sales'] += $customer->total_sales;
                $sourceStats[$source]['revenue'] += $customer->total_revenue;
            }
        }

        uasort($sourceStats, function ($a, $b) {
            return $b['sales'] <=> $a['sales'];
        });

        $sources = array_keys($sourceStats);
        sort($sources, SORT_NATURAL | SORT_FLAG_CASE);

        if ($sourceFilter !== '') {
            $customers = $customers->filter(function ($customer) use ($sourceFilter) {
                if ($sourceFilter === '(no source)') {
                    return empty($customer->lead_sources);
                }
                return in_array($sourceFilter, $customer->lead_sources, true);
            })->values();
        }

        $customers = $customers->sortByDesc('total_revenue')->values();
        $grandRevenue = $customers->sum('total_revenue');
        $grandSales = $customers->sum('total_sales');

        $exhibitions = Exhibition::where('dev', 0)->orderBy('id', 'desc')->get(['id', 'name']);

        return view('vendor.voyager.lead-customers.matches', compact(
            'customers',
            'tags',
            'tagFilter',
            'sources',
            'sourceFilter',
            'sourceStats',
            'grandRevenue',
            'grandSales',
            'exhibitions',
            'autoAssignedCount'
        ));
    }

    public function assignExhibition(Request $request)
    {
        if (!Schema::hasColumn('customers', 'crm_assigned_exhibition_id')) {
            return $this->assignExhibitionReply($request, false, 'Run SQL to add crm_assigned_exhibition_id on customers first.');
        }

        $customerId = (int) $request->input('customer_id');
        $exhibitionId = (int) $request->input('exhibition_id');

        if ($customerId < 1 || $exhibitionId < 1) {
            return $this->assignExhibitionReply($request, false, 'Select a customer and exhibition.');
        }

        $exhibition = Exhibition::where('dev', 0)->where('id', $exhibitionId)->first();
        if (!$exhibition) {
            return $this->assignExhibitionReply($request, false, 'Exhibition not found.');
        }

        $updated = Customer::where('id', $customerId)
            ->where('crm_match_count', '>=', 1)
            ->whereNull('crm_assigned_exhibition_id')
            ->update(['crm_assigned_exhibition_id' => $exhibitionId]);

        if (!$updated) {
            return $this->assignExhibitionReply($request, false, 'Customer could not be assigned.');
        }

        return $this->assignExhibitionReply(
            $request,
            true,
            'Customer assigned to ' . $exhibition->name . ' and hidden from this report.',
            $customerId
        );
    }

    private function assignExhibitionReply(Request $request, $ok, $message, $customerId = null)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'ok' => $ok,
                'message' => $message,
                'customer_id' => $customerId,
            ], $ok ? 200 : 422);
        }

        if ($ok) {
            return redirect()
                ->route('admin.lead-customers.matches', array_filter([
                    'tag' => trim((string) $request->input('tag', '')),
                    'source' => trim((string) $request->input('source', '')),
                ]))
                ->with('success', $message);
        }

        return redirect()->back()->with('error', $message);
    }

    public function exhibitionReport()
    {
        $fromDate = '2025-01-01';
        $today = Carbon::now()->format('Y-m-d');

        $exhibitions = Exhibition::where('dev', 0)
            ->where(function ($q) use ($fromDate, $today) {
                $q->where(function ($q2) use ($fromDate, $today) {
                    $q2->whereDate('from', '>=', $fromDate)
                        ->whereDate('from', '<=', $today);
                })->orWhere(function ($q2) use ($fromDate, $today) {
                    $q2->whereDate('end', '>=', $fromDate)
                        ->whereDate('end', '<=', $today);
                });
            })
            ->orderBy('from', 'desc')
            ->orderBy('id', 'desc')
            ->get(['id', 'name', 'from', 'end']);
        $leadCounts = DB::table('exhibition_details')
            ->select('p_id', DB::raw('COUNT(*) as c'))
            ->groupBy('p_id')
            ->pluck('c', 'p_id');

        $customersByExhibition = $this->exhibitionCustomerIdsByExhibition();
        $allCustomerIds = [];
        foreach ($customersByExhibition as $ids) {
            foreach (array_keys($ids) as $customerId) {
                $allCustomerIds[$customerId] = true;
            }
        }

        $totalsByCustomer = $this->customerSalesAndRevenue(array_keys($allCustomerIds));

        $rows = [];
        $grandLeads = 0;
        $grandCustomers = 0;
        $grandSales = 0;
        $grandRevenue = 0;

        foreach ($exhibitions as $exhibition) {
            $customerMap = $customersByExhibition[$exhibition->id] ?? [];
            $customerIds = array_keys($customerMap);
            $sales = 0;
            $revenue = 0;
            foreach ($customerIds as $customerId) {
                $sales += $totalsByCustomer[$customerId]['sales'] ?? 0;
                $revenue += $totalsByCustomer[$customerId]['revenue'] ?? 0;
            }

            $leadCount = (int) ($leadCounts[$exhibition->id] ?? 0);
            $customerCount = count($customerIds);
            $grandLeads += $leadCount;
            $grandCustomers += $customerCount;
            $grandSales += $sales;
            $grandRevenue += $revenue;

            $rows[] = [
                'exhibition' => $exhibition,
                'leads' => $leadCount,
                'customers' => $customerCount,
                'sales' => round($sales, 2),
                'revenue' => round($revenue, 2),
            ];
        }

        usort($rows, function ($a, $b) {
            if ($b['sales'] == $a['sales']) {
                return $b['revenue'] <=> $a['revenue'];
            }
            return $b['sales'] <=> $a['sales'];
        });

        return view('vendor.voyager.lead-customers.exhibition-report', compact(
            'rows',
            'grandLeads',
            'grandCustomers',
            'grandSales',
            'grandRevenue'
        ));
    }

    public function exhibitionReportShow($id)
    {
        $exhibition = Exhibition::where('dev', 0)->findOrFail($id);
        $customersByExhibition = $this->exhibitionCustomerIdsByExhibition();
        $customerIds = array_keys($customersByExhibition[$exhibition->id] ?? []);

        $customers = collect();
        if (!empty($customerIds)) {
            $totalsByCustomer = $this->customerSalesAndRevenue($customerIds);
            $customers = Customer::with(['representative_name', 'contact_first'])
                ->whereIn('id', $customerIds)
                ->get();
            foreach ($customers as $customer) {
                $customer->total_sales = $totalsByCustomer[$customer->id]['sales'] ?? 0;
                $customer->total_revenue = $totalsByCustomer[$customer->id]['revenue'] ?? 0;
            }
            $customers = $customers->sortByDesc('total_sales')->values();
        }

        $leadCount = (int) DB::table('exhibition_details')->where('p_id', $exhibition->id)->count();

        return view('vendor.voyager.lead-customers.exhibition-report-show', compact(
            'exhibition',
            'customers',
            'leadCount'
        ));
    }

    private function exhibitionCustomerIdsByExhibition()
    {
        $map = [];

        if (Schema::hasColumn('customers', 'crm_assigned_exhibition_id')) {
            $assigned = Customer::whereNotNull('crm_assigned_exhibition_id')
                ->get(['id', 'crm_assigned_exhibition_id']);
            foreach ($assigned as $customer) {
                $map[(int) $customer->crm_assigned_exhibition_id][(int) $customer->id] = true;
            }
        }

        if (Schema::hasColumn('exhibition_details', 'customer_id')) {
            $rows = DB::table('exhibition_details')
                ->whereNotNull('customer_id')
                ->select('p_id', 'customer_id')
                ->get();
            foreach ($rows as $row) {
                $map[(int) $row->p_id][(int) $row->customer_id] = true;
            }
        }

        if (Schema::hasColumn('customers', 'exhibition_detail_id')) {
            $rows = DB::table('customers')
                ->join('exhibition_details', 'customers.exhibition_detail_id', '=', 'exhibition_details.id')
                ->whereNotNull('customers.exhibition_detail_id')
                ->select('exhibition_details.p_id', 'customers.id as customer_id')
                ->get();
            foreach ($rows as $row) {
                $map[(int) $row->p_id][(int) $row->customer_id] = true;
            }
        }

        return $map;
    }

    private function customerSalesAndRevenue(array $customerIds)
    {
        $totals = [];
        if (empty($customerIds)) {
            return $totals;
        }

        $today = Carbon::now()->format('Y-m-d');
        $fromDate = '2025-01-01';

        $liveRevenue = InvoicePaymentHead::whereIn('customer_id', $customerIds)
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $today)
            ->groupBy('customer_id')
            ->select('customer_id', DB::raw('SUM(total_amount) as revenue'))
            ->pluck('revenue', 'customer_id');

        $liveSales = Invoice::whereIn('customer_id', $customerIds)
            ->where('status', 2)
            ->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $today)
            ->groupBy('customer_id')
            ->select('customer_id', DB::raw('SUM(total) as sales'))
            ->pluck('sales', 'customer_id');

        $cachedSales = CustomerReportCache::whereIn('customer_id', $customerIds)
            ->where('report_date', '>=', $fromDate)
            ->where('report_date', '<=', $today)
            ->select(
                'customer_id',
                DB::raw('SUM(sales) as total_sales'),
                DB::raw('SUM(revenue) as total_revenue')
            )
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        foreach ($customerIds as $customerId) {
            $id = (int) $customerId;
            $cacheRow = $cachedSales->get($id) ?: $cachedSales->get((string) $id);
            $revenue = (float) ($liveRevenue->get($id, $liveRevenue->get((string) $id, optional($cacheRow)->total_revenue ?? 0)));
            $sales = (float) ($liveSales->get($id, $liveSales->get((string) $id, 0)));
            if ($sales <= 0) {
                $sales = (float) (optional($cacheRow)->total_sales ?? 0);
            }
            $totals[$id] = [
                'revenue' => round($revenue, 2),
                'sales' => round($sales, 2),
            ];
        }

        return $totals;
    }

    private function customerLeadSources($customer)
    {
        $decoded = json_decode($customer->crm_match_lead_ids, true);
        if (!is_array($decoded)) {
            return [];
        }

        $sources = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $source = trim((string) ($item['source'] ?? ''));
            if ($source !== '') {
                $sources[] = $source;
            }
        }

        return array_values(array_unique($sources));
    }

    private function ecommerceSaleRepIds()
    {
        return User::where(function ($q) {
            $q->whereHas('role', function ($r) {
                $r->where('name', 'e_com_user');
            })->orWhereHas('roles', function ($r) {
                $r->where('name', 'e_com_user');
            });
        })->pluck('id')->map(function ($id) {
            return (int) $id;
        })->unique()->values()->toArray();
    }

    private function crmMatchFromDate()
    {
        return '2025-01-01 00:00:00';
    }

    private function excludeAssignedExhibitionCustomers($query)
    {
        if (Schema::hasColumn('customers', 'crm_assigned_exhibition_id')) {
            $query->whereNull('crm_assigned_exhibition_id');
        }
    }

    private function updateUnassignedMatch($customerId, array $update)
    {
        $q = Customer::where('id', $customerId);
        if (Schema::hasColumn('customers', 'crm_assigned_exhibition_id')) {
            $q->whereNull('crm_assigned_exhibition_id');
        }
        $q->update($update);
    }

    private function autoAssignExhibitionsByCustomerEmail($customers)
    {
        if (!Schema::hasColumn('customers', 'crm_assigned_exhibition_id') || $customers->isEmpty()) {
            return 0;
        }

        $emailsByCustomer = [];
        $phonesByCustomer = [];
        $allPhoneKeys = [];

        foreach ($customers as $customer) {
            $customerId = (int) $customer->id;
            $email = strtolower(trim((string) ($customer->email ?: optional($customer->contact_first)->email)));
            if ($email !== '' && strpos($email, '@') !== false) {
                $emailsByCustomer[$customerId] = $email;
            }
            $phones = $this->customerMatchPhoneKeys($customer);
            if (!empty($phones)) {
                $phonesByCustomer[$customerId] = $phones;
                foreach ($phones as $phone) {
                    $allPhoneKeys[$phone] = true;
                }
            }
        }

        if (empty($emailsByCustomer) && empty($phonesByCustomer)) {
            return 0;
        }

        $detailsQuery = DB::table('exhibition_details')
            ->select('id', 'p_id', 'email', 'phone_number', 'mobile_no', 'whatsApp_no')
            ->whereNotNull('p_id')
            ->where(function ($q) {
                $q->where(function ($e) {
                    $e->whereNotNull('email')->where('email', '!=', '');
                })->orWhere(function ($p) {
                    $p->whereNotNull('phone_number')->where('phone_number', '!=', '');
                })->orWhere(function ($p) {
                    $p->whereNotNull('mobile_no')->where('mobile_no', '!=', '');
                })->orWhere(function ($p) {
                    $p->whereNotNull('whatsApp_no')->where('whatsApp_no', '!=', '');
                });
            })
            ->orderBy('id', 'desc')
            ->get();

        $assigned = 0;
        $customerIds = $customers->pluck('id')->map(function ($id) {
            return (int) $id;
        })->unique()->all();

        foreach ($customerIds as $customerId) {
            $exhibitionId = null;
            $customerEmail = $emailsByCustomer[$customerId] ?? '';
            $customerPhones = $phonesByCustomer[$customerId] ?? [];

            foreach ($detailsQuery as $row) {
                if ($this->exhibitionDetailMatchesCustomer($row, $customerEmail, $customerPhones)) {
                    $exhibitionId = (int) $row->p_id;
                    break;
                }
            }

            if ($exhibitionId < 1) {
                continue;
            }

            $updated = Customer::where('id', $customerId)
                ->whereNull('crm_assigned_exhibition_id')
                ->update(['crm_assigned_exhibition_id' => $exhibitionId]);
            if ($updated) {
                $assigned++;
            }
        }

        return $assigned;
    }

    private function exhibitionDetailMatchesCustomer($row, $customerEmail, array $customerPhones)
    {
        $detailEmail = strtolower(trim((string) $row->email));
        if ($customerEmail !== '' && $detailEmail !== '' && (
            strpos($detailEmail, $customerEmail) !== false
            || strpos($customerEmail, $detailEmail) !== false
            || $this->emailsShareCompanyDomain($customerEmail, $detailEmail)
        )) {
            return true;
        }

        $detailPhones = [];
        foreach ([$row->phone_number, $row->mobile_no, $row->whatsApp_no] as $rawPhone) {
            $digits = $this->digitsOnly($rawPhone);
            if ($digits !== '' && strlen($digits) >= 7 && !$this->isBlockedSyncPhone($digits)) {
                $detailPhones[] = $digits;
                if (strlen($digits) >= 10) {
                    $detailPhones[] = substr($digits, -10);
                }
            }
        }
        $detailPhones = array_values(array_unique($detailPhones));

        foreach ($customerPhones as $customerPhone) {
            $customerDigits = $this->digitsOnly($customerPhone);
            if ($customerDigits === '') {
                continue;
            }
            foreach ($detailPhones as $detailPhone) {
                if (
                    $detailPhone === $customerDigits
                    || strpos($detailPhone, $customerDigits) !== false
                    || strpos($customerDigits, $detailPhone) !== false
                    || (strlen($detailPhone) >= 10 && strlen($customerDigits) >= 10
                        && substr($detailPhone, -10) === substr($customerDigits, -10))
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    private function emailsShareCompanyDomain($emailA, $emailB)
    {
        $domainA = $this->emailDomain($emailA);
        $domainB = $this->emailDomain($emailB);
        if ($domainA === '' || $domainB === '') {
            return false;
        }
        if ($this->isPublicEmailDomain($domainA) || $this->isPublicEmailDomain($domainB)) {
            return false;
        }

        return $domainA === $domainB;
    }

    private function emailDomain($email)
    {
        $email = strtolower(trim((string) $email));
        $at = strrpos($email, '@');
        if ($at === false) {
            return '';
        }

        return trim(substr($email, $at + 1));
    }

    private function isPublicEmailDomain($domain)
    {
        $public = [
            'gmail.com', 'googlemail.com', 'yahoo.com', 'yahoo.co.uk', 'hotmail.com',
            'outlook.com', 'live.com', 'msn.com', 'icloud.com', 'me.com', 'mac.com',
            'aol.com', 'protonmail.com', 'proton.me', 'mail.com', 'ymail.com', 'gmx.com',
            'zoho.com', 'aol.co.uk', 'comcast.net', 'sbcglobal.net', 'att.net',
            'verizon.net', 'print247.us', 'print247.com',
        ];

        return in_array($domain, $public, true);
    }

    private function customerMatchPhoneKeys($customer)
    {
        $contact = $customer->contact_first;
        $raw = [
            $customer->phone_no ?? null,
            $customer->mobile ?? null,
            $customer->whatsapp ?? null,
            optional($contact)->phone_no,
            optional($contact)->phone,
            optional($contact)->mobile,
        ];

        $keys = [];
        foreach ($raw as $phone) {
            foreach ($this->phoneMatchKeys($phone) as $key) {
                $keys[$key] = true;
            }
        }

        return array_keys($keys);
    }

    private function phoneMatchKeys($phone)
    {
        $digits = $this->digitsOnly($phone);
        if ($digits === '' || strlen($digits) < 7 || $this->isBlockedSyncPhone($digits)) {
            return [];
        }

        $keys = [$digits];
        if (strlen($digits) >= 10) {
            $keys[] = substr($digits, -10);
        }

        return array_values(array_unique($keys));
    }

    private function digitsOnly($phone)
    {
        return preg_replace('/\D+/', '', (string) $phone);
    }

    private function excludeEcommerceCustomers($query, array $ecommerceUserIds)
    {
        if (!empty($ecommerceUserIds)) {
            $query->where(function ($q) use ($ecommerceUserIds) {
                $q->whereNull('sale_representative')
                    ->orWhereNotIn('sale_representative', $ecommerceUserIds);
            });
        }

        $query->where(function ($q) {
            $q->whereNull('zoho_lead_source')
                ->orWhere('zoho_lead_source', '!=', 'Ecommerce');
        })->where(function ($q) {
            $q->whereNull('zoho_tags')
                ->orWhere(function ($q2) {
                    $q2->where('zoho_tags', 'not like', '%e-commerce%')
                        ->where('zoho_tags', 'not like', '%"e-commerce"%');
                });
        });
    }

    private function parseCustomerTags($zohoTags)
    {
        $decoded = json_decode($zohoTags, true);
        if (!is_array($decoded)) {
            return [];
        }

        $tags = [];
        foreach ($decoded as $tag) {
            if (is_array($tag)) {
                $tag = $tag['name'] ?? '';
            }
            $tag = trim((string) $tag);
            if ($tag !== '') {
                $tags[] = $tag;
            }
        }

        return array_values(array_unique($tags));
    }

    private function blockedEmailWords()
    {
        return ['print247', 'hammad', 'samama', 'colorwing', 'biztekapps', 'test', 'sumamaislam800'];
    }

    private function blockedExactEmails()
    {
        return ['abc@123.com'];
    }

    private function blockedPhones()
    {
        return ['13333333333', '123456789', '000000000', '1111111111'];
    }

    private function isBlockedSyncEmail($email)
    {
        $email = strtolower(trim((string) $email));
        if ($email === '') {
            return false;
        }

        if (in_array($email, $this->blockedExactEmails(), true)) {
            return true;
        }

        foreach ($this->blockedEmailWords() as $word) {
            if (strpos($email, $word) !== false) {
                return true;
            }
        }

        return false;
    }

    private function isBlockedSyncPhone($phone)
    {
        $digits = $this->digitsOnly($phone);
        if ($digits === '') {
            return false;
        }

        foreach ($this->blockedPhones() as $blocked) {
            if ($digits === $blocked || substr($digits, -strlen($blocked)) === $blocked) {
                return true;
            }
        }

        return false;
    }
}
