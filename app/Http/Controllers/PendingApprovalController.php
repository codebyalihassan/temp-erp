<?php

namespace App\Http\Controllers;

use App\Models\CustomerShipTo;
use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\InvoiceDiscount;
use App\Pdf;
use App\PendingApproval;
use App\UserUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class PendingApprovalController extends Controller
{
    public function index(Request $request)
    {
        // Do NOT DISTINCT-scan pending_approvals (can be 300k+ rows). Modules are fixed.
        $allModules = array_merge(['all'], array_keys(modulesForApprovals()));

        return view("vendor.voyager.pending-approvals.browse", compact('allModules'));
    }

    public function getDataTable(Request $request)
    {
        $module = $request->input('module', 'all');
        $modulesMap = modulesForApprovals();
        $isDeveloper = checkUserRoles('developer');

        $baseQuery = $this->buildPendingApprovalFilterQuery($request);

        // Tab counts: prefer cache. Main table request skips computing them (JS loads separately).
        $skipCounts = $request->boolean('skip_counts');
        $overAllCounts = $skipCounts
            ? ($this->getCachedPendingApprovalTabCounts($request) ?? [])
            : $this->getPendingApprovalTabCounts($request, $baseQuery);

        $query = clone $baseQuery;
        if ($module && $module != 'all') {
            $query->where('module', $module);
        }

        // Prefer deriving totals from tab counts (avoids a second full COUNT scan).
        if (!empty($overAllCounts)) {
            $totalRecords = ($module && $module != 'all')
                ? (int) ($overAllCounts[$module] ?? 0)
                : (int) ($overAllCounts['all'] ?? 0);
        } else {
            $totalRecords = null;
        }

        $hasSearch = false;
        if ($request->filled('search.value')) {
            $searchValue = trim((string) $request->input('search.value'));
            if (strlen($searchValue) >= 3) {
                $hasSearch = true;
                $this->applyPendingApprovalSearch($query, $searchValue);
            }
        }

        if ($hasSearch) {
            $filteredRecords = (clone $query)->toBase()->reorder()->count();
        } elseif ($totalRecords !== null) {
            $filteredRecords = $totalRecords;
        } else {
            // skip_counts path: avoid COUNT(*) — estimate from page window for DataTables paging.
            $filteredRecords = null;
        }

        $query->orderBy('id', 'desc');

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 25);
        if ($length < 1) {
            $length = 25;
        }
        if ($length > 100) {
            $length = 100;
        }

        // Fetch IDs only first (no large payload columns), then hydrate the page.
        $idQuery = (clone $query)->toBase()->reorder()->orderBy('id', 'desc');
        if ($filteredRecords === null) {
            // Pull one extra row to know if another page exists.
            $pageIds = $idQuery->skip($start)->limit($length + 1)->pluck('id');
            $hasMore = $pageIds->count() > $length;
            $pageIds = $pageIds->take($length)->values();
            $filteredRecords = $start + $pageIds->count() + ($hasMore ? 1 : 0);
            $totalRecords = $filteredRecords;
        } else {
            $pageIds = $idQuery->skip($start)->limit($length)->pluck('id');
            if ($totalRecords === null) {
                $totalRecords = $filteredRecords;
            }
        }

        $approvals = collect();
        if ($pageIds->isNotEmpty()) {
            $approvals = PendingApproval::query()
                ->select($this->pendingApprovalListColumns())
                ->with($this->pendingApprovalTableEagerLoads())
                ->whereIn('id', $pageIds->all())
                ->get()
                ->sortBy(function ($row) use ($pageIds) {
                    return $pageIds->search($row->id);
                })
                ->values();
        }

        $__userIds = $approvals->pluck('approved_by')->toArray();
        $__userIds = array_map(function ($ids) {
            return json_decode($ids) ?? [];
        }, $__userIds);
        $__userIds = array_unique(array_flatten($__userIds));
        $userNames = empty($__userIds)
            ? []
            : DB::table('users')->whereIn('id', $__userIds)->pluck('name', 'id')->toArray();

        $data = [];
        foreach ($approvals as $approval) {
            $moduleMeta = $modulesMap[$approval->module] ?? null;
            $moduleColor = $moduleMeta ? $moduleMeta['color'] : '#000000';
            $moduleName = $moduleMeta ? $moduleMeta['name'] : ucfirst($approval->module);

            $comments = $approval->comments;
            $commentsStr = strlen((string) $comments) > 30 ? substr($comments, 0, 30) . '...' : $comments;

            $approvalRoles = explode(',', (string) $approval->approval_roles);
            $approvalRoles[] = 'admin';
            $canApprove = checkUserRoles(...$approvalRoles) && (int) $approval->status === 0;

            $singleRow = [
                'representative_name' => getUserProfileIcon(optional($approval->customer)->representative_name ?: $approval->user),
                'module_name' => "<span style='font-size: 16px;padding: 8px 12px;border-radius: 12px;font-style: italic;background-color: {$moduleColor} !important;' class='badge badge-success' >
                {$moduleName}
            </span>",
                'company_name' => $approval->customer ? $approval->customer->company_name : 'N/A',
                'reference_number' => $this->getReferenceNumberHTML($approval),
                'request_summary' => "<span style='color: {$approval->status_color};font-weight: bold'>{$approval->status_name}</span>",
                'requested_date' => ($approval->user->name ?? 'N/A')
                    . '<div style="margin-top:4px;font-size:12px;color:#64748b;">'
                    . ($approval->created_at ? $approval->created_at->format('Y-m-d H:i:s') : '')
                    . '</div>',
                'comments' => "<span title='" . e((string) $comments) . "'>" . e((string) $commentsStr) . '</span>',
                'status' => $this->getStatusHTML($approval),
                'actions' => $this->getApprovalActionButtons($approval, $userNames),
            ];
            if ($isDeveloper) {
                $singleRow['checkbox'] = '<input type="checkbox" class="approval-checkbox" value="' . $approval->id . '" data-can-approve="' . ($canApprove ? '1' : '0') . '" data-approval-roles="' . e((string) $approval->approval_roles) . '">';
            }
            $data[] = $singleRow;
        }

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => (int) $totalRecords,
            'recordsFiltered' => (int) $filteredRecords,
            'data' => $data,
            'overAllCounts' => $overAllCounts,
        ]);
    }

    /**
     * Lightweight tab badge counts (cached). Used by DataTable and/or async JS.
     */
    public function getTabCounts(Request $request)
    {
        $query = $this->buildPendingApprovalFilterQuery($request);
        $overAllCounts = $this->getPendingApprovalTabCounts($request, $query);

        return response()->json(['overAllCounts' => $overAllCounts]);
    }

    private function pendingApprovalListColumns(): array
    {
        return [
            'id',
            'module',
            'module_id',
            'module_ref_no',
            'user_id',
            'customer_id',
            'action_by',
            'status',
            'status_name',
            'comments',
            'approval_roles',
            'approval_sequence',
            'current_step',
            'approved_by',
            'approver_user_id',
            'is_reprint_approval',
            'it_approval',
            'request_payload',
            'created_at',
            'updated_at',
        ];
    }

    private function pendingApprovalTableEagerLoads(): array
    {
        return [
            'user',
            'customer.representative_name',
            'actionBy',
            'invoice' => function ($q) {
                $q->withTrashed()->with([
                    'estimate_detail.order',
                    'customer_payment_status_detail' => function ($d) {
                        $d->withTrashed()->with(['paymentHead' => function ($h) {
                            $h->withTrashed();
                        }]);
                    },
                ]);
            },
            'orderModule.inv_detail.invoice_main' => function ($q) {
                $q->withTrashed()->with([
                    'customer_payment_status_detail' => function ($d) {
                        $d->withTrashed()->with(['paymentHead' => function ($h) {
                            $h->withTrashed();
                        }]);
                    },
                ]);
            },
        ];
    }

    private function buildPendingApprovalFilterQuery(Request $request)
    {
        $status = $request->input('status', '0');
        $dateFilter = $request->input('date_filter', 'today');
        $user = Auth::user();
        $userIds = [];
        if (checkUserRoles('sale-head')) {
            $userIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
        }
        $userIds[] = $user->id;

        $query = PendingApproval::query()
            ->whereIn('module', array_keys(modulesForApprovals()));

        // Accept 0/1/2 or pending/rejected/approved. "all" (and legacy "3") means every status.
        // Important: do NOT cast unknown strings with (int) — (int)"all" === 0 in PHP.
        $statusKey = strtolower(trim((string) $status));
        $statusMap = [
            '0' => 0,
            'pending' => 0,
            '1' => 1,
            'rejected' => 1,
            '2' => 2,
            'approved' => 2,
        ];
        if (array_key_exists($statusKey, $statusMap)) {
            $query->where('status', $statusMap[$statusKey]);
        } else {
            // all / 3 / anything else
            $query->whereIn('status', [0, 1, 2]);
        }

        $userRoles = getUserRoles();
        if (!in_array('admin', $userRoles, true)) {
            $isSaleHead = checkUserRoles('sale-head');
            $isSales = checkUserRoles('sales');
            $isOnlySales = $isSales && !$isSaleHead;

            if ($isSales) {
                $query->where(function ($q) use ($userIds, $user) {
                    $q->whereIn('user_id', $userIds)
                        ->orWhere('approver_user_id', $user->id);
                });
            }
            if (!$isOnlySales) {
                $query->where('it_approval', 0)->where(function ($query) use ($userRoles, $user) {
                    foreach ($userRoles as $role) {
                        $query->orWhereRaw(
                            "JSON_UNQUOTE(JSON_EXTRACT(approval_sequence, CONCAT('$[', IFNULL(current_step, 0), ']'))) = ?",
                            [$role]
                        );
                    }
                    $query->orWhere(function ($qcrQuery) use ($userRoles) {
                        $qcrQuery->whereIn('status_name', ['Quote Change Request', 'Invoice Change Request']);
                        $qcrQuery->where(function ($roleQuery) use ($userRoles) {
                            foreach ($userRoles as $role) {
                                $roleQuery->orWhere('approval_roles', 'like', '%' . $role . '%');
                            }
                        });
                    });
                    $query->orWhere(function ($reprintQuery) use ($user) {
                        $reprintQuery->where('is_reprint_approval', 1)
                            ->where('approver_user_id', $user->id);
                    });
                    $query->orWhere(function ($initiatorQuery) use ($user) {
                        $initiatorQuery->where('status_name', 'Invoice Adjustment')
                            ->where('user_id', $user->id);
                    });
                });
            }
        }

        $this->applyPendingApprovalDateFilter($query, $dateFilter);

        return $query;
    }

    private function applyPendingApprovalDateFilter($query, $dateFilter): void
    {
        if (!$dateFilter || $dateFilter === 'all') {
            return;
        }

        $now = Carbon::now();
        switch ($dateFilter) {
            case 'today':
                $query->whereBetween('created_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()]);
                break;
            case 'yesterday':
                $yesterday = $now->copy()->subDay();
                $query->whereBetween('created_at', [$yesterday->copy()->startOfDay(), $yesterday->copy()->endOfDay()]);
                break;
            case 'this_week':
                $query->whereBetween('created_at', [
                    $now->copy()->startOfWeek(Carbon::MONDAY)->startOfDay(),
                    $now->copy()->endOfWeek(Carbon::FRIDAY)->endOfDay(),
                ]);
                break;
            case 'this_month':
                $query->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()]);
                break;
            case 'last_month':
                $lastMonth = $now->copy()->subMonth();
                $query->whereBetween('created_at', [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()]);
                break;
            case 'this_year':
                $query->whereBetween('created_at', [$now->copy()->startOfYear(), $now->copy()->endOfYear()]);
                break;
            case 'last_year':
                $lastYear = $now->copy()->subYear();
                $query->whereBetween('created_at', [$lastYear->copy()->startOfYear(), $lastYear->copy()->endOfYear()]);
                break;
        }
    }

    private function pendingApprovalTabCountsCacheKey(Request $request): string
    {
        $userId = Auth::id() ?: 0;

        return 'pa_tab_counts_' . $userId . '_' . md5(json_encode([
            'status' => (string) $request->input('status', '0'),
            'date_filter' => (string) $request->input('date_filter', 'today'),
        ]));
    }

    private function getCachedPendingApprovalTabCounts(Request $request): ?array
    {
        $cached = Cache::get($this->pendingApprovalTabCountsCacheKey($request));

        return is_array($cached) ? $cached : null;
    }

    private function getPendingApprovalTabCounts(Request $request, $baseQuery): array
    {
        return Cache::remember($this->pendingApprovalTabCountsCacheKey($request), 45, function () use ($baseQuery) {
            $counts = (clone $baseQuery)
                ->toBase()
                ->reorder()
                ->selectRaw('module, COUNT(*) as aggregate')
                ->groupBy('module')
                ->pluck('aggregate', 'module')
                ->map(function ($count) {
                    return (int) $count;
                })
                ->toArray();
            $counts['all'] = array_sum($counts);

            return $counts;
        });
    }

    private function applyPendingApprovalSearch($query, string $searchValue): void
    {
        $query->where(function ($q) use ($searchValue) {
            $invoiceTerm = trim(preg_replace('/^inv\s*:\s*/i', '', $searchValue));
            $matchInvoice = function ($invQuery) use ($invoiceTerm) {
                $invQuery->where(function ($invoiceQ) use ($invoiceTerm) {
                    if (is_numeric($invoiceTerm)) {
                        $invoiceQ->where('id', $invoiceTerm);
                    }
                    $invoiceQ->orWhereRaw(
                        "CONCAT(LPAD(id, 4, '0'), DATE_FORMAT(`date`, '-%Y-%m')) LIKE ?",
                        ['%' . $invoiceTerm . '%']
                    );
                });
            };

            $q->where('id', '=', $searchValue)
                ->orWhere('module', 'LIKE', "%{$searchValue}%")
                ->orWhere('module_ref_no', 'LIKE', "%{$searchValue}%")
                ->orWhere('status_name', 'LIKE', "%{$searchValue}%")
                ->orWhereHas('user', function ($userQuery) use ($searchValue) {
                    $userQuery->where('name', 'LIKE', "%{$searchValue}%");
                })
                ->orWhereHas('customer', function ($customerQuery) use ($searchValue) {
                    $customerQuery->where('company_name', 'LIKE', "%{$searchValue}%")
                        ->orWhere('name', 'LIKE', "%{$searchValue}%");
                })
                ->orWhere(function ($invoiceModule) use ($matchInvoice) {
                    $invoiceModule->where('module', 'invoice')->whereHas('invoice', $matchInvoice);
                })
                ->orWhere(function ($orderModule) use ($matchInvoice) {
                    $orderModule->where('module', 'order')->whereHas('orderModule.inv_detail.invoice_main', $matchInvoice);
                });
        });
    }

    public function getStatusHTML($approval)
    {
        $extraTags = '';

        $invoice = null;
        if ($approval->module == 'invoice' && $approval->invoice) {
            $invoice = $approval->invoice;

            $isInProduction = false;
            if ($invoice->estimate_detail && $invoice->estimate_detail->count() > 0) {
                foreach ($invoice->estimate_detail as $detail) {
                    if ($detail->order && $detail->order->new_status == 3) {
                        $isInProduction = true;
                        break;
                    }
                }
            }
            if ($isInProduction) {
                $extraTags .= '<br><span class="label label-info" style="margin-left: 5px;">In Production</span>';
            }
        } elseif ($approval->module === 'order' && stripos((string) $approval->status_name, 'Reverse') !== false) {
            $invoice = optional(optional($approval->orderModule)->inv_detail)->invoice_main;
        }

        if ($invoice) {
            $amountReceived = (float) $invoice->customer_payment_status_detail->sum('amount');
            // Use already eager-loaded payment heads — avoid per-row DB hits.
            $headRefsById = $this->paymentHeadRefsFromLoadedInvoice($invoice);
            if ($amountReceived > 0 || !empty($headRefsById)) {
                $extraTags .= '<br><span class="label label-success" style="margin-left: 5px;">Paid</span>';
                if (!empty($headRefsById)) {
                    $extraTags .= '<br><span style="display:inline-block;margin-top:6px;margin-left:5px;font-size:12px;color:#334155;">Payment heads:</span>';
                    foreach ($headRefsById as $headId => $ref) {
                        $extraTags .= ' <a href="' . e(url('admin/invoice-payment-heads/' . $headId)) . '" target="_blank" class="label label-warning" style="margin-left: 3px;">' . e($ref) . '</a>';
                    }
                }
            }
            if (!empty($invoice->odoo_id)) {
                $extraTags .= '<br><span class="label label-primary" style="margin-left: 5px;">Odoo</span>';
            }
        }

        $currentRoleForApproval = json_decode($approval->approval_sequence) ?? [];
        $currnetStep = $approval->current_step;
        $currentRoleForApproval = $currentRoleForApproval[$currnetStep] ?? '';

        $statusText = '';
        $statusClass = '';
        switch ($approval->status) {
            case 0:
                if (str_contains((string) $currentRoleForApproval, 'account')) {
                    $statusText = 'Pending Accounts Dept.';
                } else {
                    $statusText = 'Pending';
                }
                $statusClass = 'warning';
                break;
            case 1:
                $statusText = 'Rejected';
                $statusClass = 'danger';
                break;
            case 2:
                $statusText = 'Approved';
                $statusClass = 'success';
                break;
        }

        return '<span class="label label-' . $statusClass . '">' . $statusText . '</span>' . $extraTags;
    }

    /**
     * Ref No column: module ref + invoice no when available.
     */
    private function getReferenceNumberHTML($approval)
    {
        $ref = e((string) $approval->module_ref_no);
        $invoice = $this->resolveInvoiceForApproval($approval);

        if (!$invoice) {
            return $ref ?: 'N/A';
        }

        $invoiceNo = e($invoice->inv_ref ?? ('#' . $invoice->id));

        // Avoid duplicating if module_ref_no already starts with the same invoice ref
        if ($ref !== '' && (stripos($ref, $invoiceNo) === 0 || $ref === $invoiceNo)) {
            return $ref;
        }

        if ($ref === '') {
            return $invoiceNo;
        }

        return $ref . '<br><span style="color:#64748b;font-size:12px;">Inv: ' . $invoiceNo . '</span>';
    }

    private function resolveInvoiceForApproval($approval)
    {
        if ($approval->module === 'invoice') {
            return $approval->invoice;
        }

        if ($approval->module === 'order') {
            return optional(optional($approval->orderModule)->inv_detail)->invoice_main;
        }

        return null;
    }

    private function paymentHeadRefsFromLoadedInvoice($invoice): array
    {
        $refs = [];
        foreach ($invoice->customer_payment_status_detail ?? [] as $detail) {
            if (!$detail->payment_head_id || !$detail->relationLoaded('paymentHead') || !$detail->paymentHead) {
                continue;
            }
            $head = $detail->paymentHead;
            $refs[$head->id] = $head->payment_ref ?: sprintf('%04d', $head->id);
        }
        ksort($refs);

        return $refs;
    }

    public function create()
    {
        $modulesRefs = [];
        //        foreach (modulesForApprovals() as $key => $module) {
        ////            dd($module["name"]);
        //            $modulesRefs[$key] = $this->getModuleReferences($key);
        //        }
        //        dd($modulesRefs["invoice"]);
        return view("vendor.voyager.pending-approvals.create", compact("modulesRefs"));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "module" => "required",
            "module_id" => "required",
            "status_value" => "required",
        ], [
            "module.required" => "The module field is required.",
            "module_id.required" => "The module ID field is required.",
            "status_value.required" => "The Change Status field is required.",
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with(["alert-type" => "error", "message" => $validator->errors()->first()]);
        }
        $approval = new PendingApproval();
        $approval->module = $request->module;
        $approval->module_id = $request->module_id;
        $approval->module_ref_no = $request->module_ref_no;
        $approval->user_id = Auth::user()->id;
        $approval->status_value = $request->status_value;
        $approval->status_name = $request->status_name;
        $approval->status_column = $request->status_column;
        $approval->status = 0;
        $approval->comments = $request->comments;
        $approval->save();
        return redirect(url("admin/pending-approvals"))->with(["alert-type" => "success", "message" => "Request Generated Successfully"]);
    }

    public function show(Request $request)
    {
        try {
            $user = Auth::user();
            $pendingApprovals = PendingApproval::with(["user", "customer", "actionBy"])->orderBy("created_at", "desc");

            // Get user roles for filtering
            $userRoles = getUserRoles();
            if (!in_array("admin", $userRoles)) {
                $isSaleHead = checkUserRoles("sale-head");
                $isSales = checkUserRoles("sales");
                $isOnlySales = $isSales && !$isSaleHead;

                $userIds = $isSaleHead ? UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray() : [];
                $userIds[] = $user->id;
                if ($isSales) {
                    $pendingApprovals = $pendingApprovals->whereIn("user_id", $userIds);
                }
                if (!$isOnlySales) {
                    $pendingApprovals = $pendingApprovals->where("it_approval", 0)->where(function ($query) use ($userRoles) {
                        foreach ($userRoles as $role) {
                            $query->orWhere("approval_roles", "like", "%{$role}%");
                        }
                    });
                }
            }

            $approvals = $pendingApprovals->get();

            return response()->json([
                "status" => "success",
                "data" => $approvals
            ]);
        } catch (\Exception $e) {
            return response()->json([
                "status" => "error",
                "message" => "Error: " . $e->getMessage()
            ]);
        }
    }

    public function edit($id)
    {
        //
    }

    public function update(Request $request, $id)
    {
        //
    }

    public function destroy($id)
    {
        //
    }

    public function getModuleReferences($module)
    {
        $finalRefs = [];
        $user = Auth::user();
        $user_id = $user->id;
        $notInIds = PendingApproval::where("module", $module)->where("status", 0)->pluck("module_id")->toArray();
        if ($module == "invoice") {
            $approvePDF_IDs = UsCustomerOrder::where('new_status', 3)->whereNotNull("pdf_id")->pluck("pdf_id")->toArray();
            $finalRefs = Invoice::where('inv_type', 'estimate')
                ->where('status', 2)
                ->whereNull("p_id")
                ->whereNotIn("id", $notInIds)
                ->whereHas("estimate_detail", function ($q) use ($approvePDF_IDs) {
                    $q->where(function ($qq) use ($approvePDF_IDs) {
                        $qq->where("pdf_id", null)->orWhereNotIn("pdf_id", $approvePDF_IDs);
                    });
                })
                ->when(checkUserRoles('sales'), function ($query) use ($user_id) {
                    return $query->where('sale_rep', $user_id);
                })
                ->select(
                    'id',
                    DB::raw("CONCAT(
            LPAD(id, 5, '0'),
            DATE_FORMAT(date, '-%Y-%m'),
            ' - ',
            (SELECT GROUP_CONCAT(heading SEPARATOR ', ')
             FROM invoice_details
             WHERE invoice_details.invoice_id = invoices.id)
        ) AS formatted_ref")
                )
                ->limit(10)
                ->pluck('formatted_ref', 'id')->toArray();
        } elseif ($module == "query") {
            $finalRefs = UsCustomerOrderLastest::whereDoesntHave('activeInvoices')
                ->whereDoesntHave('activeEstimates')
                ->where('status_order', '!=', '6')
                ->whereNotIn('id', $notInIds)
                ->when(checkUserRoles('sales'), function ($query) use ($user_id) {
                    return $query->where('sale_representative_id', $user_id);
                })
                ->select(
                    'id',
                    DB::raw("CONCAT(
            LPAD(ref_order_id, 4, '0'),
            DATE_FORMAT(job_date, '-%Y-%m'),
            ' - ',
            (SELECT GROUP_CONCAT(job_name SEPARATOR ', ')
             FROM us_customer_order_latest_details
             WHERE us_customer_order_latest_details.us_customer_order_id = us_customer_order_latests.id)
        ) AS formatted_ref")
                )
                ->limit(10)
                ->pluck('formatted_ref', 'id')
                ->toArray();
        } elseif ($module == "pdf") {
            $finalRefs = Pdf::whereHas("usCustomerOrder", function ($q) {
                $q->where("new_status", 0);
            })
                ->where('status', 1)
                ->whereNotIn('id', $notInIds)
                ->when(checkUserRoles('sales'), function ($query) use ($user_id) {
                    return $query->where('user_id', $user_id);
                })
                ->select(
                    'id',
                    'serial',
                    DB::raw("CONCAT(serial, ' - ', name) AS formatted_ref")
                )
                ->limit(10)
                ->pluck('formatted_ref', 'id')->toArray();
        }
        return $finalRefs;
    }

    public function getModuleReferenceAvailableStatuses($module, $module_id)
    {
        $availableStatuses = [];
        if ($module == "invoice") {
            $availableStatuses = [
                ["name" => "Cancel", "column" => "status", "value" => 1]
            ];
        } elseif ($module == "query") {
            $reference = UsCustomerOrderLastest::with("activeInvoices", "activeEstimates")->find($module_id);
            $status = $reference->status_order;
            if (in_array($status, [4, 5])) {
                if (($status == 5 && $reference->activeInvoices->isEmpty() && $reference->activeEstimates->isEmpty()) || $status == 4) {
                    $availableStatuses = [
                        ["name" => "Request for Price Revision", "column" => "status_order", "value" => 2],
                        ["name" => "Return to Rep", "column" => "status_order", "value" => 0],
                        ["name" => "Cancel", "column" => "status_order", "value" => 6],
                    ];
                }
            } elseif (in_array($status, [1, 2, 3])) {
                $availableStatuses = [
                    ["name" => "Return to Rep", "column" => "status_order", "value" => 0],
                    ["name" => "Cancel", "column" => "status_order", "value" => 6],
                ];
            } elseif ($status == 0) {
                $availableStatuses = [
                    ["name" => "Cancel", "column" => "status_order", "value" => 6],
                ];
            }
        } elseif ($module == "pdf") {
            $availableStatuses = [
                ["name" => "Reverse To Designer", "column" => "status", "value" => 1]
            ];
        }
        return $availableStatuses;
    }

    public function changeStatus(Request $request, $id, $status)
    {
        try {
            if (!in_array($status, ["approved", "rejected"])) {
                return response()->json(["status" => "error", "message" => "In-Valid Status4"]);
            }

            $approval = PendingApproval::find($id);
            if (!$approval) {
                return response()->json(["status" => "error", "message" => "Record Not Found"]);
            }

            if (!$this->getModuleRecord($approval->module, $approval->module_id) && !$this->isChangeRequestApproval($approval) && !$this->isInvoiceAdjustmentApproval($approval)) {
                return response()->json(["status" => "error", "message" => "Module Record Not Found"]);
            }

            if ($approval->status != 0) {
                if (($status == "approved" && (int) $approval->status === 2) || ($status == "rejected" && (int) $approval->status === 1)) {
                    return response()->json(["status" => "success", "message" => ucfirst($status) . " Successfully"]);
                }
                $statusText = $approval->status == 1 ? "Rejected" : "Approved";
                return response()->json(["status" => "error", "message" => "Already $statusText"]);
            }

            if ($this->isChangeRequestApproval($approval) && $status == "rejected") {
                $qcrId = $this->quoteChangeRequestIdFromApproval($approval);
                if ($qcrId) {
                    $changeRequest = \App\Models\QuoteChangeRequest::pending()->find($qcrId);
                    if ($changeRequest && $changeRequest->status === 'pending') {
                        $changeRequest->update([
                            'status' => 'rejected',
                            'approved_by' => Auth::id(),
                            'approved_at' => now(),
                            'reject_reason' => $request->input('reject_reason'),
                        ]);
                    }
                }
            }

            if ($this->isInvoiceAdjustmentApproval($approval) && $status == "rejected") {
                $adjId = $this->invoiceAdjustmentIdFromApproval($approval);
                if ($adjId) {
                    $invoiceAdjustment = \App\InvoiceAdjustment::find($adjId);
                    if ($invoiceAdjustment && (int) $invoiceAdjustment->status === \App\InvoiceAdjustment::STATUS_PENDING) {
                        $invoiceAdjustment->status = \App\InvoiceAdjustment::STATUS_REJECTED;
                        $invoiceAdjustment->approved_by = Auth::id();
                        $invoiceAdjustment->appendApprovalLog([
                            'step' => (int) $invoiceAdjustment->current_step,
                            'role' => $invoiceAdjustment->currentRole(),
                            'action' => 'rejected',
                            'user_id' => Auth::id(),
                            'user_name' => Auth::user()->name ?? '',
                            'at' => now()->toDateTimeString(),
                            'via' => 'pending-approvals',
                        ]);
                        $invoiceAdjustment->save();
                    }
                }
            }

            if ($status == "approved") {
                if ($approval->module == "order" && $approval->status_name == "Reverse Order") {
                    $order = UsCustomerOrder::find($approval->module_id);
                    if ($order->new_status == 3) {
                        return response()->json(["status" => "success", "message" => ucfirst($status) . " Successfully"]);
                    }
                }
            }

            // Update approval status
            $approval->status = $status == "approved" ? 2 : 1;

            $approavlIds = json_decode($approval->approved_by) ?? [];
            $approavlIds[] = Auth::user()->id;
            $approval->approved_by = json_encode($approavlIds);

            $approval->action_by = Auth::user()->id;
            $approval->save();

            $extraMessage = '';
            if ($status === 'approved' && (int) ($approval->is_reprint_approval ?? 0) === 1) {
                $finalize = app(\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class)
                    ->finalizeReprintApprovalsIfReady($approval);
                if (!empty($finalize['message'])) {
                    $extraMessage = ' ' . $finalize['message'];
                }
            }

            return response()->json([
                "status" => "success",
                "message" => ucfirst($status) . " Successfully" . $extraMessage,
            ]);
        } catch (\Exception $e) {
            return response()->json(["status" => "error", "message" => "Error processing approval: " . $e->getMessage()]);
        }
    }

    private function quoteChangeRequestIdFromApproval($approval): ?int
    {
        if ($approval->request_url && preg_match('#quote-change-requests/(\d+)#', $approval->request_url, $matches)) {
            return (int) $matches[1];
        }
        if (preg_match('/(?:Quote|Invoice) Change Request #(\d+)/', (string) $approval->comments, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    private function isChangeRequestApproval($approval): bool
    {
        return in_array((string) $approval->status_name, ['Quote Change Request', 'Invoice Change Request'], true);
    }

    private function isInvoiceAdjustmentApproval($approval): bool
    {
        return (string) $approval->status_name === 'Invoice Adjustment';
    }

    private function invoiceAdjustmentIdFromApproval($approval): ?int
    {
        if ($approval->request_url && preg_match('#invoice-adjustments/(\d+)#', $approval->request_url, $matches)) {
            return (int) $matches[1];
        }
        if (preg_match('/Invoice Adjustment #(\d+)/', (string) $approval->comments, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    public function getModuleRecord($module, $module_id)
    {
        if ($module == "invoice") {
            return Invoice::find($module_id);
        } elseif ($module == "query") {
            return UsCustomerOrderLastest::find($module_id);
        } elseif ($module == "pdf") {
            return Pdf::find($module_id);
        } elseif ($module == "order") {
            return UsCustomerOrder::find($module_id);
        } else {
            return null;
        }
    }

    public function checkApprovalStatus(Request $request, $id)
    {
        $approval = PendingApproval::find($id);
        if (!$approval) {
            return ["status" => "error", "message" => "Approval Not Found"];
        }
        if ((int) ($approval->is_reprint_approval ?? 0) === 1) {
            $isAssignedApprover = Auth::id() && (int) $approval->approver_user_id === (int) Auth::id();
            if (!$isAssignedApprover && !checkUserRoles('admin')) {
                if ($request->type == "reject" && $approval->user_id != Auth::user()->id) {
                    return ["status" => "error", "message" => "You are not authorized to reject this request"];
                }
                if ($request->type != "reject") {
                    return ["status" => "error", "message" => "You are not authorized to approve this reprint request"];
                }
            }
        } else {
            // $roles = $approval->approval_roles;
            $roles = json_decode($approval->approval_sequence);
            $currentStep = $approval->current_step ?? 0;
            $roles = $roles[$currentStep];
            $roles = explode(",", $roles);
            $roles[] = "admin";
            if (!checkUserRoles(...$roles)) {
                if ($request->type == "reject" && $approval->user_id != Auth::user()->id) {
                    return ["status" => "error", "message" => "You are not authorized to reject this request"];
                }
            }
        }
        if ($approval->status == 0) {
            return ["status" => "success", "message" => "Approval Pending", "data" => $approval];
        } else if ($approval->status == 1) {
            return ["status" => "error", "message" => "Approval Rejected"];
        } else if ($approval->status == 2) {
            return ["status" => "error", "message" => "Approval Approved"];
        }
    }

    public function getAddressChangeDetails($id)
    {
        try {
            $approval = PendingApproval::find($id);
            if (!$approval) {
                return ["status" => "error", "message" => "Approval Not Found"];
            }
            $order = UsCustomerOrder::find($approval->module_id);
            if (!$order) {
                return ["status" => "error", "message" => "Order Not Found"];
            }
            $addresses = CustomerShipTo::where('customer_id', $order->customer_id)->get();
            $oldAddressId = $order->shipping_id;
            $payload = json_decode($approval->request_payload);
            $newAddressId = $payload->address_id;
            $data = view('vendor.voyager.pending-approvals.address-change-details', compact('order', 'addresses', 'oldAddressId', 'newAddressId', 'approval'))->render();
            return ["status" => "success", "data" => $data];
        } catch (\Exception $e) {
            return ["status" => "error", "message" => "Error: " . $e->getMessage()];
        }
    }

    public function showMultipleShipmentAddresses($id)
    {
        $approval = PendingApproval::with(['user', 'customer', 'actionBy'])->find($id);
        if (!$approval || (string) $approval->status_name !== 'Multiple Shipment Addresses') {
            return redirect('admin/pending-approvals')->with([
                'message' => 'Multiple shipment address request not found',
                'alert-type' => 'error',
            ]);
        }

        $order = UsCustomerOrder::with('shipment_address', 'customer')->find($approval->module_id);
        if (!$order) {
            return redirect('admin/pending-approvals')->with([
                'message' => 'Order not found',
                'alert-type' => 'error',
            ]);
        }

        $payload = json_decode($approval->request_payload, true) ?: [];
        $requestedIds = array_values(array_unique(array_filter(array_map('intval', $payload['shipment_ids'] ?? []), function ($value) {
            return $value > 0;
        })));

        $requestedShipments = [];
        if (!empty($payload['shipments']) && is_array($payload['shipments'])) {
            foreach ($payload['shipments'] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $shipmentId = (int) ($row['shipment_id'] ?? 0);
                if ($shipmentId < 1) {
                    continue;
                }
                $requestedShipments[] = [
                    'shipment_id' => $shipmentId,
                    'percentage' => isset($row['percentage']) ? (float) $row['percentage'] : null,
                    'qty' => isset($row['qty']) ? (float) $row['qty'] : null,
                ];
                if (!in_array($shipmentId, $requestedIds, true)) {
                    $requestedIds[] = $shipmentId;
                }
            }
        }

        $currentRows = DB::table('order_shipment_addresses')
            ->where('order_id', $order->id)
            ->orderBy('id')
            ->get(['shipment_id', 'percentage', 'qty', 'price']);

        $currentIds = $currentRows
            ->pluck('shipment_id')
            ->map(fn ($value) => (int) $value)
            ->values()
            ->all();

        if (empty($currentIds) && (int) $order->shipping_id > 0) {
            $currentIds = [(int) $order->shipping_id];
        }

        $allIds = array_values(array_unique(array_merge($currentIds, $requestedIds)));
        $addressMap = CustomerShipTo::whereIn('id', $allIds ?: [0])
            ->get()
            ->keyBy('id');

        $primaryId = (int) $order->shipping_id;
        $formatAddressList = function (array $ids, array $metaById = []) use ($addressMap, $primaryId) {
            return collect($ids)->map(function ($shipmentId) use ($addressMap, $primaryId, $metaById) {
                $address = $addressMap->get($shipmentId);
                $meta = $metaById[(int) $shipmentId] ?? [];
                return (object) [
                    'id' => (int) $shipmentId,
                    'label' => $address
                        ? trim(($address->name ? $address->name . ' / ' : '') . ($address->complete_address ?? ''))
                        : ('Address #' . $shipmentId . ' (deleted/missing)'),
                    'is_primary' => $primaryId > 0 && $primaryId === (int) $shipmentId,
                    'percentage' => array_key_exists('percentage', $meta) ? $meta['percentage'] : null,
                    'qty' => array_key_exists('qty', $meta) ? $meta['qty'] : null,
                    'price' => array_key_exists('price', $meta) ? $meta['price'] : null,
                ];
            })->values();
        };

        $currentMeta = [];
        foreach ($currentRows as $row) {
            $currentMeta[(int) $row->shipment_id] = [
                'percentage' => $row->percentage !== null ? (float) $row->percentage : null,
                'qty' => $row->qty !== null ? (float) $row->qty : null,
                'price' => $row->price !== null ? (float) $row->price : null,
            ];
        }

        $requestedMeta = [];
        foreach ($requestedShipments as $row) {
            $requestedMeta[(int) $row['shipment_id']] = [
                'percentage' => $row['percentage'],
                'qty' => $row['qty'],
                'price' => null,
            ];
        }

        $currentAddresses = $formatAddressList($currentIds, $currentMeta);
        $requestedAddresses = $formatAddressList(
            !empty($requestedShipments) ? array_column($requestedShipments, 'shipment_id') : $requestedIds,
            $requestedMeta
        );

        $sequence = json_decode($approval->approval_sequence, true) ?: [];
        $currentStep = (int) ($approval->current_step ?? 0);
        $currentRole = $sequence[$currentStep] ?? null;
        $canApprove = (int) $approval->status === 0
            && $currentRole
            && checkUserRoles('admin', $currentRole);
        $canReject = (int) $approval->status === 0;
        $showItDetails = (int) $approval->status === 0
            ? ($currentRole === 'it_department')
            : ((int) $approval->status === 2);

        $orderQty = isset($payload['order_qty'])
            ? (float) $payload['order_qty']
            : (function () use ($order) {
                $skuQuantities = json_decode((string) $order->sku_qty, true);
                return is_array($skuQuantities)
                    ? round(array_sum(array_map('floatval', $skuQuantities)), 4)
                    : 0.0;
            })();

        $queryDetail = $order->queryDetail;
        $detailPricing = $this->buildMultipleShipmentDetailPricing($queryDetail);

        return view('vendor.voyager.pending-approvals.multiple-shipment-addresses', compact(
            'approval',
            'order',
            'currentAddresses',
            'requestedAddresses',
            'requestedIds',
            'requestedShipments',
            'currentRole',
            'canApprove',
            'canReject',
            'showItDetails',
            'orderQty',
            'queryDetail',
            'detailPricing'
        ));
    }

    /**
     * Pricing snapshot from us_customer_order_latest_details for the IT approval screen.
     */
    private function buildMultipleShipmentDetailPricing($queryDetail): array
    {
        $empty = [
            'tier' => null,
            'single_unit_weight' => null,
            'shipment_cost' => null,
            'product_cost' => null,
            'total_unit_cost' => null,
            'has_premium' => false,
            'premium_amount' => null,
            'premium_percentage' => null,
            'calculated_unit_cost' => null,
            'suggested_unit_cost' => null,
            'total' => null,
        ];

        if (!$queryDetail) {
            return $empty;
        }

        $tier = $this->resolveSelectedDetailTier($queryDetail);
        $index = max(0, $tier - 1);

        $productCostArr = $this->decodeDetailNumericArray($queryDetail->product_cost ?? null);
        $shipmentCostArr = $this->decodeDetailNumericArray($queryDetail->shipment_cost_unit ?? null);
        $premiumAmountArr = $this->decodeDetailNumericArray($queryDetail->premium_amount ?? null);
        $premiumPctArr = $this->decodeDetailNumericArray($queryDetail->premium_percentage ?? null);
        $unitPriceArr = $this->decodeDetailNumericArray($queryDetail->unit_price ?? null);

        $productCost = isset($productCostArr[$index]) && is_numeric($productCostArr[$index])
            ? (float) $productCostArr[$index]
            : null;
        $shipmentCost = isset($shipmentCostArr[$index]) && is_numeric($shipmentCostArr[$index])
            ? (float) $shipmentCostArr[$index]
            : null;

        $totalUnitCost = null;
        if ($productCost !== null || $shipmentCost !== null) {
            $totalUnitCost = round(((float) ($productCost ?? 0)) + ((float) ($shipmentCost ?? 0)), 4);
        }

        $premiumAmount = isset($premiumAmountArr[$index]) && is_numeric($premiumAmountArr[$index])
            ? (float) $premiumAmountArr[$index]
            : null;
        $premiumPercentage = null;
        if (isset($premiumPctArr[$index])) {
            $rawPct = is_string($premiumPctArr[$index])
                ? trim(str_replace('%', '', $premiumPctArr[$index]))
                : $premiumPctArr[$index];
            if (is_numeric($rawPct)) {
                $premiumPercentage = (float) $rawPct;
            }
        }

        $hasPremium = ($premiumAmount !== null && $premiumAmount > 0)
            || ($premiumPercentage !== null && $premiumPercentage > 0);

        // calculated_unit_cost = actual_cost{N}
        $calculatedUnitCost = $queryDetail->{'actual_cost' . $tier} ?? null;
        if ($calculatedUnitCost === null || $calculatedUnitCost === '') {
            $calculatedUnitCost = $unitPriceArr[$index] ?? null;
        }

        // suggested_unit_cost = unit_cost{N} (sale/suggested), fallback unit_price{N}
        $suggestedUnitCost = $queryDetail->{'unit_cost' . $tier} ?? null;
        if ($suggestedUnitCost === null || $suggestedUnitCost === '') {
            $suggestedUnitCost = $unitPriceArr[$index]
                ?? ($this->decodeDetailNumericArray($queryDetail->old_suggested_price ?? null)[$index] ?? null);
        }

        $total = $queryDetail->{'price' . $tier}
            ?? $queryDetail->{'final_price' . $tier}
            ?? null;

        if (($total === null || $total === '') && is_numeric($suggestedUnitCost)) {
            $qtyArr = $this->decodeDetailNumericArray($queryDetail->{'sku_qty' . $tier} ?? $queryDetail->sku_qty ?? null);
            $tierQty = !empty($qtyArr) ? array_sum(array_map('floatval', $qtyArr)) : 0.0;
            if ($tierQty > 0) {
                $total = round(((float) $suggestedUnitCost) * $tierQty, 4);
            }
        }

        $weightArr = $this->decodeDetailNumericArray($queryDetail->single_unit_weight ?? null);
        $singleUnitWeight = $weightArr[$index] ?? ($weightArr[0] ?? $queryDetail->single_unit_weight);
        if (is_string($singleUnitWeight) && str_starts_with(trim($singleUnitWeight), '[')) {
            $decodedWeight = $this->decodeDetailNumericArray($singleUnitWeight);
            $singleUnitWeight = $decodedWeight[$index] ?? ($decodedWeight[0] ?? null);
        }

        return [
            'tier' => $tier,
            'single_unit_weight' => is_numeric($singleUnitWeight) ? (float) $singleUnitWeight : $singleUnitWeight,
            'shipment_cost' => $shipmentCost,
            'product_cost' => $productCost,
            'total_unit_cost' => $totalUnitCost,
            'has_premium' => $hasPremium,
            'premium_amount' => $premiumAmount,
            'premium_percentage' => $premiumPercentage,
            'calculated_unit_cost' => is_numeric($calculatedUnitCost) ? (float) $calculatedUnitCost : $calculatedUnitCost,
            'suggested_unit_cost' => is_numeric($suggestedUnitCost) ? (float) $suggestedUnitCost : $suggestedUnitCost,
            'total' => $total,
        ];
    }

    private function resolveSelectedDetailTier($queryDetail): int
    {
        $selected = $queryDetail->selected_tier ?? null;
        if (is_string($selected) && $selected !== '') {
            $decoded = json_decode($selected, true);
            if (is_array($decoded) && !empty($decoded)) {
                $selected = (int) reset($decoded);
            } elseif (is_numeric($selected)) {
                $selected = (int) $selected;
            }
        } elseif (is_array($selected) && !empty($selected)) {
            $selected = (int) reset($selected);
        } else {
            $selected = (int) ($queryDetail->estimate_tier ?? 0);
        }

        $selected = (int) $selected;
        if ($selected < 1 || $selected > 3) {
            $selected = 1;
        }

        return $selected;
    }

    private function decodeDetailNumericArray($value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        if ($value === null || $value === '') {
            return [];
        }
        if (is_numeric($value)) {
            return [(float) $value];
        }
        $decoded = json_decode((string) $value, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values($decoded);
    }

    /**
     * Get approval action buttons HTML
     */
    private function getApprovalActionButtons($approval, $userNames = [])
    {
        if ($approval->status == 0) {
            // $buttons = '<div class="dropdown">';
            // $buttons .= '<button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown" aria-expanded="false">';
            // $buttons .= 'Actions <span class="caret"></span>';
            $buttons = '<div class="bread-actions" style="display:flex;gap:10px;justify-content:end;">';

            if ($this->isChangeRequestApproval($approval)) {
                $qcrId = $this->quoteChangeRequestIdFromApproval($approval);
                if ($qcrId) {
                    $buttons .= '<a href="' . url('admin/quote-change-requests/' . $qcrId) . '?from=pending-approvals" title="View" class="btn btn-sm btn-default pull-right"><i class="voyager-eye"></i>  <span class="hidden-xs hidden-sm">View</span></a>';
                }
            } elseif ($this->isInvoiceAdjustmentApproval($approval)) {
                $adjId = $this->invoiceAdjustmentIdFromApproval($approval);
                if ($adjId) {
                    $buttons .= '<a href="' . url('admin/invoice-adjustments/' . $adjId) . '?from=pending-approvals" target="_blank" rel="noopener" title="View" class="btn btn-sm btn-default pull-right"><i class="voyager-eye"></i>  <span class="hidden-xs hidden-sm">View</span></a>';
                }
            } elseif ((string) $approval->status_name === 'Multiple Shipment Addresses') {
                $buttons .= '<a href="' . url('admin/pending-approvals/' . $approval->id . '/multiple-shipment-addresses') . '" title="View" class="btn btn-sm btn-primary pull-right"><i class="voyager-eye"></i>  <span class="hidden-xs hidden-sm">View</span></a>';
            } else {
                $canApprove = false;
                if ((int) ($approval->is_reprint_approval ?? 0) === 1) {
                    $canApprove = checkUserRoles('admin')
                        || (Auth::id() && (int) $approval->approver_user_id === (int) Auth::id());
                } else {
                    $approvalRoles = json_decode($approval->approval_sequence) ?? [];
                    $approvalRoles[] = "admin";
                    $canApprove = checkUserRoles(...$approvalRoles);
                }

                if ($canApprove) {
                    $buttons .= '<a data-id="' . $approval->id . '" data-status-name="' . e($approval->status_name) . '" title="Approve" class="btn btn-sm btn-success pull-right approveRequest" ><i class="voyager-check"></i>  <span class="hidden-xs hidden-sm">Approve</span></a>';
                }
                $buttons .= '<a data-id="' . $approval->id . '" data-status-name="' . e($approval->status_name) . '" title="Reject" data-req="reject" class="btn btn-sm btn-danger pull-right approveRequest"><i class="voyager-x"></i>  <span class="hidden-xs hidden-sm">Reject</span></a>';
            }

            $buttons .= '</div>';
            // $buttons .= '</div>';
        } else {
            $approvalIds = json_decode($approval->approved_by) ?? [];
            $approvedNames = array_values(array_filter(array_map(function ($id) use ($userNames) {
                return $userNames[$id] ?? '';
            }, $approvalIds)));

            if (empty($approvedNames) && $approval->actionBy) {
                $approvedNames[] = $approval->actionBy->name;
            }

            $actionAt = $approval->updated_at ? $approval->updated_at->format('Y-m-d H:i') : '';
            $actionLabel = $approval->status == 2 ? 'Approved' : 'Rejected';
            $namesHtml = implode(' → ', array_map('e', $approvedNames));

            $buttons = '<div style="text-align:right;line-height:1.4;">';
            if ($namesHtml) {
                $buttons .= '<div><strong>' . $namesHtml . '</strong></div>';
            }
            if ($actionAt) {
                $buttons .= '<small class="text-muted">' . $actionLabel . ' at ' . e($actionAt) . '</small>';
            }
            $buttons .= '</div>';
        }

        return $buttons;
    }

    /**
     * Get count for history badges (generic handler)
     * Handles multiple types: pending-approvals, invoice-discounts
     */
    public function getHistoryCount($type)
    {
        return abort(404);
    }
    /**
     * Get count for history badges (generic handler)
     * Handles multiple types: pending-approvals, invoice-discounts
     */
    public function getHistoryCountDublicateFn($type)
    {
        try {
            $count = 0;

            switch ($type) {
                case 'pending-approvals':
                    $count = getPendingApprovalsCount();
                    break;

                case 'invoice-discounts':
                    // Count pending invoice discounts (status = 0)
                    $count = DB::table('invoice_discounts')->where('status', 0)->count();
                    break;

                case 'invoice-adjustments':
                    $count = DB::table('invoice_adjustments')->where('status', 0)->count();
                    break;

                case 'pending-requests':
                    // Count pending requests awaiting action
                    $requests = DB::table('pending_requests');
                    if (checkUserRoles("dieline")) {
                        $requests = $requests->where("request_type", "product")->whereIn("status", [0]);
                    } elseif (checkUserRoles("supervisor")) {
                        $requests = $requests->where("status", 1);
                    } elseif (checkUserRoles("developer")) {
                        $requests = $requests->where("status", 6);
                    } elseif (checkUserRoles("admin")) {
                        $requests = $requests->whereIn("status", [1, 2, 6]);
                    } else {
                        $requests = $requests->where("status", 1000);
                    }
                    $count = $requests->count();
                    break;

                default:
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Invalid type specified',
                        'count' => 0
                    ], 400);
            }

            return response()->json([
                'status' => 'success',
                'count' => $count,
                'type' => $type
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'count' => 0
            ]);
        }
    }

    /**
     * Phone web view feed. Same visibility rules as the admin table, plain JSON cards.
     */
    public function mobileFeed(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->can('browse', new PendingApproval())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $request->session()->put('is_mobile_app', true);

        $status = $request->input('status', '0');
        $module = $request->input('module', 'all');
        $userIds = [];
        if (checkUserRoles('sale-head')) {
            $userIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
        }
        $userIds[] = $user->id;

        $query = PendingApproval::with([
            'user',
            'customer.representative_name',
            'actionBy',
            'invoice' => function ($q) {
                $q->withTrashed();
            },
            'orderModule.inv_detail.invoice_main' => function ($q) {
                $q->withTrashed();
            },
        ])->whereIn('module', array_keys(modulesForApprovals()))
            ->where('created_at', '>=', Carbon::now()->subDays(10)->startOfDay());

        if (in_array((string) $status, ['0', '1', '2'], true)) {
            $query->where('status', (int) $status);
        } else {
            $query->whereIn('status', [0, 1, 2]);
        }

        $userRoles = getUserRoles();
        if (!in_array('admin', $userRoles)) {
            $isSaleHead = checkUserRoles('sale-head');
            $isSales = checkUserRoles('sales');
            $isOnlySales = $isSales && !$isSaleHead;

            if (checkUserRoles('sales')) {
                $query->where(function ($q) use ($userIds, $user) {
                    $q->whereIn('user_id', $userIds);
                    $q->orWhere('approver_user_id', $user->id);
                });
            }
            if (!$isOnlySales) {
                $query->where('it_approval', 0)->where(function ($query) use ($userRoles, $user) {
                    foreach ($userRoles as $role) {
                        $query->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(approval_sequence, CONCAT('$[', IFNULL(current_step, 0), ']'))) = ?", [$role]);
                    }
                    $query->orWhere(function ($qcrQuery) use ($userRoles) {
                        $qcrQuery->whereIn('status_name', ['Quote Change Request', 'Invoice Change Request']);
                        $qcrQuery->where(function ($roleQuery) use ($userRoles) {
                            foreach ($userRoles as $role) {
                                $roleQuery->orWhere('approval_roles', 'like', '%' . $role . '%');
                            }
                        });
                    });
                    $query->orWhere(function ($reprintQuery) use ($user) {
                        $reprintQuery->where('is_reprint_approval', 1)
                            ->where('approver_user_id', $user->id);
                    });
                    $query->orWhere(function ($initiatorQuery) use ($user) {
                        $initiatorQuery->where('status_name', 'Invoice Adjustment')
                            ->where('user_id', $user->id);
                    });
                });
            }
        }

        $counts = (clone $query)
            ->select('module')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('module')
            ->pluck('total', 'module')
            ->toArray();
        $counts['all'] = array_sum($counts);

        if ($module && $module !== 'all') {
            $query->where('module', $module);
        }

        if ($request->filled('search')) {
            $searchValue = trim((string) $request->input('search'));
            $query->where(function ($q) use ($searchValue) {
                $q->where('module_ref_no', 'LIKE', "%{$searchValue}%")
                    ->orWhere('comments', 'LIKE', "%{$searchValue}%")
                    ->orWhere('status_name', 'LIKE', "%{$searchValue}%")
                    ->orWhere('module', 'LIKE', "%{$searchValue}%")
                    ->orWhereHas('user', function ($userQuery) use ($searchValue) {
                        $userQuery->where('name', 'LIKE', "%{$searchValue}%");
                    })
                    ->orWhereHas('customer', function ($customerQuery) use ($searchValue) {
                        $customerQuery->where('company_name', 'LIKE', "%{$searchValue}%")
                            ->orWhere('name', 'LIKE', "%{$searchValue}%");
                    });
            });
        }

        $filtered = (clone $query)->count();
        $start = max(0, (int) $request->input('start', 0));
        $length = min(50, max(1, (int) $request->input('length', 30)));

        $approvals = $query->orderBy('id', 'desc')->skip($start)->take($length)->get();

        $cards = [];
        foreach ($approvals as $approval) {
            $moduleMeta = @modulesForApprovals()[$approval->module];
            $needsReview = $this->isChangeRequestApproval($approval) || $this->isInvoiceAdjustmentApproval($approval);
            $viewUrl = null;
            if ($this->isChangeRequestApproval($approval)) {
                $qcrId = $this->quoteChangeRequestIdFromApproval($approval);
                if ($qcrId) {
                    $viewUrl = url('admin/quote-change-requests/' . $qcrId) . '?from=pending-approvals';
                }
            } elseif ($this->isInvoiceAdjustmentApproval($approval)) {
                $adjId = $this->invoiceAdjustmentIdFromApproval($approval);
                if ($adjId) {
                    $viewUrl = url('admin/invoice-adjustments/' . $adjId) . '?from=pending-approvals';
                }
            }

            $statusLabel = 'Pending';
            if ((int) $approval->status === 1) {
                $statusLabel = 'Rejected';
            } elseif ((int) $approval->status === 2) {
                $statusLabel = 'Approved';
            }

            $cards[] = [
                'id' => $approval->id,
                'module' => $approval->module,
                'module_name' => $moduleMeta['name'] ?? ucfirst((string) $approval->module),
                'module_color' => $moduleMeta['color'] ?? '#334155',
                'company' => $this->mobileCompanyLabel($approval->customer->company_name ?? ($approval->customer->name ?? 'N/A')),
                'ref' => $this->mobileReferenceText($approval),
                'request' => (string) $approval->status_name,
                'comments' => (string) ($approval->comments ?? ''),
                'requested_by' => $approval->user->name ?? 'N/A',
                'requested_at' => $approval->created_at ? $approval->created_at->format('d M Y, h:i A') : '',
                'status' => (int) $approval->status,
                'status_label' => $statusLabel,
                'can_approve' => (int) $approval->status === 0 && ($needsReview || $this->mobileUserCanApprove($approval)),
                'can_reject' => (int) $approval->status === 0,
                'changes' => $this->mobileApprovalChanges($approval),
            ];
        }

        $modules = [];
        foreach (modulesForApprovals() as $key => $meta) {
            $modules[] = [
                'key' => $key,
                'name' => $meta['name'],
                'color' => $meta['color'],
                'count' => (int) ($counts[$key] ?? 0),
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => $cards,
            'recordsFiltered' => $filtered,
            'counts' => $counts,
            'modules' => $modules,
            'has_more' => ($start + count($cards)) < $filtered,
        ]);
    }

    private function mobileApprovalChanges($approval): array
    {
        try {
            if ($this->isChangeRequestApproval($approval)) {
                $qcrId = $this->quoteChangeRequestIdFromApproval($approval);
                $changeRequest = $qcrId ? \App\Models\QuoteChangeRequest::find($qcrId) : null;
                if ($changeRequest) {
                    return app(\App\Http\Controllers\UsCustomers\QuoteChangeRequestController::class)
                        ->mobileChangeLines($changeRequest);
                }
            }
            if ($this->isInvoiceAdjustmentApproval($approval)) {
                return $this->mobileInvoiceAdjustmentChanges($approval);
            }
        } catch (\Throwable $e) {
            \Log::warning('Mobile approval changes failed: ' . $e->getMessage());
        }

        return [];
    }

    private function mobileInvoiceAdjustmentChanges($approval): array
    {
        $id = $this->invoiceAdjustmentIdFromApproval($approval);
        $adjustment = $id ? \App\InvoiceAdjustment::find($id) : null;
        if (!$adjustment) {
            return [];
        }
        $rows = [];
        foreach ($adjustment->lineItems() as $item) {
            $label = (int) ($item['adjustment_type'] ?? 0) === \App\InvoiceAdjustment::TYPE_DISCOUNT
                ? 'Discount'
                : 'Expedite shipment';
            $after = number_format((float) ($item['amount'] ?? 0), 2);
            if (!empty($item['comments'])) {
                $after .= ' — ' . $item['comments'];
            }
            $rows[] = ['label' => $label, 'before' => '', 'after' => $after];
        }
        if (!$rows) {
            return [];
        }

        return [[
            'title' => 'Adjustment',
            'kind' => 'updated',
            'rows' => $rows,
        ]];
    }

    private function mobileCompanyLabel($name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return 'N/A';
        }

        return mb_convert_case($name, MB_CASE_TITLE, 'UTF-8');
    }

    private function mobileReferenceText($approval): string
    {
        $html = str_ireplace(['<br>', '<br/>', '<br />'], ' ', $this->getReferenceNumberHTML($approval));
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html))));

        return $text !== '' ? $text : 'N/A';
    }

    private function mobileUserCanApprove($approval): bool
    {
        if ((int) $approval->status !== 0) {
            return false;
        }

        if ((int) ($approval->is_reprint_approval ?? 0) === 1) {
            return checkUserRoles('admin')
                || (Auth::id() && (int) $approval->approver_user_id === (int) Auth::id());
        }

        $approvalRoles = json_decode($approval->approval_sequence) ?? [];
        if (!is_array($approvalRoles)) {
            $approvalRoles = [];
        }
        $approvalRoles[] = 'admin';

        return checkUserRoles(...$approvalRoles);
    }
}
