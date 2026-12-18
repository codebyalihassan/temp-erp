<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\User;
use App\Models\CustomerReportCache;
use App\InvoicePaymentHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CustomerReportController extends Controller
{
    public function index()
    {
        $from_date = date('Y-01-01');
        $to_date = date('Y-m-d');
        $date_filter = 'current_year';
        $sale_rep_filter = 'all';
        $ecommerce_filter = 'all';
        $customers = [];
        $sale_reps = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        return view('vendor.voyager.customer_report.browse', compact('customers', 'from_date', 'to_date', 'date_filter', 'sale_rep_filter', 'ecommerce_filter', 'sale_reps'));
    }

    public function getBrowseData(Request $request)
    {
        $date_filter = $request->date_filter ?? 'current_year';
        $sale_rep_filter = $request->sale_rep_filter ?? 'all';
        $ecommerce_filter = $request->ecommerce_filter ?? 'all';
        $engagement_filter = $request->engagement_filter ?? 'all';
        $top_filter = $request->top_filter ?? 'all';

        // Engagement date range (default: last 2 months)
        $engagement_from_date = $request->engagement_from_date ?? Carbon::now()->subMonths(2)->startOfDay()->format('Y-m-d');
        $engagement_to_date = $request->engagement_to_date ?? Carbon::now()->format('Y-m-d');

        // Calculate date range based on filter
        $dateRange = $this->getDateRange($date_filter, $request->from_date, $request->to_date);
        $from_date = $dateRange['from_date'];
        $to_date = $dateRange['to_date'];

        $customers = $this->getCustomerReportData($from_date, $to_date, $sale_rep_filter, $ecommerce_filter, $engagement_from_date, $engagement_to_date);

        // All data (including engagement) comes from cache - NO real-time calculation
        // Only calculate total_revenue from 2023 if not already set (for progress bar)
        foreach ($customers as $customer) {
            if (!isset($customer->total_revenue)) {
                $customer->total_revenue = InvoicePaymentHead::where('customer_id', $customer->id)
                    ->where('date', '>=', '2023-01-01')
                    ->where('date', '<=', Carbon::now()->format('Y-m-d'))
                    ->sum('total_amount');
            }
        }

        // Calculate engagement counts from cached data
        $engagement_counts = [
            'all' => $customers->count(),
            'high' => $customers->filter(function ($customer) {
                return ($customer->engagement_text ?? 'Low') === 'High';
            })->count(),
            'medium' => $customers->filter(function ($customer) {
                return ($customer->engagement_text ?? 'Low') === 'Medium';
            })->count(),
            'low' => $customers->filter(function ($customer) {
                return ($customer->engagement_text ?? 'Low') === 'Low';
            })->count(),
            'new' => $customers->filter(function ($customer) {
                return ($customer->engagement_text ?? 'Low') === 'New';
            })->count(),
            'no' => $customers->filter(function ($customer) {
                return ($customer->engagement_text ?? 'No') === 'No';
            })->count()
        ];

        // Calculate ALL-TIME payment (from beginning till today - total_revenue)
        $alltime_payment = $customers->sum(function ($customer) {
            return floatval($customer->total_revenue ?? 0);
        });

        // Calculate engagement-wise payment breakdown (before filtering)
        $engagement_payments = [
            'high' => $customers->filter(function ($customer) {
                return ($customer->engagement_text ?? 'Low') === 'High';
            })->sum(function ($customer) {
                return floatval($customer->revenue ?? 0);
            }),
            'medium' => $customers->filter(function ($customer) {
                return ($customer->engagement_text ?? 'Low') === 'Medium';
            })->sum(function ($customer) {
                return floatval($customer->revenue ?? 0);
            }),
            'low' => $customers->filter(function ($customer) {
                return ($customer->engagement_text ?? 'Low') === 'Low';
            })->sum(function ($customer) {
                return floatval($customer->revenue ?? 0);
            }),
            'new' => $customers->filter(function ($customer) {
                return ($customer->engagement_text ?? 'Low') === 'New';
            })->sum(function ($customer) {
                return floatval($customer->revenue ?? 0);
            }),
            'no' => $customers->filter(function ($customer) {
                return ($customer->engagement_text ?? 'No') === 'No';
            })->sum(function ($customer) {
                return floatval($customer->revenue ?? 0);
            })
        ];

        // Payment breakdown for ALL customers (before engagement/top) — live payment queries
        $recurringCustomerIds = $customers->filter(function ($customer) {
            return !empty($customer->is_recurring);
        })->pluck('id')->all();

        $newCustomerIds = $customers->filter(function ($customer) {
            return empty($customer->is_recurring);
        })->pluck('id')->all();

        $recurring_payment = $this->sumCustomerPayments($recurringCustomerIds, $from_date, $to_date);
        $new_customer_payment = $this->sumCustomerPayments($newCustomerIds, $from_date, $to_date);
        $overall_payment = round($recurring_payment + $new_customer_payment, 2);
        $overall_revenue = $overall_payment;

        $recurring_customer_count = count($recurringCustomerIds);
        $new_customer_count = count($newCustomerIds);

        // Filter by engagement (using cached values)
        if ($engagement_filter !== 'all') {
            if ($engagement_filter === 'high') {
                // High = payment + quote
                $customers = $customers->filter(function ($customer) {
                    return ($customer->engagement_text ?? 'Low') === 'High';
                })->values();
            } elseif ($engagement_filter === 'medium') {
                // Medium = payment only
                $customers = $customers->filter(function ($customer) {
                    return ($customer->engagement_text ?? 'Low') === 'Medium';
                })->values();
            } elseif ($engagement_filter === 'low') {
                // Low = quote only
                $customers = $customers->filter(function ($customer) {
                    return ($customer->engagement_text ?? 'Low') === 'Low';
                })->values();
            } elseif ($engagement_filter === 'no') {
                // Low = quote only
                $customers = $customers->filter(function ($customer) {
                    return ($customer->engagement_text ?? 'No') === 'No';
                })->values();
            } elseif ($engagement_filter === 'new') {
                // New = zero business
                $customers = $customers->filter(function ($customer) {
                    return ($customer->engagement_text ?? 'Low') === 'New';
                })->values();
            }
        }

        // Apply Top N filter (sort by revenue descending and take top N)
        if ($top_filter !== 'all') {
            $topN = intval($top_filter);
            if ($topN > 0) {
                $customers = $customers->sortByDesc(function ($customer) {
                    return floatval($customer->revenue ?? 0);
                })->take($topN)->values();
            }
        } else {
            // Always sort by revenue descending (highest first)
            $customers = $customers->sortByDesc(function ($customer) {
                return floatval($customer->revenue ?? 0);
            })->values();
        }

        // Table totals for currently displayed customers (after engagement/top filter)
        $filteredCustomerIds = $customers->pluck('id')->all();
        $filtered_recurring_ids = $customers->filter(function ($customer) {
            return !empty($customer->is_recurring);
        })->pluck('id')->all();
        $filtered_new_ids = $customers->filter(function ($customer) {
            return empty($customer->is_recurring);
        })->pluck('id')->all();

        $filtered_payment = $this->sumCustomerPayments($filteredCustomerIds, $from_date, $to_date);
        $filtered_recurring_payment = $this->sumCustomerPayments($filtered_recurring_ids, $from_date, $to_date);
        $filtered_new_customer_payment = $this->sumCustomerPayments($filtered_new_ids, $from_date, $to_date);

        $filtered_recurring_customer_count = count($filtered_recurring_ids);
        $filtered_new_customer_count = count($filtered_new_ids);

        $filtered_total_orders = $customers->sum(function ($customer) {
            return intval($customer->total_orders ?? 0);
        });

        $filtered_total_quoted_products = $customers->sum(function ($customer) {
            return intval($customer->total_quoted_products ?? 0);
        });

        $filtered_alltime_revenue = $customers->sum(function ($customer) {
            return floatval($customer->total_revenue ?? 0);
        });

        // Load sales rep information for customers
        $customerIds = $customers->pluck('id')->toArray();
        $salesReps = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get()->keyBy('id');

        // Add sales rep info to customers
        foreach ($customers as $customer) {
            $saleRepId = $customer->sale_representative ?? null;
            if ($saleRepId && isset($salesReps[$saleRepId])) {
                $customer->sale_rep_id = $saleRepId;
                $customer->sale_rep_name = $salesReps[$saleRepId]->name ?? 'N/A';
            } else {
                $customer->sale_rep_id = null;
                $customer->sale_rep_name = 'No Sales Rep';
            }
        }

        $customersData = $customers->map(function ($customer) {
            $lastActivityTime = 'N/A';
            if ($customer->last_activity_time) {
                $lastActivityTime = Carbon::parse($customer->last_activity_time)->format('M d, Y H:i');
            }
            return [
                'id' => $customer->id,
                'company_name' => $customer->company_name ?? 'N/A',
                'revenue' => number_format($customer->revenue ?? 0, 2),
                'revenue_raw' => round(floatval($customer->revenue ?? 0), 2),
                'total_revenue' => number_format($customer->total_revenue ?? 0, 2),
                'engagement' => $customer->engagement ?? 'red',
                'engagement_text' => $customer->engagement_text ?? 'Low',
                'total_orders' => $customer->total_orders ?? 0,
                'is_recurring' => !empty($customer->is_recurring),
                'total_quoted_products' => $customer->total_quoted_products ?? 0,
                'last_activity_time' => $lastActivityTime,
                'last_order_date' => $customer->last_order_date ?? 'N/A',
                'sale_rep_id' => $customer->sale_rep_id ?? null,
                'sale_rep_name' => $customer->sale_rep_name ?? 'No Sales Rep'
            ];
        });

        // Group by sales rep if "all" is selected
        $grouped = false;
        $groupedCustomers = [];
        if ($sale_rep_filter === 'all') {
            $grouped = true;
            $groupedCustomers = $customersData->groupBy('sale_rep_name')->map(function ($group, $repName) {
                return [
                    'sale_rep_name' => $repName,
                    'sale_rep_id' => $group->first()['sale_rep_id'],
                    'customers' => $group->values()->all(),
                    'count' => $group->count()
                ];
            })->values()->all();
        }

        return response()->json([
            'success' => true,
            'customers' => $customersData,
            'grouped' => $grouped,
            'grouped_by_rep' => $groupedCustomers,
            'from_date' => $from_date,
            'to_date' => $to_date,
            'engagement_from_date' => $engagement_from_date,
            'engagement_to_date' => $engagement_to_date,
            'engagement_filter' => $engagement_filter,
            'sale_rep_filter' => $sale_rep_filter,
            'ecommerce_filter' => $ecommerce_filter,
            'top_filter' => $top_filter,
            'total_count' => $customers->count(),
            'engagement_counts' => $engagement_counts,
            // Payment summaries
            'overall_payment' => number_format($overall_payment, 2),
            'overall_revenue' => number_format($overall_revenue, 2),
            'filtered_payment' => number_format($filtered_payment, 2),
            'overall_payment_raw' => round($overall_payment, 2),
            'overall_revenue_raw' => $overall_revenue,
            'filtered_payment_raw' => $filtered_payment,
            'alltime_payment' => number_format($alltime_payment, 2),
            'filtered_total_orders' => $filtered_total_orders,
            'filtered_total_quoted_products' => $filtered_total_quoted_products,
            'filtered_alltime_revenue' => number_format($filtered_alltime_revenue, 2),
            'recurring_payment' => number_format($recurring_payment, 2),
            'new_customer_payment' => number_format($new_customer_payment, 2),
            'recurring_payment_raw' => $recurring_payment,
            'new_customer_payment_raw' => $new_customer_payment,
            'filtered_recurring_payment' => number_format($filtered_recurring_payment, 2),
            'filtered_new_customer_payment' => number_format($filtered_new_customer_payment, 2),
            'filtered_recurring_payment_raw' => $filtered_recurring_payment,
            'filtered_new_customer_payment_raw' => $filtered_new_customer_payment,
            'filtered_recurring_customer_count' => $filtered_recurring_customer_count,
            'filtered_new_customer_count' => $filtered_new_customer_count,
            'recurring_customer_count' => $recurring_customer_count,
            'new_customer_count' => $new_customer_count,
            'engagement_payments' => [
                'high' => number_format($engagement_payments['high'], 2),
                'medium' => number_format($engagement_payments['medium'], 2),
                'low' => number_format($engagement_payments['low'], 2),
                'new' => number_format($engagement_payments['new'], 2),
                'no' => number_format($engagement_payments['no'], 2)
            ]
        ]);
    }

    private function getLiveRevenueByCustomer(array $customerIds, $from_date, $to_date)
    {
        if (empty($customerIds)) {
            return collect();
        }

        return InvoicePaymentHead::whereIn('customer_id', $customerIds)
            ->whereNull('deleted_at')
            ->whereDate('date', '>=', $from_date)
            ->whereDate('date', '<=', $to_date)
            ->groupBy('customer_id')
            ->select('customer_id', DB::raw('SUM(total_amount) as revenue'))
            ->pluck('revenue', 'customer_id');
    }

    private function sumCustomerPayments(array $customerIds, $from_date, $to_date)
    {
        if (empty($customerIds)) {
            return 0.0;
        }

        return round((float) InvoicePaymentHead::whereIn('customer_id', $customerIds)
            ->whereNull('deleted_at')
            ->whereDate('date', '>=', $from_date)
            ->whereDate('date', '<=', $to_date)
            ->sum('total_amount'), 2);
    }

    private function getDateRange($date_filter, $custom_from = null, $custom_to = null)
    {
        $now = Carbon::now();

        switch ($date_filter) {
            case 'last_year':
                return [
                    'from_date' => $now->copy()->subYear()->startOfYear()->format('Y-m-d'),
                    'to_date' => $now->copy()->subYear()->endOfYear()->format('Y-m-d')
                ];

            case 'current_year':
                return [
                    'from_date' => $now->copy()->startOfYear()->format('Y-m-d'),
                    'to_date' => $now->format('Y-m-d')
                ];

            case 'last_3_months':
                return [
                    'from_date' => $now->copy()->subMonths(3)->startOfMonth()->format('Y-m-d'),
                    'to_date' => $now->format('Y-m-d')
                ];

            case 'last_6_months':
                return [
                    'from_date' => $now->copy()->subMonths(6)->startOfMonth()->format('Y-m-d'),
                    'to_date' => $now->format('Y-m-d')
                ];

            case 'custom_range':
                return [
                    'from_date' => $custom_from ?? $now->copy()->startOfYear()->format('Y-m-d'),
                    'to_date' => $custom_to ?? $now->format('Y-m-d')
                ];

            default:
                return [
                    'from_date' => $now->copy()->startOfYear()->format('Y-m-d'),
                    'to_date' => $now->format('Y-m-d')
                ];
        }
    }

    private function getCustomerReportData($from_date, $to_date, $sale_rep_filter, $ecommerce_filter = 'all', $engagement_from_date = null, $engagement_to_date = null)
    {
        // Base query for customers
        $query = Customer::query();

        // Filter by sales rep - handle special cases
        if ($sale_rep_filter == 'all_sales_team') {
            // All Sales Team = customers assigned to users with role 'sales' but NOT 'e_com_user'
            $salesTeamIds = User::whereHas('role', function ($q) {
                $q->where('name', 'sales');
            })->whereDoesntHave('roles', function ($q) {
                $q->where('name', 'e_com_user');
            })->pluck('id')->toArray();

            if (count($salesTeamIds) > 0) {
                $query->whereIn('sale_representative', $salesTeamIds);
            } else {
                // If no sales team found, return empty result
                $query->where('id', 0);
            }
        } elseif ($sale_rep_filter == 'ecommerce') {
            // Ecommerce = customers assigned to users with role 'e_com_user'
            $ecommerceUserIds = User::whereHas('roles', function ($q) {
                $q->where('name', 'e_com_user');
            })->pluck('id')->toArray();

            if (count($ecommerceUserIds) > 0) {
                $query->whereIn('sale_representative', $ecommerceUserIds);
            } else {
                // If no ecommerce users found, return empty result
                $query->where('id', 0);
            }
        } elseif ($sale_rep_filter == 'usa_sale_agent') {
            // USA Sale Agent = customers assigned to users with role 'usa-sale-agent'
            $usaSaleAgentIds = User::whereHas('roles', function ($q) {
                $q->where('name', 'usa-sale-agent');
            })->pluck('id')->toArray();

            if (count($usaSaleAgentIds) > 0) {
                $query->whereIn('sale_representative', $usaSaleAgentIds);
            } else {
                // If no USA sale agents found, return empty result
                $query->where('id', 0);
            }
        } elseif ($sale_rep_filter != 'all') {
            // Specific sales rep filter
            $query->where('sale_representative', $sale_rep_filter);
        }

        // Filter by ecommerce status (keep for backward compatibility if still used)
        if ($ecommerce_filter == 'ecommerce') {
            $query->where(function ($q) {
                $q->where('zoho_lead_source', 'Ecommerce')
                    ->orWhere('zoho_tags', 'like', '%e-commerce%')
                    ->orWhere('zoho_tags', 'like', '%"e-commerce"%');
            });
        } elseif ($ecommerce_filter == 'not_ecommerce') {
            $query->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->whereNull('zoho_lead_source')
                        ->orWhere('zoho_lead_source', '!=', 'Ecommerce');
                })
                    ->where(function ($q3) {
                        $q3->whereNull('zoho_tags')
                            ->orWhere(function ($q4) {
                                $q4->where('zoho_tags', 'not like', '%e-commerce%')
                                    ->where('zoho_tags', 'not like', '%"e-commerce"%');
                            });
                    });
            });
        }

        $customers = $query->get();

        // Get customer IDs
        $customerIds = $customers->pluck('id')->toArray();

        // Load DATE-WISE cached data and AGGREGATE for the date range
        // Each date has its own record, SUM them for the requested range
        $cachedData = CustomerReportCache::whereIn('customer_id', $customerIds)
            ->whereBetween('report_date', [$from_date, $to_date])
            ->select(
                'customer_id',
                DB::raw('SUM(revenue) as total_revenue_range'),
                DB::raw('SUM(sales) as total_sales'),
                DB::raw('SUM(total_orders) as total_orders'),
                DB::raw('SUM(total_quoted_products) as total_quoted_products'),
                DB::raw('MAX(has_payment) as has_payment'),
                DB::raw('MAX(has_quote) as has_quote')
            )
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        // For engagement, use provided date range or default to last 2 months
        $eng_from = $engagement_from_date ?? Carbon::now()->subMonths(2)->startOfDay()->format('Y-m-d');
        $eng_to = $engagement_to_date ?? Carbon::now()->format('Y-m-d');

        $engagementData = CustomerReportCache::whereIn('customer_id', $customerIds)
            ->whereBetween('report_date', [$eng_from, $eng_to])
            ->select(
                'customer_id',
                DB::raw('MAX(has_payment) as has_payment_2m'),
                DB::raw('MAX(has_quote) as has_quote_2m')
            )
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        // Total revenue from 2023 for progress bar
        $today = Carbon::now()->format('Y-m-d');
        $totalRevenueData = CustomerReportCache::whereIn('customer_id', $customerIds)
            ->where('report_date', '>=', '2023-01-01')
            ->where('report_date', '<=', $today)
            ->select(
                'customer_id',
                DB::raw('SUM(revenue) as total_revenue_from_2023')
            )
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        // Customers with production orders before the selected period = recurring
        $priorOrderCustomerIds = UsCustomerOrder::whereIn('customer_id', $customerIds)
            ->whereNull('deleted_at')
            ->where('new_status', 3)
            ->where(function ($q) use ($from_date) {
                $q->where('created_at', '<', $from_date . ' 00:00:00')
                    ->orWhere(function ($q2) use ($from_date) {
                        $q2->whereNotNull('job_date')
                            ->whereDate('job_date', '<', $from_date);
                    });
            })
            ->distinct()
            ->pluck('customer_id')
            ->flip();

        // Live period payment per customer (matches invoice payment reports)
        $liveRevenueByCustomer = $this->getLiveRevenueByCustomer($customerIds, $from_date, $to_date);

        // Latest order date per customer (same source as the summary Last Order Date)
        $lastOrderDates = collect();
        if (!empty($customerIds)) {
            $lastOrderDates = UsCustomerOrder::whereIn('customer_id', $customerIds)
                ->select('customer_id', DB::raw('MAX(created_at) as last_order_at'))
                ->groupBy('customer_id')
                ->pluck('last_order_at', 'customer_id');
        }

        // Merge cached data with customers
        foreach ($customers as $customer) {
            if (isset($cachedData[$customer->id])) {
                $cache = $cachedData[$customer->id];
                $customer->total_orders = $cache->total_orders ?? 0;
                $customer->total_quoted_products = $cache->total_quoted_products ?? 0;
            } else {
                $customer->total_orders = 0;
                $customer->total_quoted_products = 0;
            }

            $customer->revenue = round((float) ($liveRevenueByCustomer[$customer->id] ?? 0), 2);

            // Calculate engagement from last 2 months data
            $has_payment = false;
            $has_quote = false;
            if (isset($engagementData[$customer->id])) {
                $has_payment = $engagementData[$customer->id]->has_payment_2m > 0;
                $has_quote = $engagementData[$customer->id]->has_quote_2m > 0;
            }

            // Total revenue from 2023 for progress bar
            if (isset($totalRevenueData[$customer->id])) {
                $customer->total_revenue = $totalRevenueData[$customer->id]->total_revenue_from_2023 ?? 0;
            } else {
                $customer->total_revenue = 0;
            }

            $customer->is_recurring = isset($priorOrderCustomerIds[$customer->id]);

            $lastOrderAt = $lastOrderDates[$customer->id] ?? null;
            $customer->last_order_date = $lastOrderAt
                ? Carbon::parse($lastOrderAt)->format('M d, Y')
                : 'N/A';

            // Calculate overall business
            $overall_business = floatval($customer->total_revenue) + intval($customer->total_orders) + intval($customer->total_quoted_products);

            // Engagement logic
            if ($has_payment && $has_quote) {
                $customer->engagement = 'green';
                $customer->engagement_text = 'High';
            } elseif ($has_payment && !$has_quote) {
                $customer->engagement = 'orange';
                $customer->engagement_text = 'Medium';
            } elseif (!$has_payment && $has_quote) {
                $customer->engagement = 'red';
                $customer->engagement_text = 'Low';
            } else {
                if ($overall_business == 0) {
                    $customer->engagement = 'blue';
                    $customer->engagement_text = 'New';
                } else {
                    $customer->engagement = 'red';
                    $customer->engagement_text = 'No';
                }
            }
        }

        return $customers;
    }

    public function summary($id, Request $request)
    {
        $customer = Customer::findOrFail($id);

        $date_filter = $request->date_filter ?? 'current_year';
        $sale_rep_filter = $request->sale_rep_filter ?? 'all';
        $top_filter = $request->top_filter ?? 'all';

        // Calculate date range based on filter
        $dateRange = $this->getDateRange($date_filter, $request->from_date, $request->to_date);
        $from_date = $dateRange['from_date'];
        $to_date = $dateRange['to_date'];

        // Summary always uses direct queries (bypass cache)
        // Revenue - Total payments received in date range from InvoicePaymentHead
        $revenue = InvoicePaymentHead::where('customer_id', $customer->id)
            ->whereBetween('date', [$from_date, $to_date])
            ->sum('total_amount');

        // Sales - Invoices total where payment is applied (from InvoicePaymentHead paymentDetails)
        $paymentHeadIds = InvoicePaymentHead::where('customer_id', $customer->id)
            ->whereBetween('date', [$from_date, $to_date])
            ->pluck('id');

        $invoiceIds = UsCustomerAccountPaymentStatusDetail::whereIn('payment_head_id', $paymentHeadIds)
            ->distinct()
            ->pluck('invoice_id');

        $sales = Invoice::whereIn('id', $invoiceIds)->where('status', 2)
            ->sum('total');

        // Number of quoted products
        $quote_ids = UsCustomerOrderLastest::where('customer_id', $customer->id)
            ->whereIn('status_order', [4, 5])
            ->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59'])
            ->pluck('id');

        $number_of_quoted_products = 0;
        if ($quote_ids->count() > 0) {
            $number_of_quoted_products = DB::table('us_customer_order_latest_details')
                ->whereIn('us_customer_order_id', $quote_ids)
                ->count();
        }

        // Number of orders
        $number_of_orders = UsCustomerOrder::where('customer_id', $customer->id)
            ->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59'])
            ->count();

        // Last order date
        $last_order = UsCustomerOrder::where('customer_id', $customer->id)
            ->orderBy('created_at', 'desc')
            ->first();
        $last_order_date = $last_order ? $last_order->created_at->format('m-d-Y') : 'N/A';
        $last_activity_date = $customer->last_activity_time
            ? Carbon::parse($customer->last_activity_time)->format('m-d-Y')
            : 'N/A';
        // Customer Engagement - Use engagement date range if provided, otherwise default to last 2 months
        $engagement_from_date = $request->engagement_from_date ?? Carbon::now()->subMonths(2)->format('Y-m-d');
        $engagement_to_date = $request->engagement_to_date ?? Carbon::now()->format('Y-m-d');

        $has_payment = InvoicePaymentHead::where('customer_id', $customer->id)
            ->where('date', '>=', $engagement_from_date)
            ->where('date', '<=', $engagement_to_date)
            ->exists();

        $has_quote = UsCustomerOrderLastest::where('customer_id', $customer->id)
            ->whereIn('status_order', [4, 5])
            ->where('created_at', '>=', $engagement_from_date . ' 00:00:00')
            ->where('created_at', '<=', $engagement_to_date . ' 23:59:59')
            ->exists();

        // Check overall business (revenue, orders, quoted products) in filtered date range
        $revenue_amount = floatval($revenue ?? 0);
        $total_orders_count = intval($number_of_orders ?? 0);
        $total_quoted_count = intval($number_of_quoted_products ?? 0);
        $overall_business_zero = ($revenue_amount == 0 && $total_orders_count == 0 && $total_quoted_count == 0);

        // New engagement logic:
        // High: payment + quote
        // Medium: payment only (not quote)
        // Low: quote only (not payment)
        // New: no payment AND no quote AND overall business is 0
        if ($has_payment && $has_quote) {
            $engagement_text = 'High';
        } elseif ($has_payment && !$has_quote) {
            $engagement_text = 'Medium';
        } elseif (!$has_payment && $has_quote) {
            $engagement_text = 'Low';
        } else {
            // No payment and no quote
            if ($overall_business_zero) {
                $engagement_text = 'New';
            } else {
                // Has business but no recent payment/quote
                $engagement_text = 'Low';
            }
        }

        // Month-wise breakdown
        $monthly_data = $this->getMonthlyBreakdown($customer->id, $from_date, $to_date);

        // All invoices with quote and order form data (filtered by date range)
        $last_invoices = Invoice::where('customer_id', $customer->id)
            ->where('invoice_type', 0)
            ->where('status', 2)
            ->whereBetween('date', [$from_date, $to_date])
            ->with(['querymain.order_Detail', 'invoiceDetail'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        // Get order forms for each invoice and calculate price color
        foreach ($last_invoices as $invoice) {
            // Quote No from po_num (UsCustomerOrderLastest)
            if ($invoice->po_num && $invoice->querymain) {
                $invoice->quote_no = $invoice->querymain->order_ref;
                $invoice->quote_id = $invoice->querymain->id;
                $tier=$invoice->invoiceDetail->first()->selectedtier ?? 1;

                // Calculate price color from the quote
                $quote = $invoice->querymain;
                if ($quote && $quote->order_Detail) {
                    $totalCalculated = 0;
                    $totalSuggested = 0;
                    $count = 0;

                    foreach ($quote->order_Detail as $detail) {
                        $actual_cost_field = 'actual_cost' . $tier;
                        $unit_cost_field = 'unit_cost' . $tier;
                        $qty_field = 'sku_qty' . $tier;
                        // Get calculated price (actual_cost - average of tier 1, 2, 3)
                        $calculatedPrice = 0;
                        $calculatedCount = 0;
                        if ($detail->$actual_cost_field > 0) {
                            $calculatedPrice += $detail->$actual_cost_field * array_sum(json_decode($detail->$qty_field));
                            $calculatedCount++;
                        }
                        $avgCalculated = $calculatedCount > 0 ? $calculatedPrice / $calculatedCount : 0;

                        // Get suggested price (unit_cost - average of tier 1, 2, 3)
                        $suggestedPrice = 0;
                        $suggestedCount = 0;
                        if ($detail->$unit_cost_field > 0) {
                            $suggestedPrice += $detail->$unit_cost_field * array_sum(json_decode($detail->$qty_field));
                            $suggestedCount++;
                        }
                        $avgSuggested = $suggestedCount > 0 ? $suggestedPrice / $suggestedCount : 0;

                        if ($avgCalculated > 0 || $avgSuggested > 0) {
                            $totalCalculated += $avgCalculated;
                            $totalSuggested += $avgSuggested;
                            $count++;
                        }
                    }

                    // Determine color based on comparison
                    $invoice->price_color = 'black'; // default
                    if ($count > 0) {

                        $avgCalculatedPrice = $totalCalculated / $count;
                        $avgSuggestedPrice = $totalSuggested / $count;
                        if ($avgSuggestedPrice != 0 &&  $avgCalculatedPrice!=0){ // Avoid division by zero
                            $percentageDiff = (($avgCalculatedPrice - $avgSuggestedPrice) / $avgCalculatedPrice) * 100;
                        } else {
                            $percentageDiff = 0;
                        }
//                        dump($avgCalculatedPrice,$avgSuggestedPrice,$percentageDiff);
                        // If calculated > suggested → Green
                        if ($avgCalculatedPrice > $avgSuggestedPrice) {
                            $invoice->price_color = 'red';
                            $invoice->indicator = "down";
                            $invoice->percentage_diff = $percentageDiff;

                        }
                        // If calculated == suggested (or level == suggested) → Black
                        elseif (abs($avgCalculatedPrice - $avgSuggestedPrice) < 0.01) {
                            $invoice->price_color = 'black';
                            $invoice->percentage_diff = $percentageDiff;
                            $invoice->indicator = 'neutral';

                        }
                        // If suggested > calculated → Red
                        elseif ($avgSuggestedPrice > $avgCalculatedPrice) {
                            $invoice->price_color = 'green';
                            $invoice->percentage_diff = abs($percentageDiff);
                            $invoice->indicator = "up";
                        }
                    }
                } else {
                    $invoice->price_color = 'black';
                    $invoice->indicator = 'neutral';
                    $invoice->percentage_diff = 0;
                }
            } else {
                $invoice->quote_no = 'N/A';
                $invoice->quote_id = null;
                $invoice->price_color = 'black';
                $invoice->indicator = 'neutral';
                $invoice->percentage_diff = 0;
            }

            // Order Form Nos from invoiceDetail -> us_customer_order
            $order_forms = DB::table('invoice_details')
                ->join('us_customer_order', 'invoice_details.id', '=', 'us_customer_order.invoice_detail_id')
                ->where('invoice_details.invoice_id', $invoice->id)
                ->pluck('us_customer_order.id')
                ->toArray();
            $order_forms_no=UsCustomerOrder::whereIn('id',$order_forms)->pluck('ref_order_id')->toArray();

            $invoice->order_form_ids = $order_forms;
            $invoice->order_form_nos = $order_forms_no;
        }

        // Last 10 quotes (status_order 4 or 5) - filtered by date range
        $last_quotes = UsCustomerOrderLastest::where('customer_id', $customer->id)
            ->whereIn('status_order', [4, 5])
            ->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59'])
            ->with('order_Detail')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        // Calculate price color for each quote
        foreach ($last_quotes as $quote) {
            $totalCalculated = 0;
            $totalSuggested = 0;
            $count = 0;

            if ($quote->order_Detail && $quote->order_Detail->count() > 0) {
                foreach ($quote->order_Detail as $detail) {
                    // Get calculated price (actual_cost - average of tier 1, 2, 3)
                    $calculatedPrice = 0;
                    $calculatedCount = 0;
                    if ($detail->actual_cost1 > 0) {
                        $calculatedPrice += $detail->actual_cost1*array_sum(json_decode($detail->sku_qty1));
                        $calculatedCount++;
                    }

                    $avgCalculated = $calculatedCount > 0 ? $calculatedPrice / $calculatedCount : 0;

                    // Get suggested price (unit_cost - average of tier 1, 2, 3)
                    $suggestedPrice = 0;
                    $suggestedCount = 0;
                    if ($detail->unit_cost1 > 0) {
                        $suggestedPrice += $detail->unit_cost1*array_sum(json_decode($detail->sku_qty1));;
                        $suggestedCount++;
                    }
                    $avgSuggested = $suggestedCount > 0 ? $suggestedPrice / $suggestedCount : 0;

                    if ($avgCalculated > 0 || $avgSuggested > 0) {
                        $totalCalculated += $avgCalculated;
                        $totalSuggested += $avgSuggested;
                        $count++;
                    }
                }
            }

            // Determine color based on comparison
            $quote->price_color = 'black'; // default
            if ($count > 0) {
                $avgCalculatedPrice = $totalCalculated / $count;
                $avgSuggestedPrice = $totalSuggested / $count;
                if ($avgSuggestedPrice != 0  && $avgCalculatedPrice!=0) { // Avoid division by zero
                    $percentageDiff = (($avgCalculatedPrice - $avgSuggestedPrice) / $avgCalculatedPrice) * 100;
                } else {
                    $percentageDiff = 0;
                }
                // If calculated > suggested → Green
                if ($avgCalculatedPrice > $avgSuggestedPrice) {
                    $quote->price_color = 'red';
                    $quote->indicator = "down";
                    $quote->percentage_diff = $percentageDiff;

                }
                // If calculated == suggested (level == suggested) → Black
                elseif (abs($avgCalculatedPrice - $avgSuggestedPrice) < 0.01) {
                    $quote->price_color = 'black';
                    $quote->percentage_diff = $percentageDiff;
                    $quote->indicator = 'neutral';

                }
                // If suggested > calculated → Red
                elseif ($avgSuggestedPrice > $avgCalculatedPrice) {
                    $quote->price_color = 'green';
                    $quote->percentage_diff = abs($percentageDiff);
                    $quote->indicator = "up";
                }
            }
        }

        // Payment Summaries
        // Overall payment (all-time from 2023)
        $overall_payment = InvoicePaymentHead::where('customer_id', $customer->id)
            ->where('date', '>=', '2023-01-01')
            ->where('date', '<=', Carbon::now()->format('Y-m-d'))
            ->sum('total_amount');

        // Filter payment (already calculated as $revenue - payment in date range)
        $filtered_payment = $revenue;

        // Engagement payment (payment in engagement date range)
        $engagement_payment = InvoicePaymentHead::where('customer_id', $customer->id)
            ->where('date', '>=', $engagement_from_date)
            ->where('date', '<=', $engagement_to_date)
            ->sum('total_amount');

        // Total customers (this is single customer view, so it's 1)
        $total_customers = 1;

        // Calculate customer age (days since registration)
        $customer_age_days = 0;
        $customer_age_text = 'N/A';
        if ($customer->created_at) {
            $customer_age_days = Carbon::now()->diffInDays($customer->created_at);
            if ($customer_age_days < 30) {
                $customer_age_text = $customer_age_days . ' days';
            } elseif ($customer_age_days < 365) {
                $months = floor($customer_age_days / 30);
                $customer_age_text = $months . ' month' . ($months > 1 ? 's' : '');
            } else {
                $years = floor($customer_age_days / 365);
                $remaining_months = floor(($customer_age_days % 365) / 30);
                if ($remaining_months > 0) {
                    $customer_age_text = $years . ' year' . ($years > 1 ? 's' : '') . ' ' . $remaining_months . ' month' . ($remaining_months > 1 ? 's' : '');
                } else {
                    $customer_age_text = $years . ' year' . ($years > 1 ? 's' : '');
                }
            }
        }

        // If AJAX request, return JSON
        if ($request->ajax()) {
            $invoicesData = $last_invoices->map(function ($invoice) {
                $paid_amount = $invoice->customer_payment_status_detail()->sum('amount');
                $payment_status = 'Unpaid';
                if ($paid_amount >= $invoice->total) {
                    $payment_status = 'Paid';
                } elseif ($paid_amount > 0) {
                    $payment_status = 'Partial';
                }

                return [
                    'inv_ref' => $invoice->inv_ref ?? 'N/A',
                    'date' => $invoice->date ? date('M d, Y', strtotime($invoice->date)) : 'N/A',
                    'total' => number_format($invoice->total ?? 0, 2),
                    'quote_no' => $invoice->quote_no ?? 'N/A',
                    'quote_id' => $invoice->quote_id ?? null,
                    'order_form_ids' => $invoice->order_form_ids ?? [],
                    'payment_status' => $payment_status
                ];
            });

            // Last 10 quotes data
            $quotesData = $last_quotes->map(function ($quote) {
                return [
                    'id' => $quote->id,
                    'order_ref' => $quote->order_ref ?? 'N/A',
                    'created_at' => $quote->created_at ? $quote->created_at->format('M d, Y') : 'N/A',
                    'status_order' => $quote->status_order ?? 'N/A',
                    'status_text' => $quote->status_order == 5 ? 'Estimate' : 'Quote',
                    'price_color' => $quote->price_color ?? 'black'
                ];
            });

            return response()->json([
                'success' => true,
                'revenue' => number_format($revenue ?? 0, 2),
                'sales' => number_format($sales ?? 0, 2),
                'number_of_quoted_products' => $number_of_quoted_products ?? 0,
                'number_of_orders' => $number_of_orders ?? 0,
                'last_order_date' => $last_order_date ?? 'N/A',
                'last_activity_date' => $last_activity_date ?? 'N/A',
                'engagement_text' => $engagement_text ?? 'Low',
                'customer_age' => $customer_age_text,
                'customer_age_days' => $customer_age_days,
                'monthly_data' => $monthly_data,
                'last_invoices' => $invoicesData,
                'last_quotes' => $quotesData,
                'from_date' => $from_date,
                'to_date' => $to_date,
                'engagement_from_date' => $engagement_from_date,
                'engagement_to_date' => $engagement_to_date,
                'overall_payment' => number_format($overall_payment ?? 0, 2),
                'filtered_payment' => number_format($filtered_payment ?? 0, 2),
                'engagement_payment' => number_format($engagement_payment ?? 0, 2),
                'total_customers' => $total_customers
            ]);
        }

        $sale_reps = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();

        return view('vendor.voyager.customer_report.summary', compact(
            'customer',
            'revenue',
            'sales',
            'number_of_quoted_products',
            'number_of_orders',
            'last_order_date',
            'last_activity_date',
            'engagement_text',
            'customer_age_text',
            'monthly_data',
            'last_invoices',
            'last_quotes',
            'from_date',
            'to_date',
            'date_filter',
            'sale_rep_filter',
            'top_filter',
            'engagement_from_date',
            'engagement_to_date',
            'overall_payment',
            'filtered_payment',
            'engagement_payment',
            'total_customers',
            'sale_reps'
        ));
    }

    public function getSummaryData($id, Request $request)
    {
        $customer = Customer::findOrFail($id);

        $date_filter = $request->date_filter ?? 'current_year';
        $sale_rep_filter = $request->sale_rep_filter ?? 'all';
        $top_filter = $request->top_filter ?? 'all';

        // Calculate date range based on filter
        $dateRange = $this->getDateRange($date_filter, $request->from_date, $request->to_date);
        $from_date = $dateRange['from_date'];
        $to_date = $dateRange['to_date'];

        // Summary always uses direct queries (bypass cache)
        // Revenue - Total payments received in date range from InvoicePaymentHead
        $revenue = InvoicePaymentHead::where('customer_id', $customer->id)
            ->whereBetween('date', [$from_date, $to_date])
            ->sum('total_amount');

        // Sales - Invoices total where payment is applied (from InvoicePaymentHead paymentDetails)
        $paymentHeadIds = InvoicePaymentHead::where('customer_id', $customer->id)
            ->whereBetween('date', [$from_date, $to_date])
            ->pluck('id');

        $invoiceIds = UsCustomerAccountPaymentStatusDetail::whereIn('payment_head_id', $paymentHeadIds)
            ->distinct()
            ->pluck('invoice_id');

        $sales = Invoice::whereIn('id', $invoiceIds)->where('status', 2)
            ->sum('total');

        // Number of quoted products
        $quote_ids = UsCustomerOrderLastest::where('customer_id', $customer->id)
            ->whereIn('status_order', [4, 5])
            ->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59'])
            ->pluck('id');

        $number_of_quoted_products = 0;
        if ($quote_ids->count() > 0) {
            $number_of_quoted_products = DB::table('us_customer_order_latest_details')
                ->whereIn('us_customer_order_id', $quote_ids)
                ->count();
        }

        // Number of orders
        $number_of_orders = UsCustomerOrder::where('customer_id', $customer->id)
            ->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59'])
            ->count();

        // Last order date
        $last_order = UsCustomerOrder::where('customer_id', $customer->id)
            ->orderBy('created_at', 'desc')
            ->first();
        $last_order_date = $last_order ? $last_order->created_at->format('Y-m-d') : 'N/A';

        // Customer Engagement - Use engagement date range if provided, otherwise default to last 2 months
        $engagement_from_date = $request->engagement_from_date ?? Carbon::now()->subMonths(2)->format('Y-m-d');
        $engagement_to_date = $request->engagement_to_date ?? Carbon::now()->format('Y-m-d');

        $has_payment = InvoicePaymentHead::where('customer_id', $customer->id)
            ->where('date', '>=', $engagement_from_date)
            ->where('date', '<=', $engagement_to_date)
            ->exists();

        $has_quote = UsCustomerOrderLastest::where('customer_id', $customer->id)
            ->whereIn('status_order', [4, 5])
            ->where('created_at', '>=', $engagement_from_date . ' 00:00:00')
            ->where('created_at', '<=', $engagement_to_date . ' 23:59:59')
            ->exists();

        // Check overall business (revenue, orders, quoted products) in filtered date range
        $revenue_amount = floatval($revenue ?? 0);
        $total_orders_count = intval($number_of_orders ?? 0);
        $total_quoted_count = intval($number_of_quoted_products ?? 0);
        $overall_business_zero = ($revenue_amount == 0 && $total_orders_count == 0 && $total_quoted_count == 0);

        // New engagement logic:
        // High: payment + quote
        // Medium: payment only (not quote)
        // Low: quote only (not payment)
        // New: no payment AND no quote AND overall business is 0
        if ($has_payment && $has_quote) {
            $engagement_text = 'High';
        } elseif ($has_payment && !$has_quote) {
            $engagement_text = 'Medium';
        } elseif (!$has_payment && $has_quote) {
            $engagement_text = 'Low';
        } else {
            // No payment and no quote
            if ($overall_business_zero) {
                $engagement_text = 'New';
            } else {
                // Has business but no recent payment/quote
                $engagement_text = 'Low';
            }
        }

        // Month-wise breakdown
        $monthly_data = $this->getMonthlyBreakdown($customer->id, $from_date, $to_date);

        // All invoices with quote and order form data (filtered by date range)
        $last_invoices = Invoice::where('customer_id', $customer->id)
            ->where('invoice_type', 0)
            ->where('status', 2)
            ->whereBetween('date', [$from_date, $to_date])
            ->with(['querymain.order_Detail', 'invoiceDetail'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        // Get order forms for each invoice and calculate price color
        foreach ($last_invoices as $invoice) {
            // Quote No from po_num (UsCustomerOrderLastest)
            if ($invoice->po_num && $invoice->querymain) {
                $invoice->quote_no = $invoice->querymain->order_ref;
                $invoice->quote_id = $invoice->querymain->id;

                // Calculate price color from the quote
                $quote = $invoice->querymain;
                if ($quote && $quote->order_Detail) {
                    $totalCalculated = 0;
                    $totalSuggested = 0;
                    $count = 0;

                    foreach ($quote->order_Detail as $detail) {
                        // Get calculated price (actual_cost - average of tier 1, 2, 3)
                        $calculatedPrice = 0;
                        $calculatedCount = 0;
                        if ($detail->actual_cost1 > 0) {
                            $calculatedPrice += $detail->actual_cost1;
                            $calculatedCount++;
                        }
                        if ($detail->actual_cost2 > 0) {
                            $calculatedPrice += $detail->actual_cost2;
                            $calculatedCount++;
                        }
                        if ($detail->actual_cost3 > 0) {
                            $calculatedPrice += $detail->actual_cost3;
                            $calculatedCount++;
                        }
                        $avgCalculated = $calculatedCount > 0 ? $calculatedPrice / $calculatedCount : 0;

                        // Get suggested price (unit_cost - average of tier 1, 2, 3)
                        $suggestedPrice = 0;
                        $suggestedCount = 0;
                        if ($detail->unit_cost1 > 0) {
                            $suggestedPrice += $detail->unit_cost1;
                            $suggestedCount++;
                        }
                        if ($detail->unit_cost2 > 0) {
                            $suggestedPrice += $detail->unit_cost2;
                            $suggestedCount++;
                        }
                        if ($detail->unit_cost3 > 0) {
                            $suggestedPrice += $detail->unit_cost3;
                            $suggestedCount++;
                        }
                        $avgSuggested = $suggestedCount > 0 ? $suggestedPrice / $suggestedCount : 0;

                        if ($avgCalculated > 0 || $avgSuggested > 0) {
                            $totalCalculated += $avgCalculated;
                            $totalSuggested += $avgSuggested;
                            $count++;
                        }
                    }

                    // Determine color based on comparison
                    $invoice->price_color = 'black'; // default
                    if ($count > 0) {
                        $avgCalculatedPrice = $totalCalculated / $count;
                        $avgSuggestedPrice = $totalSuggested / $count;

                        // If calculated > suggested → Green
                        if ($avgCalculatedPrice > $avgSuggestedPrice) {
                            $invoice->price_color = 'red';
                        }
                        // If calculated == suggested (or level == suggested) → Black
                        elseif (abs($avgCalculatedPrice - $avgSuggestedPrice) < 0.01) {
                            $invoice->price_color = 'black';
                        }
                        // If suggested > calculated → Red
                        elseif ($avgSuggestedPrice > $avgCalculatedPrice) {
                            $invoice->price_color = 'green';
                        }
                    }
                } else {
                    $invoice->price_color = 'black';
                }
            } else {
                $invoice->quote_no = 'N/A';
                $invoice->quote_id = null;
                $invoice->price_color = 'black';
            }

            // Order Form Nos from invoiceDetail -> us_customer_order
            $order_forms = DB::table('invoice_details')
                ->join('us_customer_order', 'invoice_details.id', '=', 'us_customer_order.invoice_detail_id')
                ->where('invoice_details.invoice_id', $invoice->id)
                ->pluck('us_customer_order.id')
                ->toArray();

            $invoice->order_form_ids = $order_forms;
            $invoice->order_form_nos = $order_forms;
        }

        // Last 10 quotes (status_order 4 or 5) - filtered by date range
        $last_quotes = UsCustomerOrderLastest::where('customer_id', $customer->id)
            ->whereIn('status_order', [4, 5])
            ->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59'])
            ->with('order_Detail')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        // Calculate price color for each quote
        foreach ($last_quotes as $quote) {
            $totalCalculated = 0;
            $totalSuggested = 0;
            $count = 0;

            if ($quote->order_Detail && $quote->order_Detail->count() > 0) {
                foreach ($quote->order_Detail as $detail) {
                    // Get calculated price (actual_cost - average of tier 1, 2, 3)
                    $calculatedPrice = 0;
                    $calculatedCount = 0;
                    if ($detail->actual_cost1 > 0) {
                        $calculatedPrice += $detail->actual_cost1;
                        $calculatedCount++;
                    }
                    if ($detail->actual_cost2 > 0) {
                        $calculatedPrice += $detail->actual_cost2;
                        $calculatedCount++;
                    }
                    if ($detail->actual_cost3 > 0) {
                        $calculatedPrice += $detail->actual_cost3;
                        $calculatedCount++;
                    }
                    $avgCalculated = $calculatedCount > 0 ? $calculatedPrice / $calculatedCount : 0;

                    // Get suggested price (unit_cost - average of tier 1, 2, 3)
                    $suggestedPrice = 0;
                    $suggestedCount = 0;
                    if ($detail->unit_cost1 > 0) {
                        $suggestedPrice += $detail->unit_cost1;
                        $suggestedCount++;
                    }
                    if ($detail->unit_cost2 > 0) {
                        $suggestedPrice += $detail->unit_cost2;
                        $suggestedCount++;
                    }
                    if ($detail->unit_cost3 > 0) {
                        $suggestedPrice += $detail->unit_cost3;
                        $suggestedCount++;
                    }
                    $avgSuggested = $suggestedCount > 0 ? $suggestedPrice / $suggestedCount : 0;

                    if ($avgCalculated > 0 || $avgSuggested > 0) {
                        $totalCalculated += $avgCalculated;
                        $totalSuggested += $avgSuggested;
                        $count++;
                    }
                }
            }

            // Determine color based on comparison
            $quote->price_color = 'black'; // default
            if ($count > 0) {
                $avgCalculatedPrice = $totalCalculated / $count;
                $avgSuggestedPrice = $totalSuggested / $count;

                // If calculated > suggested → Green
                if ($avgCalculatedPrice > $avgSuggestedPrice) {
                    $quote->price_color = 'red';
                }
                // If calculated == suggested (or level == suggested) → Black
                elseif (abs($avgCalculatedPrice - $avgSuggestedPrice) < 0.01) {
                    $quote->price_color = 'black';
                }
                // If suggested > calculated → Red
                elseif ($avgSuggestedPrice > $avgCalculatedPrice) {
                    $quote->price_color = 'green';
                }
            }
        }

        // Calculate customer age (days since registration)
        $customer_age_days = 0;
        $customer_age_text = 'N/A';
        if ($customer->created_at) {
            $customer_age_days = Carbon::now()->diffInDays($customer->created_at);
            if ($customer_age_days < 30) {
                $customer_age_text = $customer_age_days . ' days';
            } elseif ($customer_age_days < 365) {
                $months = floor($customer_age_days / 30);
                $customer_age_text = $months . ' month' . ($months > 1 ? 's' : '');
            } else {
                $years = floor($customer_age_days / 365);
                $remaining_months = floor(($customer_age_days % 365) / 30);
                if ($remaining_months > 0) {
                    $customer_age_text = $years . ' year' . ($years > 1 ? 's' : '') . ' ' . $remaining_months . ' month' . ($remaining_months > 1 ? 's' : '');
                } else {
                    $customer_age_text = $years . ' year' . ($years > 1 ? 's' : '');
                }
            }
        }

        // Payment Summaries
        // Overall payment (all-time from 2023)
        $overall_payment = InvoicePaymentHead::where('customer_id', $customer->id)
            ->where('date', '>=', '2023-01-01')
            ->where('date', '<=', Carbon::now()->format('Y-m-d'))
            ->sum('total_amount');

        // Filter payment (already calculated as $revenue - payment in date range)
        $filtered_payment = $revenue;

        // Engagement payment (payment in engagement date range)
        $engagement_payment = InvoicePaymentHead::where('customer_id', $customer->id)
            ->where('date', '>=', $engagement_from_date)
            ->where('date', '<=', $engagement_to_date)
            ->sum('total_amount');

        // Total customers (this is single customer view, so it's 1)
        $total_customers = 1;

        $invoicesData = $last_invoices->map(function ($invoice) {
            $paid_amount = $invoice->customer_payment_status_detail()->sum('amount');
            $payment_status = 'Unpaid';
            if ($paid_amount >= $invoice->total) {
                $payment_status = 'Paid';
            } elseif ($paid_amount > 0) {
                $payment_status = 'Partial';
            }

            return [
                'id' => $invoice->id,
                'inv_ref' => $invoice->inv_ref ?? 'N/A',
                'date' => $invoice->date ? date('M d, Y', strtotime($invoice->date)) : 'N/A',
                'total' => number_format($invoice->total ?? 0, 2),
                'quote_no' => $invoice->quote_no ?? 'N/A',
                'quote_id' => $invoice->quote_id ?? null,
                'order_form_ids' => $invoice->order_form_ids ?? [],
                'payment_status' => $payment_status,
                'price_color' => $invoice->price_color ?? 'black'
            ];
        });

        // Last 10 quotes data
        $quotesData = $last_quotes->map(function ($quote) {
            return [
                'id' => $quote->id,
                'order_ref' => $quote->order_ref ?? 'N/A',
                'created_at' => $quote->created_at ? $quote->created_at->format('M d, Y') : 'N/A',
                'status_order' => $quote->status_order ?? 'N/A',
                'status_text' => $quote->status_order == 5 ? 'Estimate' : 'Quote',
                'price_color' => $quote->price_color ?? 'black'
            ];
        });

        return response()->json([
            'success' => true,
            'revenue' => number_format($revenue ?? 0, 2),
            'sales' => number_format($sales ?? 0, 2),
            'number_of_quoted_products' => $number_of_quoted_products ?? 0,
            'number_of_orders' => $number_of_orders ?? 0,
            'last_order_date' => $last_order_date ?? 'N/A',
            'engagement_text' => $engagement_text ?? 'Low',
            'customer_age' => $customer_age_text,
            'customer_age_days' => $customer_age_days,
            'monthly_data' => $monthly_data,
            'last_invoices' => $invoicesData,
            'last_quotes' => $quotesData,
            'from_date' => $from_date,
            'to_date' => $to_date,
            'overall_payment' => number_format($overall_payment ?? 0, 2),
            'filtered_payment' => number_format($filtered_payment ?? 0, 2),
            'engagement_payment' => number_format($engagement_payment ?? 0, 2),
            'total_customers' => $total_customers
        ]);
    }

    private function getMonthlyBreakdown($customer_id, $from_date, $to_date)
    {
        $start = Carbon::parse($from_date);
        $end = Carbon::parse($to_date);
        $months = [];

        $current = $start->copy()->startOfMonth();

        while ($current <= $end) {
            $month_start = $current->format('Y-m-d');
            $month_end = $current->copy()->endOfMonth()->format('Y-m-d');

            // If month_end is beyond to_date, use to_date
            if ($month_end > $to_date) {
                $month_end = $to_date;
            }

            // Revenue for this month from InvoicePaymentHead
            $month_revenue = InvoicePaymentHead::where('customer_id', $customer_id)
                ->whereBetween('date', [$month_start, $month_end])
                ->sum('total_amount');

            // Sales for this month - Invoices created in this month where payment is applied
            // First get all invoices created in this month with status 2
            $month_invoices = Invoice::where('customer_id', $customer_id)
                ->where('invoice_type', 0)
                ->where('status', 2)
                ->whereBetween('created_at', [$month_start . ' 00:00:00', $month_end . ' 23:59:59'])
                ->pluck('id');

            // Now check which of these invoices have payments
            $month_invoice_ids_with_payment = UsCustomerAccountPaymentStatusDetail::whereIn('invoice_id', $month_invoices)
                ->distinct()
                ->pluck('invoice_id');

            $month_sales = Invoice::whereIn('id', $month_invoice_ids_with_payment)
                ->where('invoice_type', 0)
                ->where('status', 2)
                ->sum('total');

            // Quoted products for this month
            $month_quote_ids = UsCustomerOrderLastest::where('customer_id', $customer_id)
                ->whereIn('status_order', [4, 5])
                ->whereBetween('created_at', [$month_start . ' 00:00:00', $month_end . ' 23:59:59'])
                ->pluck('id');

            $month_quoted_products = 0;
            if ($month_quote_ids->count() > 0) {
                $month_quoted_products = DB::table('us_customer_order_latest_details')
                    ->whereIn('us_customer_order_id', $month_quote_ids)
                    ->count();
            }

            // Orders for this month
            $month_orders = UsCustomerOrder::where('customer_id', $customer_id)
                ->whereBetween('created_at', [$month_start . ' 00:00:00', $month_end . ' 23:59:59'])
                ->count();

            $months[] = [
                'month' => $current->format('M Y'),
                'month_name' => $current->format('F Y'),
                'revenue' => $month_revenue,
                'sales' => $month_sales,
                'quoted_products' => $month_quoted_products,
                'orders' => $month_orders
            ];

            $current->addMonth();
        }

        return $months;
    }
}
