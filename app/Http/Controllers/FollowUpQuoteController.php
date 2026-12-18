<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerOrderLastest;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FollowUpQuoteController extends Controller
{
    public function index()
    {
        return view('vendor.voyager.follow-up-quotes.index');
    }

    public function create()
    {
        abort(404);
    }

    public function store(Request $request)
    {
        abort(404);
    }

    public function show($id)
    {
        $quote = UsCustomerOrderLastest::findOrFail($id);

        return redirect()->to(url('admin/us-customer-order-latests/calculate_price/web/' . $quote->id . '/edit'));
    }

    public function edit($id)
    {
        abort(404);
    }

    public function update(Request $request, $id)
    {
        abort(404);
    }

    public function destroy($id)
    {
        abort(404);
    }

    public function getTableData(Request $request)
    {
        $minimumDate = date('Y-m-d 00:00:00', strtotime('-4 days'));
        $query = UsCustomerOrderLastest::query()
            ->with([
                'customer:id,company_name,name',
                'sale_represent:id,name,color',
                'quote_by_name:id,name',
            ])
            ->withSum('quotation_detail', 'final_price1')
            ->whereDoesntHave('activeInvoice')
            ->where('status_order', 4)
            ->whereNotNull('quote_date')
            ->where('quote_date', '<=', $minimumDate);

        $dateRange = $this->quoteDateRange($request);
        if ($dateRange) {
            $query->whereBetween('quote_date', $dateRange);
        }

        $search = trim((string) $request->input('search.value', $request->get('q', '')));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('ref_order_id', 'like', '%' . $search . '%')
                    ->orWhere('id', $search)
                    ->orWhereHas('customer', function ($c) use ($search) {
                        $c->where('company_name', 'like', '%' . $search . '%')
                            ->orWhere('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('sale_represent', function ($s) use ($search) {
                        $s->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $total = (clone $query)->count();

        $query->orderBy('quote_date');

        $start = max(0, (int) $request->get('start', 0));
        $length = (int) $request->get('length', 25);
        $length = $length > 0 ? min(100, $length) : 25;

        $now = Carbon::now();
        $rows = $query->skip($start)->take($length)->get()->map(function ($quote) use ($now) {
            $quoteDate = $quote->quote_date ? Carbon::parse($quote->quote_date) : null;
            $daysOld = $quoteDate ? $quoteDate->diffInDays($now) : 0;
            $sales = $quote->sale_represent;
            $icon = $sales ? $sales->profile_color_and_icon : null;

            return [
                'id' => $quote->id,
                'ref' => $quote->order_ref,
                'url' => url('admin/us-customer-order-latests/calculate_price/web/' . $quote->id . '/edit'),
                'customer' => optional($quote->customer)->company_name ?: optional($quote->customer)->name,
                'sales' => $sales->name ?? '',
                'sales_initials' => $icon['name'] ?? '',
                'sales_color' => $icon['color'] ?? '#64748b',
                'sales_full' => $icon['complete_name'] ?? ($sales->name ?? ''),
                'quote_total' => (float) ($quote->quotation_detail_sum_final_price1 ?? 0),
                'quote_total_display' => number_format((float) ($quote->quotation_detail_sum_final_price1 ?? 0), 2),
                'quote_date' => $quoteDate ? $quoteDate->format('Y-m-d') : '',
                'quote_date_display' => $quoteDate ? $quoteDate->format('d M Y') : '—',
                'days' => $daysOld,
                'quoted_by' => optional($quote->quote_by_name)->name,
            ];
        })->values();

        return response()->json([
            'draw' => (int) $request->get('draw', 1),
            'recordsTotal' => $total,
            'recordsFiltered' => $total,
            'data' => $rows,
        ]);
    }

    protected function quoteDateRange(Request $request): ?array
    {
        $ranges = array_diff_key(dateFilters(), array_flip(['last_5_days', 'last_10_days', 'last_15_days']));
        if ($request->get('date_mode') !== 'other' && $request->filled('year')) {
            $year = (int) $request->year;
            $month = $request->filled('month') ? (int) $request->month : 0;
            if ($month >= 1 && $month <= 12) {
                $from = Carbon::create($year, $month, 1)->startOfMonth();
                $to = $from->copy()->endOfMonth();

                return [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];
            }
            $from = Carbon::create($year, 1, 1)->startOfYear();
            $to = $from->copy()->endOfYear();

            return [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];
        }

        $date = $request->get('date_filter', 'this_month');
        if ($date === 'custom') {
            $fromDate = $request->get('from_date');
            $toDate = $request->get('to_date');
            if ($fromDate && $toDate) {
                $from = Carbon::parse($fromDate)->startOfDay();
                $to = Carbon::parse($toDate)->endOfDay();
                if ($to->lt($from)) {
                    $to = $from->copy()->endOfDay();
                }

                return [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];
            }

            return $ranges['this_month'] ?? null;
        }

        if (array_key_exists($date, $ranges)) {
            return $ranges[$date];
        }

        return $ranges['this_month'] ?? null;
    }
}
