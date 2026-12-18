<?php

namespace App\Http\Controllers;

use App\DesignerCommissionTarget;
use App\DesignerPdfLog;
use App\Exports\DesignerCommissionExport;
use App\Models\User;
use App\Pdf;
use Illuminate\Http\Request;
use App\Verify;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class DesignerReportController extends Controller
{

    public function index(Request $request)
    {
        if ($request->report == "all") {
            $designers = $this->getDesignerReportData();
            return view("vendor.voyager.designer-reports.designer-wise-report", compact('designers'));
        } else {
            $isAdmin = Auth::user() && Auth::user()->hasRole('admin');
            return view("vendor.voyager.designer-reports.browse", compact('isAdmin'));
        }
    }

    private function getDesignerReportData()
    {
        $users = User::whereHas("role", function ($q) {
            $q->where("name", "Designer");
        })
        ->whereHas("roles", function ($q) {
            $q->whereNotIn("name", ["dieline", "dieline_supervisor"]);
        })->get();

        $designers = [];

        foreach ($users as $user) {
            // Get all completed artworks for this designer
            $completedArtworks = Pdf::whereHas('designerPdfLogsAsc', function($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->where('status', 'complete');
            })->with(['customer', 'designerPdfLogsAsc' => function($q) use ($user) {
                $q->where('user_id', $user->id);
            }])->get();

            $designerData = [
                'id' => $user->id,
                'name' => $user->profile_color_and_icon["complete_name"] ?? $user->name,
                'total_time' => 0,
                'completed_artworks' => 0,
                'years' => []
            ];

            // Group artworks by year, month, and day
            foreach ($completedArtworks as $artwork) {

                    $lastCompleteLog = $artwork->designerPdfLogs->where("status", "complete")->sortByDesc('created_at')->first();
                
                $year = $lastCompleteLog->created_at->format('Y');
                $month = $lastCompleteLog->created_at->format('F Y');
                $day = $lastCompleteLog->created_at->format('F j, Y');

                
                // Calculate total time for this artwork
                $artworkTime = $this->calculateArtworkTime($artwork->designerPdfLogsAsc);
                $designerData['total_time'] += $artworkTime;
                $designerData['completed_artworks']++;

                // Initialize year if not exists
                if (!isset($designerData['years'][$year])) {
                    $designerData['years'][$year] = [
                        'name' => $year,
                        'total_time' => 0,
                        'completed_artworks' => 0,
                        'months' => []
                    ];
                }

                // Initialize month if not exists
                if (!isset($designerData['years'][$year]['months'][$month])) {
                    $designerData['years'][$year]['months'][$month] = [
                        'name' => $month,
                        'total_time' => 0,
                        'completed_artworks' => 0,
                        'days' => []
                    ];
                }

                // Initialize day if not exists
                if (!isset($designerData['years'][$year]['months'][$month]['days'][$day])) {
                    $designerData['years'][$year]['months'][$month]['days'][$day] = [
                        'name' => $day,
                        'total_time' => 0,
                        'completed_artworks' => 0,
                        'artworks' => []
                    ];
                }

                // Add artwork to day
                $designerData['years'][$year]['months'][$month]['days'][$day]['artworks'][] = [
                    'id' => $artwork->id,
                    'name' => $artwork->name ?? 'Untitled',
                    'customer' => $artwork->customer->company_name ?? 'Unknown Customer',
                    'status' => $this->getArtworkStatus($artwork->designerPdfLogs),
                    'time_tracked' => $artworkTime,
                    'preview' => $artwork->file ? '🖼️' : '📄'
                ];

                // Update time totals and completed artworks count
                $designerData['years'][$year]['months'][$month]['days'][$day]['total_time'] += $artworkTime;
                $designerData['years'][$year]['months'][$month]['days'][$day]['completed_artworks']++;
                $designerData['years'][$year]['months'][$month]['total_time'] += $artworkTime;
                $designerData['years'][$year]['months'][$month]['completed_artworks']++;
                $designerData['years'][$year]['total_time'] += $artworkTime;
                $designerData['years'][$year]['completed_artworks']++;
            }

            // Convert associative arrays to indexed arrays for easier iteration in Blade
            foreach ($designerData['years'] as $yearKey => $year) {
                foreach ($year['months'] as $monthKey => $month) {
                    foreach ($month['days'] as $dayKey => $day) {
                        $designerData['years'][$yearKey]['months'][$monthKey]['days'][$dayKey]['artworks'] = array_values($day['artworks']);
                    }
                    $designerData['years'][$yearKey]['months'][$monthKey]['days'] = array_values($month['days']);
                }
                $designerData['years'][$yearKey]['months'] = array_values($year['months']);
            }
            $designerData['years'] = array_values($designerData['years']);

            // Only add designers who have completed artworks
            if (count($designerData['years']) > 0) {
                $designers[] = $designerData;
            }
        }
        ddWithUserId(43, $designers);

        return $designers;
    }

    private function calculateArtworkTime($designerPdfLogs)
    {
        $totalSeconds = 0;
        $startTime = null;
        
        foreach ($designerPdfLogs as $log) {
            if (in_array($log->status, ['start', 'resume'])) {
                $startTime = $log->created_at;
            } elseif (in_array($log->status, ['hold', 'complete']) && $startTime) {
                $totalSeconds += $log->created_at->diffInSeconds($startTime);
                $startTime = null;
            }
        }
        
        return $totalSeconds / 3600;
    }

    private function getArtworkStatus($designerPdfLogs)
    {
        $lastLog = $designerPdfLogs->sortByDesc('created_at')->first();
        
        if (!$lastLog) return 'Unknown';
        
        switch ($lastLog->status) {
            case 'complete':
                return 'Completed';
            case 'start':
            case 'resume':
                return 'Active';
            case 'hold':
                return 'On Hold';
            default:
                return 'Pending';
        }
    }

    public function store(Request $request)
    {
        if ($request->input('report') === 'order_types') {
            return $this->orderTypeReport($request);
        }

        if ($request->input('report') === 'commission') {
            if (!Auth::user() || !Auth::user()->hasRole('admin')) {
                abort(403, 'Commission report is only available to admins.');
            }
            return $this->commissionReport($request);
        }

        if ($request->input('report') === 'targets') {
            if (!Auth::user() || !Auth::user()->hasRole('admin')) {
                abort(403, 'Designer targets report is only available to admins.');
            }
            return $this->designerTargetsReport($request);
        }

        if ($request->input('report') === 'save_targets') {
            if (!Auth::user() || !Auth::user()->hasRole('admin')) {
                abort(403, 'Saving designer targets is only available to admins.');
            }
            return $this->saveDesignerTargets($request);
        }

        $users = User::whereHas("role", function ($q) {
            $q->where("name", "Designer");
        })
            ->whereHas("roles", function ($q) {
                $q->whereNotIn("name", ["dieline", "dieline_supervisor"]);
            })->get();
        $designers = [];

        // Get period from request, default to 'daily'
        $period = $request->input('period', 'daily');
        
        // Get date range based on period
        $dateFilter = $this->getDateRangeByPeriod($period);

        foreach ($users as $user) {
            $designerLogs = DesignerPdfLog::where("user_id", $user->id);
            $lastActivity = (clone $designerLogs)->orderBy("created_at", "DESC")->first();
            $currentlyWorking = [];
            $lastActive = "Not Active Yet";
            if ($lastActivity) {
                if (in_array($lastActivity->status, ["start", "resume"])) {
                    $customer = $lastActivity->pdf->customer->company_name;
                    $jobName = $lastActivity->pdf->name;
                    $salesperson = $lastActivity->pdf->sale->name;
                    $startDate = $lastActivity->created_at->format("m-d-Y H:i:s");
                    $currentlyWorking = compact("customer", "jobName", "salesperson", "startDate");
                }
                $lastActive = $lastActivity->created_at->diffForHumans();
            }
            $tasks = (clone $designerLogs)->where("status", "complete")
                ->whereBetween("created_at", $dateFilter)
                ->get()
                ->countBy("pdf_id");
            $tasksCompleted = $tasks->count();
            $revisions = $tasks->values()->filter(function ($value) {
                return $value !== 1;
            })->toArray();
            $revisions = array_sum($revisions) - count($revisions);
            $logs = (clone $designerLogs)->whereBetween("created_at", $dateFilter)->pluck("status", "created_at")->toArray();
            $totalTime = round(calculateTimeOfDesignerPdfLogs($logs) / 3600, 2);
            $singleDesignerData = [
                "id" => $user->id,
                "name" => $user->profile_color_and_icon["complete_name"],
                "sub_name" => $user->sub_name,
                "initials" => $user->profile_color_and_icon["name"],
                "color" => $user->profile_color_and_icon["color"],
                "status" => $currentlyWorking ? "active" : "idle",
                "totalTime" => $totalTime,
                "tasksCompleted" => $tasksCompleted,
                "revisions" => $revisions,
                "lastActive" => $lastActive,
            ];
            $singleDesignerData = array_merge($singleDesignerData, $currentlyWorking);
            //            dd($singleDesignerData);
            $designers[] = $singleDesignerData;
        }
        return ['html' => view("vendor.voyager.designer-reports.report-card", compact('designers'))->render()];
    }

    public function create(Request $request)
    {
        return $this->index($request);
    }

    public function show(Request $request, $id)
    {
        return $this->index($request);
    }

    public function edit(Request $request, $id)
    {
        return $this->index($request);
    }

    private function designerUsers()
    {
        return User::whereHas("role", function ($q) {
            $q->where("name", "Designer");
        })
            ->whereHas("roles", function ($q) {
                $q->whereNotIn("name", ["dieline", "dieline_supervisor"]);
            })->get();
    }

    /**
     * Prefer saved Targets-tab name, then HR real_name, then login name.
     */
    private function designerDisplayName($user, $savedSettings = null)
    {
        if ($savedSettings) {
            $saved = $savedSettings->get($user->id);
            $custom = trim((string) ($saved->display_name ?? ''));
            if ($custom !== '') {
                return $custom;
            }
        }

        $realName = trim((string) ($user->real_name ?? ''));
        if ($realName !== '') {
            return $realName;
        }

        return $user->profile_color_and_icon['complete_name'] ?? $user->name;
    }

    private function isManagementDesigner($user)
    {
        $managementNames = [
            'tyson blake',
            'ace eli',
        ];
        $haystacks = array_filter([
            strtolower((string) ($user->name ?? '')),
            strtolower(trim((string) ($user->real_name ?? ''))),
        ]);

        foreach ($managementNames as $managementName) {
            foreach ($haystacks as $haystack) {
                if ($haystack !== '' && strpos($haystack, $managementName) !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Saved target settings keyed by user_id.
     */
    private function savedTargetSettings()
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('designer_commission_targets')) {
            return collect();
        }

        return DesignerCommissionTarget::query()->get()->keyBy('user_id');
    }

    /**
     * Resolve monthly target: saved value first, then special defaults, else 40.
     */
    private function resolveMonthlyTarget($user, $savedSettings)
    {
        $saved = $savedSettings->get($user->id);
        if ($saved && $saved->monthly_target !== null) {
            return (int) $saved->monthly_target;
        }

        $specialMonthlyTargets = [
            'hammad ameen' => 65,
            'shahzaib siddique' => 65,
        ];
        $haystacks = array_filter([
            strtolower((string) ($user->name ?? '')),
            strtolower(trim((string) ($user->real_name ?? ''))),
        ]);

        foreach ($specialMonthlyTargets as $specialName => $specialTarget) {
            foreach ($haystacks as $haystack) {
                if ($haystack !== '' && strpos($haystack, $specialName) !== false) {
                    return $specialTarget;
                }
            }
        }

        return 40;
    }

    private function saveDesignerTargets(Request $request)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('designer_commission_targets')) {
            return response()->json([
                'message' => 'Targets table is missing. Run migrations first (designer_commission_targets).',
            ], 500);
        }

        $targets = $request->input('targets', []);
        if (!is_array($targets)) {
            return response()->json(['message' => 'Invalid targets payload.'], 422);
        }

        $designers = $this->designerUsers()->keyBy('id');
        $saved = 0;

        foreach ($targets as $row) {
            $userId = (int) ($row['user_id'] ?? 0);
            $user = $designers->get($userId);
            if (!$user) {
                continue;
            }

            $displayName = trim((string) ($row['display_name'] ?? ''));
            $payload = [
                'display_name' => $displayName !== '' ? $displayName : null,
            ];

            if (!$this->isManagementDesigner($user)) {
                $payload['monthly_target'] = max(0, (int) ($row['monthly_target'] ?? 0));
            }

            DesignerCommissionTarget::updateOrCreate(
                ['user_id' => $userId],
                $payload
            );
            $saved++;
        }

        return [
            'message' => 'Targets saved successfully.',
            'saved' => $saved,
            'html' => $this->designerTargetsReport($request)['html'],
        ];
    }

    private function orderTypeReport(Request $request)
    {
        $orderTypes = ['Re Order', 'Scratch', 'Date Change', 'Design Proof'];
        $year = (int) $request->input('year', date('Y'));
        $month = $request->filled('month') ? (int) $request->month : null;

        $counts = $this->approvedOrderTypeCounts($year, $month);

        $rows = [];
        $totals = array_fill_keys($orderTypes, 0);
        $grandTotal = 0;

        foreach ($this->designerUsers() as $user) {
            $byType = array_fill_keys($orderTypes, 0);
            foreach ($counts->get($user->id, collect()) as $row) {
                if (isset($byType[$row->order_type])) {
                    $byType[$row->order_type] = (int) $row->total;
                    $totals[$row->order_type] += (int) $row->total;
                }
            }
            $rowTotal = array_sum($byType);
            $grandTotal += $rowTotal;
            $rows[] = [
                'id' => $user->id,
                'name' => $user->profile_color_and_icon['complete_name'] ?? $user->name,
                'counts' => $byType,
                'total' => $rowTotal,
            ];
        }

        return [
            'html' => view('vendor.voyager.designer-reports.order-type-table', compact(
                'rows',
                'orderTypes',
                'totals',
                'grandTotal'
            ))->render(),
        ];
    }

    /**
     * Approved design counts per designer grouped by order type
     * for the given year (and month when provided). When $productionOnly
     * is true only designs whose order was sent to production
     * (us_customer_order.new_status = 3) are counted and the order type
     * is taken from the production order itself.
     */
    private function approvedOrderTypeCounts($year, $month = null, $productionOnly = false)
    {
        $inner = Pdf::query()
            ->from('pdfs')
            ->where('pdfs.status', 1)
            ->whereNotNull('pdfs.approved_at')
            ->whereYear('pdfs.approved_at', $year)
            ->when($month, function ($q) use ($month) {
                $q->whereMonth('pdfs.approved_at', $month);
            })
            // Only active invoice details (matches the InvoiceDetail model's active scope)
            ->leftJoin('invoice_details', function ($join) {
                $join->on('invoice_details.pdf_id', '=', 'pdfs.id')
                    ->where('invoice_details.status', 1);
            })
            // Skip soft-deleted orders on both link paths
            ->leftJoin('us_customer_order as uco_detail', function ($join) {
                $join->on('uco_detail.invoice_detail_id', '=', 'invoice_details.id')
                    ->whereNull('uco_detail.deleted_at');
            })
            ->leftJoin('us_customer_order as uco_pdf', function ($join) {
                $join->on('uco_pdf.pdf_id', '=', 'pdfs.id')
                    ->whereNull('uco_pdf.deleted_at');
            })
            ->when($productionOnly, function ($q) {
                $q->where(function ($q) {
                    $q->where('uco_detail.new_status', 3)
                        ->orWhere('uco_pdf.new_status', 3);
                });
            })
            ->groupBy('pdfs.id', 'pdfs.designer_name')
            ->select(
                'pdfs.designer_name',
                $productionOnly
                    // Prefer the order type of the order that actually went to production
                    ? DB::raw('MAX(CASE WHEN uco_detail.new_status = 3 AND uco_detail.order_type IS NOT NULL THEN uco_detail.order_type WHEN uco_pdf.new_status = 3 AND uco_pdf.order_type IS NOT NULL THEN uco_pdf.order_type ELSE COALESCE(uco_detail.order_type, uco_pdf.order_type) END) as order_type')
                    : DB::raw('MAX(COALESCE(uco_detail.order_type, uco_pdf.order_type)) as order_type')
            );

        return DB::query()
            ->fromSub($inner, 'approved_pdfs')
            ->select('designer_name', 'order_type', DB::raw('COUNT(*) as total'))
            ->groupBy('designer_name', 'order_type')
            ->get()
            ->groupBy('designer_name');
    }

    /**
     * QC counts per user who performed the QC (pdfs.qc_approved_by),
     * filtered by qc_approved_at year/month. Used for management /
     * team-lead commission (PKR 200 per QC they completed).
     */
    private function qcApprovedCounts($year, $month = null)
    {
        return Pdf::query()
            ->from('pdfs')
            ->whereNotNull('pdfs.qc_approved_by')
            ->whereNotNull('pdfs.qc_approved_at')
            ->whereYear('pdfs.qc_approved_at', $year)
            ->when($month, function ($q) use ($month) {
                $q->whereMonth('pdfs.qc_approved_at', $month);
            })
            ->select('pdfs.qc_approved_by', DB::raw('COUNT(*) as total'))
            ->groupBy('pdfs.qc_approved_by')
            ->pluck('total', 'qc_approved_by');
    }

    /**
     * Excel export for designer commission, matching the Designing
     * Department commission sheet layout (Project / Creative / Team Leads).
     */
    public function exportCommission(Request $request)
    {
        if (!Auth::user() || !Auth::user()->hasRole('admin')) {
            abort(403, 'Commission export is only available to admins.');
        }

        $data = $this->buildCommissionData($request);
        $filename = 'Designer-Commission-' . str_replace(' ', '-', $data['periodLabel']) . '-' . date('Y-m-d-His') . '.xlsx';

        return Excel::download(
            new DesignerCommissionExport(
                $data['designerRows'],
                $data['teamLeadRows'],
                $data['title']
            ),
            $filename
        );
    }

    /**
     * Commission counts per designer as per the Designing Department
     * Commission Policy: scratch / new design orders count as 3 orders,
     * every other order type counts as a single order. Commission of
     * PKR 500 is paid for every order completed above the monthly target
     * (40 orders standard, 65 for Hammad Ameen & Shahzaib Siddique).
     * Members moved to management (Tyson Blake & Ace Eli) earn a flat
     * PKR 200 per order for QCs they personally completed.
     */
    private function commissionReport(Request $request)
    {
        $data = $this->buildCommissionData($request);

        return [
            'html' => view('vendor.voyager.designer-reports.commission-table', [
                'designerRows' => $data['designerRows'],
                'teamLeadRows' => $data['teamLeadRows'],
                'orderTypes' => $data['orderTypes'],
                'typeTotals' => $data['typeTotals'],
                'periodLabel' => $data['periodLabel'],
                'title' => $data['title'],
                'commissionRate' => $data['commissionRate'],
                'managementRate' => $data['managementRate'],
                'designerTotalCommission' => $data['designerTotalCommission'],
                'teamLeadTotalCommission' => $data['teamLeadTotalCommission'],
            ])->render(),
        ];
    }

    /**
     * Shared commission numbers for the on-screen report and Excel export.
     * Layout mirrors Designer Commission.xlsx:
     * Project = non-scratch orders, Creative = scratch × 3,
     * Balance = Total − Deduction, extra done = above target.
     * Team leads (management) are listed separately at PKR 200 per QC
     * they personally completed (pdfs.qc_approved_by).
     */
    private function buildCommissionData(Request $request)
    {
        $orderTypes = ['Re Order', 'Scratch', 'Date Change', 'Design Proof'];
        $commissionWeights = [
            'Re Order' => 1,
            'Scratch' => 3,
            'Date Change' => 1,
            'Design Proof' => 1,
        ];

        $commissionRate = 500;
        $managementRate = 200;

        $year = (int) $request->input('year', date('Y'));
        $month = $request->filled('month') ? (int) $request->month : null;
        $periodLabel = $month
            ? date('F Y', mktime(0, 0, 0, $month, 1, $year))
            : (string) $year;
        $title = ($month ? date('F', mktime(0, 0, 0, $month, 1, $year)) : $year) . ' Design Commission';

        $counts = $this->approvedOrderTypeCounts($year, $month);
        $qcCounts = $this->qcApprovedCounts($year, $month);
        $savedSettings = $this->savedTargetSettings();

        $designerRows = [];
        $teamLeadRows = [];
        $typeTotals = array_fill_keys($orderTypes, 0);

        foreach ($this->designerUsers() as $user) {
            $name = $this->designerDisplayName($user, $savedSettings);

            if ($this->isManagementDesigner($user)) {
                $project = (int) $qcCounts->get($user->id, 0);
                $teamLeadRows[] = [
                    'id' => $user->id,
                    'name' => $name,
                    'project' => $project,
                    'commission' => $project * $managementRate,
                    'rate' => $managementRate,
                ];
                continue;
            }

            $byType = array_fill_keys($orderTypes, 0);
            foreach ($counts->get($user->id, collect()) as $row) {
                if (isset($byType[$row->order_type])) {
                    $byType[$row->order_type] = (int) $row->total;
                    $typeTotals[$row->order_type] += (int) $row->total;
                }
            }

            $project = 0;
            foreach ($byType as $type => $count) {
                if ($type === 'Scratch') {
                    continue;
                }
                $project += $count;
            }
            $creative = ($byType['Scratch'] ?? 0) * $commissionWeights['Scratch'];
            $total = $project + $creative;
            $deduction = 0;
            $balance = $total - $deduction;

            $monthlyTarget = $this->resolveMonthlyTarget($user, $savedSettings);
            $target = $month ? $monthlyTarget : $monthlyTarget * 12;
            $extraDone = max(0, $balance - $target);
            $commission = $extraDone * $commissionRate;

            $designerRows[] = [
                'id' => $user->id,
                'name' => $name,
                'counts' => $byType,
                'project' => $project,
                'creative' => $creative,
                'total' => $total,
                'deduction' => $deduction,
                'balance' => $balance,
                'monthly_target' => $monthlyTarget,
                'target' => $target,
                'extra_done' => $extraDone,
                'commission' => $commission,
                'rate' => $commissionRate,
            ];
        }

        return [
            'designerRows' => $designerRows,
            'teamLeadRows' => $teamLeadRows,
            'orderTypes' => $orderTypes,
            'typeTotals' => $typeTotals,
            'periodLabel' => $periodLabel,
            'title' => $title,
            'commissionRate' => $commissionRate,
            'managementRate' => $managementRate,
            'designerTotalCommission' => (int) array_sum(array_column($designerRows, 'commission')),
            'teamLeadTotalCommission' => (int) array_sum(array_column($teamLeadRows, 'commission')),
        ];
    }

    /**
     * Designer-wise order targets. Monthly targets are editable and stored
     * in designer_commission_targets; the same values drive commission.
     */
    private function designerTargetsReport(Request $request)
    {
        $orderTypes = ['Re Order', 'Scratch', 'Date Change', 'Design Proof'];
        $commissionWeights = [
            'Re Order' => 1,
            'Scratch' => 3,
            'Date Change' => 1,
            'Design Proof' => 1,
        ];

        $year = (int) $request->input('year', date('Y'));
        $month = $request->filled('month') ? (int) $request->month : null;
        $periodLabel = $month ? date('F Y', mktime(0, 0, 0, $month, 1, $year)) : (string) $year;

        $counts = $this->approvedOrderTypeCounts($year, $month);
        $qcCounts = $this->qcApprovedCounts($year, $month);
        $savedSettings = $this->savedTargetSettings();

        $rows = [];
        $grandMonthlyTarget = 0;
        $grandTarget = 0;
        $grandOrders = 0;
        $grandAchieved = 0;
        $grandRemaining = 0;

        foreach ($this->designerUsers() as $user) {
            $name = $this->designerDisplayName($user, $savedSettings);
            $isManagement = $this->isManagementDesigner($user);

            if ($isManagement) {
                $rowTotal = (int) $qcCounts->get($user->id, 0);
                $achieved = $rowTotal;
                $monthlyTarget = null;
                $target = null;
                $remaining = null;
                $progress = null;
            } else {
                $byType = array_fill_keys($orderTypes, 0);
                foreach ($counts->get($user->id, collect()) as $row) {
                    if (isset($byType[$row->order_type])) {
                        $byType[$row->order_type] = (int) $row->total;
                    }
                }
                $rowTotal = array_sum($byType);

                $achieved = 0;
                foreach ($byType as $type => $count) {
                    $achieved += $count * $commissionWeights[$type];
                }
                $monthlyTarget = $this->resolveMonthlyTarget($user, $savedSettings);
                $target = $month ? $monthlyTarget : $monthlyTarget * 12;
                $remaining = max(0, $target - $achieved);
                $progress = $target > 0 ? min(100, (int) round($achieved / $target * 100)) : 0;

                $grandMonthlyTarget += $monthlyTarget;
                $grandTarget += $target;
                $grandRemaining += $remaining;
            }
            $grandOrders += $rowTotal;
            $grandAchieved += $achieved;

            $rows[] = [
                'id' => $user->id,
                'name' => $name,
                'alias' => $user->name,
                'is_management' => $isManagement,
                'monthly_target' => $monthlyTarget,
                'target' => $target,
                'total' => $rowTotal,
                'achieved' => $achieved,
                'remaining' => $remaining,
                'progress' => $progress,
            ];
        }

        return [
            'html' => view('vendor.voyager.designer-reports.targets-table', compact(
                'rows',
                'periodLabel',
                'grandMonthlyTarget',
                'grandTarget',
                'grandOrders',
                'grandAchieved',
                'grandRemaining'
            ))->render(),
        ];
    }

    /**
     * Get date range based on period (daily, monthly, yearly)
     */
    private function getDateRangeByPeriod($period)
    {
        $now = now();
        
        switch ($period) {
            case 'daily':
                return getOfficeHours('today');
                
            case 'monthly':
                return getOfficeHours('month');
                
            case 'yearly':
                // Start: First day of current year at 7 PM
                $yearStart = $now->copy()->startOfYear()->setTime(19, 0, 0);
                // End: First day of next year at 5 AM
                $yearEnd = $now->copy()->startOfYear()->addYear()->setTime(5, 0, 0);
                return [$yearStart, $yearEnd];
                
            default:
                return getOfficeHours('today');
        }
    }
    //
}
