<?php

namespace App\Http\Controllers;

use App\Referral;
use App\ReferralCommissionLog;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReferralCommissionLogController extends Controller
{
    public function index(Request $request){

        $referrals = Referral::all();
        $date = date("01/01/Y")." - ".date("d/m/Y");
        return view('vendor.voyager.referral-commission-logs.browse', compact('referrals',"date"));

    }

    /**
     * @return Builder<ReferralCommissionLog>
     */
    protected function commissionLogsFilteredQuery(Request $request): Builder
    {
        $dateRange = $request->input('date_range', date('01/01/Y') . ' - ' . date('d/m/Y'));
        $dateParts = explode(' - ', $dateRange);
        if (count($dateParts) < 2) {
            throw new \InvalidArgumentException('Invalid date range');
        }
        $startDate = date('Y-m-d H:i:s', strtotime($dateParts[0]));
        $endDate = date('Y-m-d H:i:s', strtotime($dateParts[1]));

        $query = ReferralCommissionLog::query()->whereBetween('created_at', [$startDate, $endDate]);
        $referralId = $request->input('referral_id');
        if ($referralId && $referralId !== 'all') {
            $query->where('referral_id', $referralId);
        }

        return $query;
    }

    public function getData(Request $request){
        try {

            $commissionLogs = $this->commissionLogsFilteredQuery($request)
                ->with('payment.invoice.customer')
                ->orderByDesc('created_at')
                ->get();
            $html = view('vendor.voyager.referral-commission-logs.table', compact('commissionLogs'))->render();
            return ["status" => "success", "html" => $html];
        }catch (\Exception $e) {
            return ["status" => "error", "message" => $e->getMessage()];
        }


    }

    public function exportCsv(Request $request): StreamedResponse
    {
        try {
            $logs = $this->commissionLogsFilteredQuery($request)
                ->with(['referral', 'payment.invoice.customer', 'payment.invoice.querymain'])
                ->orderByDesc('created_at')
                ->get();
        } catch (\InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        $filename = 'referral-commission-logs-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Referral',
                'Query',
                'Invoice',
                'Customer',
                'Invoice Amount',
                'Amount Received',
                'Commission',
                'Amount',
                'Created At',
            ]);
            foreach ($logs as $log) {
                $referralName = optional($log->referral)->name ?? '';
                $inv = optional(optional($log->payment)->invoice);
                $queryRef = '';
                $invRef = '';
                $customer = '';
                $invTotal = '';
                $amountReceived = '';
                $commissionPct = '';
                if ($inv && $inv->id) {
                    $queryRef = optional($inv->querymain)->order_ref ?? '';
                    $invRef = $inv->inv_ref ?? '';
                    $customer = optional($inv->customer)->company_name ?? '';
                    if ($inv->total !== null && $inv->total !== '') {
                        $invTotal = (float) $inv->total;
                    }
                }
                if ($log->payment && $log->payment->amount !== null && $log->payment->amount !== '') {
                    $amountReceived = (float) $log->payment->amount;
                }
                if ($log->commission !== null && $log->commission !== '') {
                    $commissionPct = (float) $log->commission;
                }
                $amount = $log->amount !== null ? (float) $log->amount : '';
                $createdAt = $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '';

                fputcsv($out, [
                    $referralName,
                    $queryRef,
                    $invRef,
                    $customer,
                    $invTotal,
                    $amountReceived,
                    $commissionPct,
                    $amount,
                    $createdAt,
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
