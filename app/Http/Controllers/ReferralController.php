<?php

namespace App\Http\Controllers;

use App\Referral;
use App\ReferralTransaction;
use App\ReferralCommissionLog;
use Illuminate\Http\Request;
use App\Verify;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use App\Exports\ReferralCommissionLogsExport;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReferralController extends Controller
{
    /**
     * Same date filtering as commission logs on referral read / AJAX (uses log `date`, not `created_at`).
     *
     * @return array{commissionLogs: \Illuminate\Support\Collection, startDate: string, endDate: string}
     */
    protected function getFilteredReferralCommissionLogsCollection(Referral $referral, Request $request): array
    {
        $commissionLogsQuery = $referral->commissionLogs()
            ->with([
                'referral',
                'payment.invoice.customer',
                'payment.invoice.querymain.quotation_detail',
            ]);

        $startDate = $request->start_date;
        $endDate = $request->end_date ?? date('Y-m-d');
        $minDate = '2025-08-24';

        $startDate = (strtotime((string) $startDate) > strtotime($minDate)) ? $startDate : $minDate;

        if ($startDate && $endDate) {
            $commissionLogsQuery->whereBetween('date', [
                $startDate . ' 00:00:00',
                $endDate . ' 23:59:59',
            ]);
        } elseif ($startDate) {
            $commissionLogsQuery->where('date', '>=', $startDate . ' 00:00:00');
        } elseif ($endDate) {
            $commissionLogsQuery->where('date', '<=', $endDate . ' 23:59:59');
        }

        $commissionLogs = $commissionLogsQuery->whereNull('deleted_at')->orderBy('date', 'asc')->get();

        return compact('commissionLogs', 'startDate', 'endDate');
    }

    /**
     * Opening ledger balance before the period start (matches commission logs UI).
     */
    protected function computeReferralBroughtForward(Referral $referral, string $startDate): float
    {
        if ($startDate === '') {
            return 0.0;
        }
        $baseQuery = $referral->commissionLogs()->whereNull('deleted_at');
        $beforeIn = (clone $baseQuery)->where('date', '<', $startDate . ' 00:00:00')->where('type', 'in')->sum('amount');
        $beforeOut = (clone $baseQuery)->where('date', '<', $startDate . ' 00:00:00')->where('type', 'out')->sum('amount');

        return (float) ($beforeIn - $beforeOut);
    }

    public function index(Request $request)
    {
        $referrals = Referral::with('commissionLogs')->orderBy("id", "desc")->get();

        // Minimum date for calculations
        $minDate = '2025-08-24 00:00:00';

        // Calculate totals and ledger for each referral
        $totalCommission = 0;
        $totalPayout = 0;
        $totalBalance = 0;

        foreach($referrals as $referral) {
            // Filter commission logs by minimum date
            $filteredLogs = $referral->commissionLogs->filter(function($log) use ($minDate) {
                $logDate = $log->date ?? $log->created_at;
                return strtotime($logDate) >= strtotime($minDate);
            });

            $ledger = 0;
            $commission = $filteredLogs->where('type', 'in')->sum('amount');
            $payout = $filteredLogs->where('type', 'out')->sum('amount');
            $balance = $commission - $payout;

            foreach($filteredLogs as $commissionLog) {
                if($commissionLog->type == 'out') {
                    $ledger -= $commissionLog->amount;
                } else {
                    $ledger += $commissionLog->amount;
                }
            }

            $referral->ledger = $ledger;
            $referral->commission = $commission;
            $referral->payout = $payout;
            $referral->balance = $balance;

            $totalCommission += $commission;
            $totalPayout += $payout;
            $totalBalance += $balance;
        }

        return view('vendor.voyager.referrals.browse', compact('referrals', 'totalCommission', 'totalPayout', 'totalBalance'));
    }
    public function create(Request $request)
    {
        return view('vendor.voyager.referrals.create-edit');
    }

    public function store(Request $request)
    {
        return $this->storeAndUpdate($request);
    }

    public function storeAndUpdate($request, $id = null)
    {
        $referral = Referral::find($id) ?? new Referral();
        $referral->fill($request->all())->save();
        return redirect(url("admin/referrals"))->with(["alert-type" => "success", "message" => "Referral Updated Successfully"]);
    }

    public function show(Request $request, $id)
    {
        $referral = Referral::with("commissionLogs")->find($id);

        // Get all commission logs including ledger transactions (type="out")
        $commissionLogs = $referral->commissionLogs()
            ->where(function ($q) {
                $q->whereHas("payment", function ($q) {
                    $q->whereHas("invoice", function ($q) {
                        $q->where("status", 2);
                    })->whereNull("deleted_at");
                })
                    ->orWhere('type', 'out');
            })
            ->with(['referral', 'payment.invoice.customer', 'payment.invoice.querymain'])
            ->whereNull("deleted_at")
            ->orderBy("id", "desc")
            ->get();

        // Calculate totals
        $totalCommission = $commissionLogs->where('type', '!=', 'out')->sum('amount');
        $transactions = $referral->transactions;
        $totalPayout = abs($commissionLogs->where('type', 'out')->where('transaction_type', 'payout')->sum('amount'));
        $remaining = $totalCommission - $totalPayout;

        return view('vendor.voyager.referrals.read', compact("referral", "commissionLogs", "remaining"));
    }

    public function edit(Request $request, $id)
    {
        $referral = Referral::find($id);
        return view('vendor.voyager.referrals.create-edit', compact("referral"));
    }


    public function update(Request $request, $id)
    {
        return $this->storeAndUpdate($request, $id);
    }

    public function getCommissionLogs(Request $request, $id)
    {
        try {
            $referral = Referral::find($id);
            if (!$referral) {
                return response()->json(["status" => "error", "message" => "Referral not found"], 404);
            }

            $filtered = $this->getFilteredReferralCommissionLogsCollection($referral, $request);
            $commissionLogs = $filtered['commissionLogs'];
            $startDate = $filtered['startDate'];
            $endDate = $filtered['endDate'];

            $broughtForward = $this->computeReferralBroughtForward($referral, (string) $startDate);

            // Period totals (in selected date range)
            $totalCommission = $commissionLogs->where('type', 'in')->sum('amount');
            $totalPayout = $commissionLogs->where('type', 'out')->sum('amount');
            $remainingInPeriod = $totalCommission - $totalPayout;
            $carriedForward = $broughtForward + $remainingInPeriod;

            // Month-wise brought forward / carried forward (all logs up to end_date for balance calc)
            $monthWise = [];
            if (!empty($startDate) && !empty($endDate)) {
                $allLogsForBalance = $referral->commissionLogs()
                    ->whereNull('deleted_at')
                    ->where('date', '<=', $endDate . ' 23:59:59')
                    ->orderBy('date')
                    ->get();
                $current = strtotime($startDate);
                $end = strtotime($endDate);
                while ($current <= $end) {
                    $monthStart = date('Y-m-01', $current);
                    $monthEnd = date('Y-m-t', $current);
                    $monthLabel = date('F Y', $current);
                    $cutoff = $monthStart . ' 00:00:00';
                    $monthEndCutoff = $monthEnd . ' 23:59:59';
                    $bf = $allLogsForBalance->filter(function ($log) use ($cutoff) {
                        return ($log->date ?? $log->created_at) < $cutoff;
                    });
                    $inMonth = $allLogsForBalance->filter(function ($log) use ($cutoff, $monthEndCutoff) {
                        $d = $log->date ?? $log->created_at;
                        return $d >= $cutoff && $d <= $monthEndCutoff;
                    });
                    $brought = $bf->where('type', 'in')->sum('amount') - $bf->where('type', 'out')->sum('amount');
                    $comm = $inMonth->where('type', 'in')->sum('amount');
                    $payout = $inMonth->where('type', 'out')->sum('amount');
                    $monthWise[] = [
                        'month_label' => $monthLabel,
                        'month_start' => $monthStart,
                        'brought_forward' => $brought,
                        'commission' => $comm,
                        'payout' => $payout,
                        'carried_forward' => $brought + $comm - $payout,
                    ];
                    $current = strtotime('+1 month', $current);
                }
            }

            // Company-wise (customers of referral): brought forward + commission in period per customer
            $companyWise = [];
            $logsInPeriod = $commissionLogs->where('type', 'in');
            $logsBeforeStart = $referral->commissionLogs()
                ->whereNull('deleted_at')
                ->where('type', 'in')
                ->where('date', '<', $startDate . ' 00:00:00')
                ->with(['payment.invoice.customer'])
                ->get();
            $customerIdsFromPeriod = $logsInPeriod->pluck('payment.invoice.customer_id')->filter()->unique();
            $customerIdsFromBefore = $logsBeforeStart->pluck('payment.invoice.customer_id')->filter()->unique();
            $customerIds = $customerIdsFromPeriod->merge($customerIdsFromBefore)->unique()->values();
            foreach ($customerIds as $cid) {
                $customer = $logsInPeriod->first(fn ($l) => (optional($l->payment)->invoice->customer_id ?? null) == $cid)->payment->invoice->customer
                    ?? $logsBeforeStart->first(fn ($l) => (optional($l->payment)->invoice->customer_id ?? null) == $cid)->payment->invoice->customer;
                $companyName = $customer->company_name ?? 'Unknown';
                $broughtC = $logsBeforeStart->filter(fn ($l) => (optional($l->payment)->invoice->customer_id ?? null) == $cid)->sum('amount');
                $commC = $logsInPeriod->filter(fn ($l) => (optional($l->payment)->invoice->customer_id ?? null) == $cid)->sum('amount');
                $companyWise[] = [
                    'customer_id' => $cid,
                    'company_name' => $companyName,
                    'brought_forward' => $broughtC,
                    'commission_in_period' => $commC,
                ];
            }
            usort($companyWise, fn ($a, $b) => strcasecmp($a['company_name'], $b['company_name']));

            $html = view('vendor.voyager.referral-commission-logs.table', compact(
                'commissionLogs', 'broughtForward', 'carriedForward', 'totalCommission', 'totalPayout', 'remainingInPeriod',
                'monthWise', 'companyWise', 'startDate', 'endDate'
            ))->render();

            return response()->json([
                "status" => "success",
                "html" => $html,
                "data" => [
                    "totalCommission" => $totalCommission,
                    "totalPayout" => $totalPayout,
                    "remainingAmount" => $remainingInPeriod,
                    "broughtForward" => $broughtForward,
                    "carriedForward" => $carriedForward,
                    "count" => $commissionLogs->count()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(["status" => "error", "message" => $e->getMessage()], 500);
        }
    }

    public function exportCommissionLogsCsv(Request $request, $id): BinaryFileResponse
    {
        $referral = Referral::find($id);
        if (!$referral) {
            abort(404, 'Referral not found');
        }

        $filtered = $this->getFilteredReferralCommissionLogsCollection($referral, $request);
        // Keep ledger chronological (same as on-screen commission logs).
        // Sorting by invoice pushed payouts to the end and broke running balances.
        $logs = $filtered['commissionLogs']->values();
        $startDate = $filtered['startDate'];
        $broughtForward = $this->computeReferralBroughtForward($referral, (string) $startDate);

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $referral->name ?? 'referral');
        $filename = 'referral-' . $referral->id . '-' . $safeName . '-commission-logs-' . date('Y-m-d-His') . '.xlsx';

        $referralLabel = $referral->name ?? '';
        $rows = [];

        $openingDebit = $broughtForward > 0 ? (float) $broughtForward : null;
        $openingCredit = $broughtForward < 0 ? abs((float) $broughtForward) : null;

        $rows[] = $this->buildReferralCommissionExportRow([
            'type' => 'Opening',
            'referral' => $referralLabel,
            'debit' => $this->excelNumber($openingDebit),
            'credit' => $this->excelNumber($openingCredit),
            'balance' => $this->excelNumber($broughtForward),
        ]);

        $runningLedger = (float) $broughtForward;
        $totalPaymentReceived = 0.0;
        $totalPaymentCommission = 0.0;
        $totalDebit = (float) ($openingDebit ?? 0);
        $totalCredit = (float) ($openingCredit ?? 0);

        foreach ($logs as $log) {
            $isPayout = $log->type === 'out';
            $amount = $log->amount !== null && $log->amount !== '' ? (float) $log->amount : 0.0;
            if ($isPayout) {
                $runningLedger -= $amount;
            } else {
                $runningLedger += $amount;
            }

            $figures = $isPayout
                ? $this->emptyCommissionLogFigures()
                : $this->commissionLogInvoiceFigures($log);

            $logDate = $log->date ?? $log->created_at;
            $debit = (!$isPayout && $log->amount !== null && $log->amount !== '') ? (float) $log->amount : null;
            $credit = ($isPayout && $log->amount !== null && $log->amount !== '') ? abs((float) $log->amount) : null;

            $paymentReceived = $this->excelNumber($figures['payment_received']);
            $percentage = ($figures['commission_pct'] !== '' && $figures['commission_pct'] !== null)
                ? $this->excelNumber($figures['commission_pct'])
                : '';
            $invoiceCommission = $this->excelNumber($figures['total_commission']);
            $paymentCommission = $isPayout ? '' : $this->excelNumber($figures['payment_commission']);
            $debitValue = $this->excelNumber($debit);
            $creditValue = $this->excelNumber($credit);

            if (is_numeric($paymentReceived)) {
                $totalPaymentReceived += (float) $paymentReceived;
            }
            if (is_numeric($paymentCommission)) {
                $totalPaymentCommission += (float) $paymentCommission;
            }
            if (is_numeric($debitValue)) {
                $totalDebit += (float) $debitValue;
            }
            if (is_numeric($creditValue)) {
                $totalCredit += (float) $creditValue;
            }

            $rows[] = $this->buildReferralCommissionExportRow([
                'date' => $logDate ? date('d M Y h:i A', strtotime((string) $logDate)) : '',
                'type' => $isPayout ? 'Payout' : 'Commission',
                'referral' => optional($log->referral)->name ?? $referralLabel,
                'customer' => $figures['customer'],
                'invoice' => $figures['invoice_ref'],
                'invoice_total' => $this->excelNumber($figures['invoice_total']),
                'net_invoice' => $this->excelNumber($figures['net_invoice']),
                'payment_received' => $paymentReceived,
                'percentage' => $percentage,
                'invoice_commission' => $invoiceCommission,
                'payment_commission' => $paymentCommission,
                'debit' => $debitValue,
                'credit' => $creditValue,
                'balance' => $this->excelNumber($runningLedger),
            ]);
        }

        $rows[] = $this->buildReferralCommissionExportRow([
            'type' => 'Closing',
            'balance' => $this->excelNumber($runningLedger),
        ]);

        $rows[] = $this->buildReferralCommissionExportRow([
            'type' => 'Total',
            'payment_received' => $this->excelNumber($totalPaymentReceived),
            'payment_commission' => $this->excelNumber($totalPaymentCommission),
            'debit' => $this->excelNumber($totalDebit),
            'credit' => $this->excelNumber($totalCredit),
            'balance' => $this->excelNumber($runningLedger),
        ]);

        return Excel::download(new ReferralCommissionLogsExport($rows), $filename);
    }



    
    public function exportCommissionLogsCsvOld(Request $request, $id): BinaryFileResponse
    {
        $referral = Referral::find($id);
        if (!$referral) {
            abort(404, 'Referral not found');
        }

        $filtered = $this->getFilteredReferralCommissionLogsCollection($referral, $request);
        $logs = $filtered['commissionLogs'];
        $startDate = $filtered['startDate'];
        $broughtForward = $this->computeReferralBroughtForward($referral, (string) $startDate);

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $referral->name ?? 'referral');
        $filename = 'referral-' . $referral->id . '-' . $safeName . '-commission-logs-' . date('Y-m-d-His') . '.xlsx';

        $referralLabel = $referral->name ?? '';
        $rows = [];

        $rows[] = [
            '',
            'Opening',
            $referralLabel,
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            $this->excelNumber($broughtForward),
        ];

        $runningLedger = (float) $broughtForward;
        foreach ($logs as $log) {
            $isPayout = $log->type === 'out';
            $amount = $log->amount !== null && $log->amount !== '' ? (float) $log->amount : 0.0;
            if ($isPayout) {
                $runningLedger -= $amount;
            } else {
                $runningLedger += $amount;
            }

            $figures = $isPayout
                ? $this->emptyCommissionLogFigures()
                : $this->commissionLogInvoiceFigures($log);

            $logDate = $log->date ?? $log->created_at;
            $debit = (!$isPayout && $log->amount !== null && $log->amount !== '') ? (float) $log->amount : null;
            $credit = ($isPayout && $log->amount !== null && $log->amount !== '') ? abs((float) $log->amount) : null;

            $rows[] = [
                $logDate ? date('d M Y h:i A', strtotime((string) $logDate)) : '',
                $isPayout ? 'Payout' : 'Commission',
                optional($log->referral)->name ?? $referralLabel,
                $figures['customer'],
                $figures['invoice_ref'],
                $figures['order_ref'],
                $this->excelNumber($figures['invoice_total']),
                $this->excelNumber($figures['net_invoice']),
                $this->excelNumber($figures['payment_received']),
                $this->excelNumber($figures['total_commission']),
                $isPayout ? '' : $this->excelNumber($figures['payment_commission']),
                $this->excelNumber($debit),
                $this->excelNumber($credit),
                $this->excelNumber($runningLedger),
            ];
        }

        $rows[] = [
            '',
            'Closing',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            $this->excelNumber($runningLedger),
        ];

        return Excel::download(new ReferralCommissionLogsExport($rows), $filename);
    }

    public function addReferralTransaction(Request $request, $id)
    {
        try {
            $referral = Referral::find($id);
            if (!$referral) {
                    return response()->json(["status" => "error", "message" => "Referral not found"], 404);
               }
            $amount = $request->amount;
            $transactionDate = $request->transaction_date ?? date('Y-m-d');

            if ($amount == 0) {
                    return response()->json(["status" => "error", "message" => "Amount Should be greater than 0"], 400);
                }

//                dd($referral,$referral->remaining_amount);
            $remaining = 10000000;
            if ($amount > $remaining) {
                    return response()->json(["status" => "error", "message" => "Payout Amount is greater than remaining"], 400);

                }
                $userName = Auth::user()->name;

            // Create commission log entry with type "out" (ledger transaction)
            $commissionLog = new ReferralCommissionLog();
            $commissionLog->referral_id = $referral->id;
            $commissionLog->amount = $amount; // Negative amount for out transactions
            $commissionLog->type = 'out';
            // $commissionLog->transaction_type = 'payout'; // Always payout for ledger transactions
            $commissionLog->proof = $request->proof;
            $commissionLog->description = $request->description;
            $commissionLog->date = $transactionDate;
            // Store user info in description if user_id field doesn't exist
            if (empty($commissionLog->description)) {
                $commissionLog->description = 'Payout by ' . $userName;
            } else {
                $commissionLog->description .= ' (By: ' . $userName . ')';
            }
            $commissionLog->save();

            // Refresh referral to get updated amounts
            $referral = $referral->fresh();

            return $this->getCommissionLogs($request, $referral->id);

        } catch (\Exception $e) {
                return response()->json(["status" => "error", "message" => $e->getMessage()], 500);

            }
    }

    public function destroyCommissionLog(Request $request, $id)
    {
        try {
            $commissionLog = ReferralCommissionLog::find($id);
            if (!$commissionLog) {
                return response()->json(["status" => "error", "message" => "Commission log not found"], 404);
            }
            // Only allow deletion of ledger transactions (type="out")
            if ($commissionLog->type != 'out') {
                return response()->json(["status" => "error", "message" => "Only ledger transactions can be deleted"], 403);
            }

            if (!checkUserRoles("admin")) {
                return response()->json(["status" => "error", "message" => "Access Denied"], 403);
            }
            $referralId = $commissionLog->referral_id;
            $commissionLog->delete();

            return $this->getCommissionLogs($request, $referralId);
        } catch (\Exception $e) {
            return response()->json(["status" => "error", "message" => $e->getMessage()], 500);
        }
    }

    protected function emptyCommissionLogFigures(): array
    {
        return [
            'invoice_ref' => '',
            'order_ref' => '',
            'customer' => '',
            'invoice_total' => null,
            'net_invoice' => null,
            'payment_received' => null,
            'commission_pct' => '',
            'total_commission' => null,
            'payment_commission' => null,
        ];
    }

    /**
     * Always emit the same columns as ReferralCommissionLogsExport headings.
     * Prevents Opening/Payout/Closing rows from shifting Debit/Credit/Balance.
     */
    protected function buildReferralCommissionExportRow(array $data): array
    {
        return [
            $data['date'] ?? '',
            $data['type'] ?? '',
            $data['referral'] ?? '',
            $data['customer'] ?? '',
            $data['invoice'] ?? '',
            $data['net_invoice'] ?? '',
            $data['invoice_commission'] ?? '',
            $data['invoice_total'] ?? '',
            $data['payment_received'] ?? '',
            $data['percentage'] ?? '',
            $data['payment_commission'] ?? '',
            $data['debit'] ?? '',
            $data['credit'] ?? '',
            $data['balance'] ?? '',
        ];
    }

    protected function commissionLogInvoiceFigures($log): array
    {
        $figures = $this->emptyCommissionLogFigures();
        $payment = optional($log->payment);
        $inv = optional($payment->invoice);

        if ($payment && $payment->amount !== null && $payment->amount !== '') {
            $figures['payment_received'] = (float) $payment->amount;
        }

        if ($log->amount !== null && $log->amount !== '') {
            $figures['payment_commission'] = (float) $log->amount;
        }

        if (!$inv || !$inv->id) {
            return $figures;
        }

        $figures['invoice_ref'] = (string) ($inv->inv_ref ?? '');
        $figures['order_ref'] = (string) (optional($inv->querymain)->order_ref ?? '');
        $figures['customer'] = (string) (optional($inv->customer)->company_name ?? '');

        // Match ledger UI: only fill money columns when invoice total exists.
        if ($inv->total === null || $inv->total === '') {
            return $figures;
        }

        $gross = (float) ($inv->sub_total ?? 0);
        $commissionAmount = (float) ($inv->commission_amount ?? 0);
        $netInvoice = $gross - $commissionAmount;
        $pct = $gross > 0 ?  round(($commissionAmount / $netInvoice) * 100,2) : 0;

        $figures['invoice_total'] = $gross;
        $figures['net_invoice'] = $netInvoice;
        $figures['commission_pct'] = $pct;
        $figures['total_commission'] = $commissionAmount;

        return $figures;
    }

    protected function csvNumber($value, int $decimals = 2): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (!is_numeric($value)) {
            return '';
        }

        return number_format((float) $value, $decimals, '.', '');
    }

    protected function excelNumber($value)
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (!is_numeric($value)) {
            return '';
        }

        return round((float) $value, 2);
    }

    protected function formatQuoteDetailsForCsv($details, float $commissionPct): string
    {
        if (!$details || (is_countable($details) && count($details) === 0)) {
            return '';
        }

        $lines = [];
        $index = 1;
        foreach ($details as $detail) {
            if (!$detail) {
                continue;
            }
            $qty = $this->queryDetailQty($detail->sku_qty1 ?? null);
            $unitWithout = (isset($detail->unit_cost1) && $detail->unit_cost1 !== null && $detail->unit_cost1 !== '')
                ? (float) $detail->unit_cost1
                : null;
            $referralUnits = $this->decodeTierList($detail->referral_unitprice ?? null);
            $referralUnit = isset($referralUnits[0]) && $referralUnits[0] > 0 ? (float) $referralUnits[0] : null;
            if ($referralUnit === null && $unitWithout !== null && $commissionPct > 0) {
                $referralUnit = $unitWithout * $commissionPct / 100;
            }
            $unitWith = (isset($detail->final_unit_price1) && $detail->final_unit_price1 !== null && $detail->final_unit_price1 !== '')
                ? (float) $detail->final_unit_price1
                : null;
            if ($unitWith === null && $unitWithout !== null && $referralUnit !== null) {
                $unitWith = $unitWithout + $referralUnit;
            }
            $lineTotal = (isset($detail->final_price1) && $detail->final_price1 !== null && $detail->final_price1 !== '')
                ? (float) $detail->final_price1
                : null;

            $job = trim((string) ($detail->job_name ?? '')) ?: ('Item ' . $index);
            $parts = [$index . ') ' . $job];
            if ($qty !== '') {
                $parts[] = 'Qty: ' . $qty;
            }
            if ($unitWithout !== null) {
                $parts[] = 'Unit without referral: ' . $this->csvNumber($unitWithout, 4);
            }
            if ($referralUnit !== null) {
                $parts[] = 'Referral: ' . $this->csvNumber($referralUnit, 4);
            }
            if ($unitWith !== null) {
                $parts[] = 'Unit with referral: ' . $this->csvNumber($unitWith, 4);
            }
            if ($lineTotal !== null) {
                $parts[] = 'Line total: ' . $this->csvNumber($lineTotal);
            }
            $lines[] = implode('  |  ', $parts);
            $index++;
        }

        return implode("\n", $lines);
    }

    protected function queryDetailQty($skuQty): string
    {
        if ($skuQty === null || $skuQty === '') {
            return '';
        }
        if (is_array($skuQty)) {
            $decoded = $skuQty;
        } else {
            $decoded = json_decode((string) $skuQty, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return (string) $skuQty;
            }
        }
        if (is_array($decoded)) {
            $sum = array_sum(array_map('floatval', $decoded));

            return $sum > 0 ? (string) $sum : (string) ($decoded[0] ?? '');
        }

        return (string) $skuQty;
    }

    protected function decodeTierList($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (is_array($value)) {
            $decoded = $value;
        } else {
            $decoded = json_decode((string) $value, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return is_numeric($value) ? [(float) $value] : [];
            }
        }
        if (!is_array($decoded)) {
            return is_numeric($value) ? [(float) $value] : [];
        }

        return array_values(array_map(function ($item) {
            return is_numeric($item) ? (float) $item : 0.0;
        }, $decoded));
    }
}
