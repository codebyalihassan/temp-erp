<?php

namespace App\Http\Controllers;

use App\InvoicePaymentHead;
use App\Models\Customer;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\User;
use App\ReferralCommissionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Services\Odoo\AccountPaymentService;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class InvoicePaymentHeadController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $customers = Customer::all();
        $sales = User::whereHas('roles', function ($q) {
            $q->where('name', '!=', 'e_com_user');
        })->pluck('name', 'id')->toArray();
        $e_commerce = User::whereHas('roles', function ($q) {
            $q->where('name', 'e_com_user');
        })->pluck('name', 'id')->toArray();

        $usa = User::whereHas('roles', function ($q) {
            $q->where('name', 'usa-sale-agent');
        })->pluck('name', 'id')->toArray();


        $sales = array_diff_key($sales, $e_commerce);
        $sales = array_diff_key($sales, $usa);

        $sales_and_usa = array_replace($sales, $usa);

        $all = array_replace($sales, $e_commerce, $usa);

        $departments = [
            [
                "name" => "All",
                "users" => $all,
                "value" => "all",
            ],
            [
                'name' => 'Sales',
                'users' => $sales,
                'value' => 'sales',
            ],
            [
                'name' => 'E-commerce',
                'users' => $e_commerce,
                'value' => 'e_commerce',
            ],
            [
                "name" => "USA",
                "users" => $usa,
                "value" => "usa",
            ],
            [
                'name' => 'Sales & USA',
                'users' => $sales_and_usa,
                'value' => 'sales_and_usa',
            ],
        ];
        $tabs = ["all_payments", "unverified", "pending_odoo_invoices"];
        return view('vendor.voyager.invoice-payment-heads.browse-new', compact('departments', 'customers', 'tabs'));




        $query = InvoicePaymentHead::with('customer:id,company_name');

        // Set default date filter to last 2 months if no date filters are provided
        if (!$request->filled('date_from') && !$request->filled('date_to')) {
            $dateFrom = date('Y-m-01'); // current month ka first day
            $dateTo = date('Y-m-d');    // aaj ki date
            $request->merge(['date_from' => $dateFrom, 'date_to' => $dateTo]);
        }


        // Apply filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', '%' . $search . '%')
                    ->orWhereHas('customer', function ($q) use ($search) {
                        $q->where('company_name', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('amount_from')) {
            $query->where('total_amount', '>=', $request->amount_from);
        }

        if ($request->filled('amount_to')) {
            $query->where('total_amount', '<=', $request->amount_to);
        }

        // For AJAX requests (DataTables server-side processing)
        if ($request->ajax()) {
            $paymentHeads = $query->orderBy('id', 'desc')->get();
            return response()->json(['data' => $paymentHeads]);
        }

        // Get customers for filter dropdown
        $customers = \App\Models\Customer::where("company_name", '!=', null)->get();
        $paymentHeads = $query->with(['paymentDetails.invoice:id,id as invoice_number,total,created_at,odoo_id'])->orderBy('id', 'desc')->get();

        return view('vendor.voyager.invoice-payment-heads.browse', compact('paymentHeads', 'customers'));
    }

    public function getTableData(Request $request)
    {

        $customer = $request->customer;
        $tab = $request->tab;
        $dateColumn = $request->date_type ?: 'created_at';
        $year = $request->year;
        $month = $request->month;
        $type = $request->type;
        $dateRangeMode = $request->date_range_mode;
        $fromDate = $request->from_date;
        $toDate = $request->to_date;
        $isAllTime = $month === 'all';
        $users = $request->users;
        if(!empty($users)){
            $users = explode(',', $users);
        }else{
            $users = [];
        }

        if ($isAllTime) {
            $dateRange = null;
        } elseif ($dateRangeMode === 'custom' && $fromDate && $toDate && strtotime($toDate) >= strtotime($fromDate)) {
            $dateRange = [
                Carbon::parse($fromDate)->startOfDay()->format('Y-m-d H:i:s'),
                Carbon::parse($toDate)->endOfDay()->format('Y-m-d H:i:s'),
            ];
        } else {
            $dateRange = [
                Carbon::parse($year . '-01-01')->startOfMonth()->format('Y-m-d H:i:s'),
                Carbon::parse($year . '-12-31')->endOfMonth()->format('Y-m-d H:i:s'),
            ];

            if ($month != "" && !empty($month)) {
                $dateRange = [
                    Carbon::parse($year . '-' . $month . '-01')->startOfMonth()->format('Y-m-d H:i:s'),
                    Carbon::parse($year . '-' . $month . '-01')->endOfMonth()->format('Y-m-d H:i:s'),
                ];
            }
        }

        $applyCommonFilters = function ($query) use ($type, $dateColumn, $dateRange, $customer, $users, $isAllTime) {
            $query->where('type', $type);

            if (!$isAllTime) {
                if ($dateColumn == "commision_month") {
                    $dateForCommission = date("Y-m", strtotime($dateRange[0]));
                    $query->where($dateColumn, $dateForCommission);
                } else {
                    $query->whereBetween($dateColumn, $dateRange);
                }
            }

            if ($customer != "all" && $customer != "" && !empty($customer)) {
                $query->where('customer_id', $customer);
            }

            if(!empty($users)){
                $query->whereIn('sale_rep', $users);
            }
            
            if(checkUserRoles('developer')){
                return $query;
            }

            return $query;
        };

        $baseQuery = InvoicePaymentHead::query()
            ->whereHas('customer', function ($q) {
                $q->whereIn('company_id', getCompanyIdForAccountantRole());
            });

        $baseQuery = $applyCommonFilters($baseQuery);

        $counts = [
            'all_payments' => (clone $baseQuery)->count(),
            'unverified' => (clone $baseQuery)->where(function ($q) {
                $q->where('is_verified', 0)->orWhereNull('is_verified');
            })->count(),
            'pending_odoo_invoices' => (clone $baseQuery)->whereHas('paymentDetails.invoice', function ($q) {
                $q->whereNull('odoo_id');
            })->count(),
        ];

        $query = clone $baseQuery;

        if ($tab === 'pending_odoo_invoices') {
            $query->whereHas('paymentDetails.invoice', function ($q) {
                $q->whereNull('odoo_id');
            });
        } elseif ($tab === 'unverified') {
            $query->where(function ($q) {
                $q->where('is_verified', 0)->orWhereNull('is_verified');
            });
        }

        $paymentHeads = $query->with(['verifiedBy:id,name', 'customer', 'users:id,name', 'paymentDetails.invoice'])
            ->orderBy('id', 'desc')
            ->get();

        $totalAmount = $paymentHeads->sum('total_amount');
        $usedAmount = $paymentHeads->sum('total_payment_used');
        $remainingAmount = $totalAmount - $usedAmount;

        $totals = [
            'total_amount' => number_format($totalAmount),
            'used_amount' => number_format($usedAmount),
            'remaining_amount' => number_format($remainingAmount),
        ];

        return response()->json([
            'status' => 'success',
            'html' => view('vendor.voyager.invoice-payment-heads.table-body', compact('paymentHeads', 'tab'))->render(),
            'totals' => $totals,
            'counts' => $counts,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $saleReps = collect();

        return view('vendor.voyager.invoice-payment-heads.edit-add', compact('saleReps'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'date' => 'required|date',
                'customer_id' => 'required|integer',
                'total_amount' => 'required|numeric',
                'attachment' => 'required',
                'remarks' => 'nullable|string',
                'sale_rep' => 'nullable|integer|exists:users,id',
                'invoices' => 'nullable|array',
                'invoices.*.invoice_number' => 'nullable|string',
                'invoices.*.amount' => 'nullable|numeric',
            ]);

            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            // Validate total amount against invoices
            $totalInvoicesAmount = 0;
            if ($request->has('invoices')) {
                foreach ($request->invoices as $invoice) {
                    if (!empty($invoice['amount'])) {
                        $totalInvoicesAmount += floatval($invoice['amount']);
                    }
                }
            }

            if ($totalInvoicesAmount > floatval($request->total_amount)) {
                return redirect()->back()
                    ->with('error', 'Total payment amount cannot exceed the total amount. Invoice payments: $' . number_format($totalInvoicesAmount, 2) . ' vs Total Amount: $' . number_format($request->total_amount, 2))
                    ->withInput();
            }

            $customer = Customer::find($request->customer_id);

            $paymentHead = new InvoicePaymentHead();
            $paymentHead->date = $request->date;
            $paymentHead->customer_id = $request->customer_id;
            $paymentHead->total_amount = $request->total_amount;
            $paymentHead->type = 'new'; // Always new for create
            $paymentHead->remarks = $request->remarks;
            $paymentHead->attachment = $request->attachment;
            $paymentHead->customer_payment_method_id = $request->customer_payment_method_id;
            $paymentHead->memo = $request->memo;
            // Prefer selected sale_rep (customer sale rep or bd_id); fallback to customer sale rep.
            $paymentHead->sale_rep = $request->filled('sale_rep')
                ? $this->resolvePaymentHeadSaleRep($customer, (int) $request->sale_rep)
                : ($customer->sale_representative ?? null);
            $paymentHead->commision_month = $request->commision_month;
            $paymentHead->is_verified = 0;
            $paymentHead->verified_by = null;
            $paymentHead->verified_at = null;

            $paymentHead->save();

            // Handle invoice details
            if ($request->has('invoices')) {
                foreach ($request->invoices as $invoice) {
                    if (!empty($invoice['invoice_id']) && !empty($invoice['amount'])) {
                        $paymentDetail = new \App\Models\UsCustomerAccountPaymentStatusDetail();
                        $paymentDetail->payment_head_id = $paymentHead->id;
                        $paymentDetail->invoice_id = $invoice['invoice_id'];
                        $paymentDetail->amount = $invoice['amount'];
                        $paymentDetail->payment_date = $request->date;
                        $paymentDetail->customer_id =  $paymentHead->customer_id;
                        $paymentDetail->image = $paymentHead->attachment;
                        $paymentDetail->commision_month = $paymentHead->commision_month;
                        $paymentDetail->save();

                        // Update invoice status
                        $this->updateInvoiceStatus($invoice['invoice_id']);
                    }
                }
            }

            // Non-developers always sync; developers can opt out via Send to Odoo toggle.
            if ($this->shouldSyncPaymentHeadToOdoo($request)) {
                $this->syncToOdoo($paymentHead);
            }
            $this->updateReferralPercentage($paymentHead->id);
            updateCustomerEligibleForConversion($paymentHead->customer_id);

            if ($request->submit_action === 'save_and_create') {
                return redirect()->route('invoice-payment-heads.create')
                    ->with('success', 'Payment Head created successfully. You can now create another.');
            }

            return redirect()->to("/admin/invoice-payment-heads/{$paymentHead->id}")
                ->with('success', 'Payment Head created successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error creating payment head: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $paymentHead = InvoicePaymentHead::with('paymentDetails')->findOrFail($id);

        // Get currently selected invoice IDs as strings (for comparison)
        $selectedInvoiceIds = $paymentHead->paymentDetails->pluck('invoice_id')->map(function ($id) {
            return (string) $id;
        })->toArray();

        // Get current payment amounts for selected invoices (to add back to show original pending)
        $currentPaymentAmounts = [];
        foreach ($paymentHead->paymentDetails as $detail) {
            $currentPaymentAmounts[(string)$detail->invoice_id] = floatval($detail->amount);
        }

        // Get all invoices for this customer to populate dropdowns
        $invoices = DB::table('invoices')
            ->select(
                'invoices.id',
                'invoices.id as invoice_number',
                'invoices.total',
                DB::raw('(SELECT COALESCE(SUM(amount), 0) FROM us_customer_account_payment_status_detail WHERE invoice_id = invoices.id AND deleted_at IS NULL) as paid_amount'),
                DB::raw('(SELECT heading FROM invoice_details WHERE invoice_id = invoices.id ORDER BY id ASC LIMIT 1) as first_detail_heading')
            )
            ->where('invoices.customer_id', $paymentHead->customer_id)
            ->where('invoices.status', 2)
            ->get()
            ->map(function ($invoice) use ($currentPaymentAmounts) {
                $currentPaidAmount = floatval($invoice->paid_amount);

                // If this invoice is being edited, add back the current payment amount to show original pending
                if (isset($currentPaymentAmounts[(string)$invoice->id])) {
                    $currentPaidAmount -= $currentPaymentAmounts[(string)$invoice->id];
                }

                $remaining = floatval($invoice->total) - $currentPaidAmount;
                return [
                    'id' => (string) $invoice->id,
                    'invoice_number' => (string) $invoice->id,
                    'total' => $invoice->total,
                    'paid_amount' => $invoice->paid_amount,
                    'remaining_balance' => number_format($remaining, 2, '.', ''),
                    'first_detail_heading' => $invoice->first_detail_heading
                ];
            })
            ->filter(function ($invoice) use ($selectedInvoiceIds) {
                // Include if it has remaining balance OR if it's already selected (as string)
                return floatval($invoice['remaining_balance']) > 0 || in_array($invoice['id'], $selectedInvoiceIds, true);
            })
            ->values();
        $view = 1;
        $saleReps = $this->paymentHeadSaleRepsForCustomer($paymentHead->customer_id, $paymentHead->sale_rep);

        return view('vendor.voyager.invoice-payment-heads.edit-add', compact('paymentHead', 'invoices', 'view', 'saleReps'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $paymentHead = InvoicePaymentHead::with('paymentDetails')->findOrFail($id);
        if (checkUserRoles("developer")) {
            // Sync to Odoo
            // $this->syncToOdoo($paymentHead);
        }

        // Get currently selected invoice IDs as strings (for comparison)
        $selectedInvoiceIds = $paymentHead->paymentDetails->pluck('invoice_id')->map(function ($id) {
            return (string) $id;
        })->toArray();

        // Get current payment amounts for selected invoices (to add back to show original pending)
        $currentPaymentAmounts = [];
        foreach ($paymentHead->paymentDetails as $detail) {
            $currentPaymentAmounts[(string)$detail->invoice_id] = floatval($detail->amount);
        }

        // Get all invoices for this customer to populate dropdowns
        $invoices = DB::table('invoices')
            ->select(
                'invoices.id',
                'invoices.id as invoice_number',
                'invoices.total',
                DB::raw('(SELECT COALESCE(SUM(amount), 0) FROM us_customer_account_payment_status_detail WHERE invoice_id = invoices.id AND deleted_at IS NULL) as paid_amount'),
                DB::raw('(SELECT heading FROM invoice_details WHERE invoice_id = invoices.id ORDER BY id ASC LIMIT 1) as first_detail_heading')
            )
            ->where('invoices.customer_id', $paymentHead->customer_id)
            ->where('invoices.status', 2)
            ->get()
            ->map(function ($invoice) use ($currentPaymentAmounts) {
                $currentPaidAmount = floatval($invoice->paid_amount);

                // If this invoice is being edited, add back the current payment amount to show original pending
                if (isset($currentPaymentAmounts[(string)$invoice->id])) {
                    $currentPaidAmount -= $currentPaymentAmounts[(string)$invoice->id];
                }

                $remaining = floatval($invoice->total) - $currentPaidAmount;
                return [
                    'id' => (string) $invoice->id,
                    'invoice_number' => (string) $invoice->id,
                    'total' => $invoice->total,
                    'paid_amount' => $invoice->paid_amount,
                    'remaining_balance' => number_format($remaining, 2, '.', ''),
                    'first_detail_heading' => $invoice->first_detail_heading
                ];
            })
            ->filter(function ($invoice) use ($selectedInvoiceIds) {
                // Include if it has remaining balance OR if it's already selected (as string)
                return floatval($invoice['remaining_balance']) > 0 || in_array($invoice['id'], $selectedInvoiceIds, true);
            })
            ->values();

        $saleReps = $this->paymentHeadSaleRepsForCustomer($paymentHead->customer_id, $paymentHead->sale_rep);

        return view('vendor.voyager.invoice-payment-heads.edit-add', compact('paymentHead', 'invoices', 'saleReps'));
    }

    /**
     * Get payment invoices for a specific payment head
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPaymentInvoices($id)
    {
        try {
            $paymentHead = InvoicePaymentHead::with('paymentDetails')->findOrFail($id);

            $invoices = [];
            foreach ($paymentHead->paymentDetails as $detail) {
                $invoice = DB::table('invoices')
                    ->where('invoices.id', $detail->invoice_id)
                    ->first();

                if ($invoice) {
                    // Check if invoice has production orders with new_status = 3
                    $hasProductionOrder = DB::table('invoice_details')
                        ->join('us_customer_order', 'invoice_details.id', '=', 'us_customer_order.invoice_detail_id')
                        ->where('invoice_details.invoice_id', $invoice->id)
                        ->where('us_customer_order.new_status', 3)
                        ->exists();

                    // Include all invoices but mark production status
                    $invoices[] = [
                        'invoice_number' => $invoice->id,
                        'amount' => $detail->amount,
                        'odoo_id' => $invoice->odoo_id,
                        'has_production_order' => $hasProductionOrder
                    ];
                }
            }

            return response()->json($invoices);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $validator = Validator::make($request->all(), [
                'date' => 'required|date',
                'customer_id' => 'required|integer',
                'total_amount' => 'required|numeric',
                'type' => 'required|string|max:255',
                'attachment' => 'nullable',
                'remarks' => 'nullable|string',
                'sale_rep' => 'nullable|integer|exists:users,id',
                'invoices' => 'nullable|array',
                'invoices.*.invoice_number' => 'nullable|string',
                'invoices.*.amount' => 'nullable|numeric',
            ]);

            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            // Validate total amount against invoices
            $paymentHead = InvoicePaymentHead::findOrFail($id);
            $isVerifiedLocked = (bool) $paymentHead->is_verified;
            if(checkUserRoles('admin')) {
                $isVerifiedLocked = false;
            }
            $effectiveTotalAmount = $isVerifiedLocked
                ? floatval($paymentHead->total_amount)
                : floatval($request->total_amount);

            $totalInvoicesAmount = 0;
            if ($request->has('invoices')) {
                foreach ($request->invoices as $invoice) {
                    if (!empty($invoice['amount'])) {
                        $totalInvoicesAmount += floatval($invoice['amount']);
                    }
                }
            }

            if ($totalInvoicesAmount > $effectiveTotalAmount) {
                return redirect()->back()
                    ->with('error', 'Total payment amount cannot exceed the total amount. Invoice payments: $' . number_format($totalInvoicesAmount, 2) . ' vs Total Amount: $' . number_format($effectiveTotalAmount, 2))
                    ->withInput();
            }

            if ($isVerifiedLocked) {
                $requestDate = date('Y-m-d', strtotime((string) $request->date));
                $currentDate = date('Y-m-d', strtotime((string) $paymentHead->date));
                $attachmentChanged = $request->filled('attachment')
                    && (string) $request->attachment !== (string) ($paymentHead->attachment ?? '');

                if (
                    $requestDate !== $currentDate
                    || (int) $request->customer_id !== (int) $paymentHead->customer_id
                    || round(floatval($request->total_amount), 2) !== round(floatval($paymentHead->total_amount), 2)
                    || $attachmentChanged
                ) {
                    DB::rollBack();
                    return redirect()->back()
                        ->with('error', 'Date, customer, total amount, and attachment cannot be changed after the payment is verified.')
                        ->withInput();
                }
            }

            $previousCustomerId = (int) $paymentHead->customer_id;
            $customer = Customer::find($isVerifiedLocked ? $paymentHead->customer_id : $request->customer_id);

            if (!$isVerifiedLocked) {
                $paymentHead->date = $request->date;
                $paymentHead->customer_id = $request->customer_id;
                $paymentHead->total_amount = $request->total_amount;
            }

            $paymentHead->type = $request->type ?? $paymentHead->type ?? 'new';
            $paymentHead->remarks = $request->remarks;
            $paymentHead->customer_payment_method_id = $request->customer_payment_method_id;

            if ($request->filled('sale_rep')) {
                $paymentHead->sale_rep = $this->resolvePaymentHeadSaleRep($customer, (int) $request->sale_rep);
            } elseif ($customer && $customer->sale_representative) {
                $paymentHead->sale_rep = $customer->sale_representative;
            }
            $paymentHead->memo = $request->memo;
            $paymentHead->commision_month = $request->commision_month;

            // Handle attachment URL from Firebase (uploaded via jQuery)
            if (!$isVerifiedLocked && $request->attachment) {
                $paymentHead->attachment = $request->attachment;
            }

            // Only admin can verify / unverify from edit
            if (checkUserRoles('admin') && $request->has('is_verified')) {
                $shouldVerify = (int) $request->input('is_verified') === 1;
                if ($shouldVerify && !(bool) $paymentHead->is_verified) {
                    $paymentHead->is_verified = 1;
                    $paymentHead->verified_by = auth()->id();
                    $paymentHead->verified_at = now();
                } elseif (!$shouldVerify && (bool) $paymentHead->is_verified) {
                    $paymentHead->is_verified = 0;
                    $paymentHead->verified_by = null;
                    $paymentHead->verified_at = null;
                }
            }
            


            $paymentHead->save();
            $payment_detailsIds = [];
            // $paymentHead->paymentDetails()->delete();
            // Handle invoice details
            if ($request->has('invoices')) {
                // Delete existing invoice details


                $payment_detailsIds = [];
                // Add new invoice details
                foreach ($request->invoices as $invoice) {
                    if (!empty($invoice['invoice_id']) && !empty($invoice['amount'])) {
                        $paymentDetail = UsCustomerAccountPaymentStatusDetail::find(@$invoice['payment_id']) ?? new UsCustomerAccountPaymentStatusDetail();
                        $paymentDetail->payment_head_id = $paymentHead->id;
                        $paymentDetail->invoice_id = $invoice['invoice_id'];
                        $paymentDetail->amount = $invoice['amount'];
                        $paymentDetail->payment_date = $request->date;
                        $paymentDetail->customer_id = $paymentHead->customer_id;
                        $paymentDetail->image = $paymentHead->attachment;
                        $paymentDetail->commision_month = $paymentHead->commision_month;
                        $paymentDetail->save();
                        $payment_detailsIds[] = $paymentDetail->id;

                        // Update invoice status
                        $this->updateInvoiceStatus($invoice['invoice_id']);
                    }
                }
            }
            UsCustomerAccountPaymentStatusDetail::where("payment_head_id", $paymentHead->id)->whereNotIn("id", $payment_detailsIds)->delete();
            $this->updateReferralPercentage($paymentHead->id);
            DB::commit();
            // Non-developers always sync; developers can opt out via Send to Odoo toggle.
            if ($this->shouldSyncPaymentHeadToOdoo($request)) {
                $this->syncToOdoo($paymentHead);
            }
            updateCustomerEligibleForConversion($paymentHead->customer_id);
            if ($previousCustomerId > 0 && $previousCustomerId !== (int) $paymentHead->customer_id) {
                updateCustomerEligibleForConversion($previousCustomerId);
            }
            return redirect()->to("/admin/invoice-payment-heads/{$paymentHead->id}")
                ->with('success', 'Payment Head updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error updating payment head: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        // Check if user has admin role
        if (!auth()->user()->hasRole('admin')) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized: Only admin users can delete payment heads.'
                ], 403);
            }
            return redirect()->back()
                ->with('error', 'Unauthorized: Only admin users can delete payment heads.');
        }

        try {
            $paymentHead = InvoicePaymentHead::with('paymentDetails')->findOrFail($id);
            $customerId = (int) $paymentHead->customer_id;

            // Soft delete all child payment details first
            foreach ($paymentHead->paymentDetails as $paymentDetail) {
                $invoice_id = $paymentDetail->invoice_id;
                $paymentDetail->delete();
                $this->updateInvoiceStatus($invoice_id);
            }

            // Then soft delete the payment head
            $paymentHead->delete();
            updateCustomerEligibleForConversion($customerId);

            // Return JSON response for AJAX requests
            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Payment Head and all related payment details deleted successfully.'
                ]);
            }

            return redirect()->to('/admin/invoice-payment-heads')
                ->with('success', 'Payment Head and all related payment details deleted successfully.');
        } catch (\Exception $e) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error deleting payment head: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->back()
                ->with('error', 'Error deleting payment head: ' . $e->getMessage());
        }
    }

    /**
     * Restore a soft deleted payment head
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function restore($id)
    {
        // Check if user has admin role
        if (!auth()->user()->hasRole('admin')) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized: Only admin users can restore payment heads.'
                ], 403);
            }
            return redirect()->back()
                ->with('error', 'Unauthorized: Only admin users can restore payment heads.');
        }

        try {
            $paymentHead = InvoicePaymentHead::withTrashed()->findOrFail($id);
            $paymentHead->restore();

            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Payment Head restored successfully.'
                ]);
            }

            return redirect()->to('/admin/invoice-payment-heads')
                ->with('success', 'Payment Head restored successfully.');
        } catch (\Exception $e) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error restoring payment head: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->back()
                ->with('error', 'Error restoring payment head: ' . $e->getMessage());
        }
    }

    /**
     * Permanently delete a payment head
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function forceDelete($id)
    {
        // Check if user has admin role
        if (!auth()->user()->hasRole('admin')) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized: Only admin users can permanently delete payment heads.'
                ], 403);
            }
            return redirect()->back()
                ->with('error', 'Unauthorized: Only admin users can permanently delete payment heads.');
        }

        try {
            $paymentHead = InvoicePaymentHead::withTrashed()->findOrFail($id);
            $paymentHead->forceDelete();

            if (request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Payment Head permanently deleted.'
                ]);
            }

            return redirect()->to('/admin/invoice-payment-heads')
                ->with('success', 'Payment Head permanently deleted.');
        } catch (\Exception $e) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error permanently deleting payment head: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->back()
                ->with('error', 'Error permanently deleting payment head: ' . $e->getMessage());
        }
    }

    /**
     * Show soft deleted payment heads
     *
     * @return \Illuminate\Http\Response
     */
    public function trashed()
    {
        try {
            $trashedPayments = InvoicePaymentHead::onlyTrashed()
                ->with(['customer:id,company_name', 'paymentDetails.invoice:id,id as invoice_number,total,created_at,odoo_id'])
                ->orderBy('deleted_at', 'desc')
                ->get();

            return view('vendor.voyager.invoice-payment-heads.trashed', compact('trashedPayments'));
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error loading trashed payment heads: ' . $e->getMessage());
        }
    }

    /**
     * Check if invoice has production orders
     *
     * @param int $invoice_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkInvoiceProductionStatus($invoice_id)
    {
        try {
            // Check if invoice has production orders with new_status = 3
            $hasProductionOrder = DB::table('invoice_details')
                ->join('us_customer_order', 'invoice_details.id', '=', 'us_customer_order.invoice_detail_id')
                ->where('invoice_details.invoice_id', $invoice_id)
                ->where('us_customer_order.new_status', 3)
                ->exists();

            // Get invoice details
            $invoice = DB::table('invoices')
                ->where('id', $invoice_id)
                ->first();

            return response()->json([
                'invoice_id' => $invoice_id,
                'odoo_id' => $invoice ? $invoice->odoo_id : null,
                'has_production_order' => $hasProductionOrder
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get customer invoices with outstanding amounts
     *
     * @param int $customer_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCustomerInvoices($customer_id)
    {
        try {
            $invoices = DB::table('invoices')
                ->select(
                    'invoices.id',
                    'invoices.id as invoice_number',
                    'invoices.total',
                    DB::raw('(SELECT COALESCE(SUM(amount), 0) FROM us_customer_account_payment_status_detail WHERE invoice_id = invoices.id AND deleted_at IS NULL) as paid_amount'),
                    DB::raw('(SELECT heading FROM invoice_details WHERE invoice_id = invoices.id ORDER BY id ASC LIMIT 1) as first_detail_heading')
                )
                ->where('invoices.customer_id', $customer_id)
                ->where('invoices.status', 2)
                ->whereNotIn('invoices.po_num',  ['merge'])
                ->get()
                ->map(function ($invoice) {
                    $remaining = floatval($invoice->total) - floatval($invoice->paid_amount);
                    return [
                        'id' => $invoice->id,
                        'invoice_number' => $invoice->id,
                        'total' => $invoice->total,
                        'paid_amount' => $invoice->paid_amount,
                        'remaining_balance' => number_format($remaining, 2, '.', ''),
                        'first_detail_heading' => $invoice->first_detail_heading
                    ];
                })
                ->filter(function ($invoice) {
                    return floatval($invoice['remaining_balance']) > 0;
                })
                ->values();

            return response()->json($invoices);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get all payment heads as JSON (for AJAX requests)
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPaymentHeads()
    {
        $paymentHeads = InvoicePaymentHead::orderBy('name', 'asc')
            ->get(['id', 'name', 'description']);

        return response()->json([
            'status' => 'success',
            'data' => $paymentHeads
        ]);
    }

    /**
     * Get payment details for a specific payment head
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPaymentDetails($id)
    {
        try {
            $paymentHead = InvoicePaymentHead::with(['paymentDetails' => function ($query) {
                $query->with('invoice.customer');
            }])->findOrFail($id);

            $totalAmount = $paymentHead->paymentDetails->sum('amount');
            $totalCount = $paymentHead->paymentDetails->count();

            return response()->json([
                'status' => 'success',
                'paymentHead' => $paymentHead,
                'totalAmount' => $totalAmount,
                'totalCount' => $totalCount,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get payment heads with pending Odoo invoices
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPendingOdooInvoices()
    {
        try {

            $paymentHeads = InvoicePaymentHead::with([
                'customer:id,company_name',
                'paymentDetails.invoice:id,id as invoice_number,total,created_at,odoo_id',
                'paymentDetails.invoice.invoiceDetail.order:id,invoice_detail_id,new_status'
            ])->orderBy('created_at', 'desc')->get();
            $pendingPayments = [];

            foreach ($paymentHeads as $payment) {
                $hasPendingInvoices = false;
                $pendingDetails = [];

                foreach ($payment->paymentDetails as $detail) {
                    if (!$detail->invoice || !$detail->invoice->odoo_id) {
                        // Check if invoice has production orders with new_status = 3
                        $hasProductionOrder = false;
                        if ($detail->invoice && $detail->invoice->invoiceDetail) {
                            foreach ($detail->invoice->invoiceDetail as $invoiceDetail) {
                                if ($invoiceDetail->order && $invoiceDetail->order->new_status == 3) {
                                    $hasProductionOrder = true;
                                    break;
                                }
                            }
                        }

                        // Include all invoices but mark production status
                        $hasPendingInvoices = true;
                        $pendingDetails[] = [
                            'invoice_id' => $detail->invoice_id,
                            'amount' => $detail->amount,
                            'has_production_order' => $hasProductionOrder,
                            'invoice' => $detail->invoice ? [
                                'id' => $detail->invoice->id,
                                'invoice_number' => $detail->invoice->invoice_number
                            ] : null
                        ];
                    }
                }

                if ($hasPendingInvoices) {
                    $pendingPayments[] = [
                        'id' => $payment->id,
                        'payment_ref' => $payment->formatted_payment_ref,
                        'date_formatted' => date('m-d-Y', strtotime($payment->date)),
                        'customer_name' => $payment->customer ? $payment->customer->company_name : 'N/A',
                        'type' => $payment->type ?? 'New',
                        'total_amount' => $payment->total_amount ?? 0,
                        'remarks' => $payment->remarks,
                        'attachment' => $payment->attachment,
                        'payment_details' => $pendingDetails
                    ];
                }
            }

            return response()->json($pendingPayments);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Update invoice status based on payment
     *
     * @param int $invoiceId
     * @return void
     */
    private function updateInvoiceStatus($invoiceId)
    {
        try {
            $invoice = \App\Models\Invoice::find($invoiceId);
            if (!$invoice) {
                return;
            }

            $sum = 0;
            foreach ($invoice->customer_payment_status_detail as $singlepayment) {
                $sum = $sum + $singlepayment->amount;
            }

            if ($invoice->total <= $sum) {
                $status = 2;
            } elseif ($invoice->total > $sum && $sum != 0) {
                $status = 1;
            } else {
                $status = 0;
            }

            $invoice->payment_status = $status;
            $invoice->save();

            if ((int) $status === 2) {
                try {
                    app(\App\Services\PaymentChaseService::class)->closeIfPaid($invoiceId);
                } catch (\Throwable $e) {
                    \Log::error('Payment chase closeIfPaid failed: ' . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            // Log error but don't break the flow
            \Log::error('Error updating invoice status: ' . $e->getMessage());
        }
    }

    public function paymentHead()
    {

        if (@$_REQUEST['dev'] == 2) {
            $service = new \App\Services\Odoo\AccountPaymentService();
            $fields = $service->getModelFields('account.payment');

            return response()->json($fields);
        }
        if (@$_REQUEST['dev'] == 3) {
            $paymenthead = InvoicePaymentHead::find(4902);
            $this->syncToOdoo($paymenthead);
        }
        $service = new AccountPaymentService();
        $payments = $service->get();

        return response()->json($payments);
    }

    /**
     * Sync payment head to Odoo
     *
     * @param InvoicePaymentHead $paymentHead
     * @return void
     */
    /**
     * Non-developers always sync. Developers may opt out with send_to_odoo=0.
     */
    private function shouldSyncPaymentHeadToOdoo(Request $request): bool
    {
        if (!checkUserRoles('developer')) {
            return true;
        }

        return (int) $request->input('send_to_odoo', 1) === 1;
    }

    private function syncToOdoo($paymentHead)
    {
        if ($paymentHead->id < 4902) {
            return 1;
        }
        if (!isDomainLive()) {
            return;
        }
        // if(checkUserRoles('admin')) {
        //     return;
        // }

        try {
            $paymentHead->load('customer', 'paymentDetails.invoice', 'customerPaymentMethod');

            if (!$paymentHead->customer || !$paymentHead->customer->odoo_id) {
                return;
            }

            $invoices = $paymentHead->paymentDetails
                ->map(fn($detail) => $detail->invoice)
                ->filter(fn($invoice) => $invoice);
            $invoicesIds = "";
            if ($invoices->isEmpty()) {
            } else {
                $invoicesIds = $invoices->pluck('id')->unique()->implode(',');
            }

            $paymentMethod = $paymentHead->customerPaymentMethod;

            $data = [
                'payment_type' => 'inbound',
                'partner_id' => $paymentHead->customer->odoo_id,
                'company_id' => $paymentHead->customer->company->odoo_company_id,
                'journal_id' => $paymentHead->customer->company->odoo_payment_journal_id,
                'currency_id' => 1,
                'date' => date('Y-m-d', strtotime($paymentHead->date)),
                'amount' => (float)$paymentHead->total_amount,
                'ref' => $paymentHead->memo,
                'x_studio_erp_reference' => $invoicesIds,
                'state' => 'draft',
                'payment_reference' => null
            ];

            $data['payment_method_line_id'] = $paymentMethod->odoo_id;

            $service = new AccountPaymentService();
            // ddWithUserId(43,$data,$paymentHead->odoo_id);

            if (@$paymentHead->odoo_id) {
                $response = $service->update($paymentHead->odoo_id, $data);
                // ddWithUserId(43,$response,$data,$paymentHead->odoo_id);
                if (@$response['result'] == true) {
                    $this->attachImage($paymentHead, $service);
                } else {
                    ddWithUserId(43,$response,$data,$paymentHead->odoo_id);
                }
                //                dd($response,$data);
            } else {
                $response = $service->store($data);
                //                dd($response);
                if (@$response['error']) {
                    ddWithUserId(43,$response,$data,$paymentHead);
                }
                if (@$response['result'] ?? false) {
                    $paymentHead->odoo_id = $response['result'];
                    $paymentHead->save();
                    $this->attachImage($paymentHead, $service);
                }
            }
        } catch (\Exception $e) {
            ddWithUserId(43,$e,$paymentHead);
            // Silent fail to prevent breaking main flow
        }
    }
    public function attachImage($paymentHead, $service)
    {
        $attachmentPath = $paymentHead->attachment ?? null;
        $content = '';
        $filename = 'attachment.jpg'; // default fallback

        if ($attachmentPath) {
            $ch = curl_init($attachmentPath);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // follow redirects
            $contentRaw = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($contentRaw !== false && $httpCode === 200) {
                $content = base64_encode($contentRaw);
                $filename = basename(parse_url($attachmentPath, PHP_URL_PATH)) ?: $filename;
            }
        }
        //                    dd($attachmentPath,$content);

        $attachmentData = [
            'name'       => $filename,
            'datas'      => $content,
            'res_model'  => 'account.payment',
            'res_id'     => $paymentHead->odoo_id,
            'type'       => 'binary',
        ];
        if ($paymentHead->attachment_odoo_id == null) {
            $response = $service->attach($attachmentData);
            $paymentHeadnew = InvoicePaymentHead::find($paymentHead->id);
            $paymentHeadnew->attachment_odoo_id = $response['result'] ?? null;
            $paymentHeadnew->save();
        } else {
            $response = $service->updateAttachment($paymentHead->attachment_odoo_id, $attachmentData);
        }
    }

    /**
     * Build reference string from payment head
     *
     * @param InvoicePaymentHead $paymentHead
     * @return string
     */
    private function buildRef($paymentHead)
    {
        $ref = $paymentHead->payment_ref ?? '';

        if ($paymentHead->memo) {
            $ref = $ref ? $ref . ' - ' . $paymentHead->memo : $paymentHead->memo;
        }

        if ($paymentHead->remarks) {
            $ref = $ref ? $ref . ' - ' . $paymentHead->remarks : $paymentHead->remarks;
        }

        return $ref;
    }

    /**
     * Manually sync payment head to Odoo (for testing/debugging)
     *
     * @param int $payment_head_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeToOdoo($payment_head_id)
    {
        try {
            $paymentHead = InvoicePaymentHead::with('customer', 'paymentDetails.invoice')->findOrFail($payment_head_id);
            $this->syncToOdoo($paymentHead);

            return response()->json([
                'success' => true,
                'message' => 'Payment synced to Odoo successfully',
                'odoo_id' => $paymentHead->odoo_id,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error syncing payment to Odoo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Options for payment-head sale_rep: customer's sale_representative (default)
     * plus bd_id when set. Optionally keep a previously saved sale_rep visible.
     */
    private function paymentHeadSaleRepsForCustomer($customerId, $includeUserId = null)
    {
        $customer = Customer::query()
            ->with(['representative_name:id,name', 'bd_user:id,name'])
            ->find($customerId);

        if (!$customer) {
            return collect();
        }

        $options = collect();
        $saleRepId = (int) ($customer->sale_representative ?? 0);
        $bdId = (int) ($customer->bd_id ?? 0);

        if ($saleRepId > 0 && $customer->representative_name) {
            $options->push((object) [
                'id' => $customer->representative_name->id,
                'name' => $customer->representative_name->name . ' (Sale Rep)',
                'is_default' => true,
            ]);
        }

        if ($bdId > 0 && $bdId !== $saleRepId && $customer->bd_user) {
            $options->push((object) [
                'id' => $customer->bd_user->id,
                'name' => $customer->bd_user->name . ' (BD)',
                'is_default' => false,
            ]);
        }

        $includeUserId = (int) $includeUserId;
        if ($includeUserId > 0 && !$options->contains(function ($row) use ($includeUserId) {
            return (int) $row->id === $includeUserId;
        })) {
            $current = User::query()->select('id', 'name')->find($includeUserId);
            if ($current) {
                $options->push((object) [
                    'id' => $current->id,
                    'name' => $current->name,
                    'is_default' => false,
                ]);
            }
        }

        return $options->values();
    }

    /**
     * Allow only customer sale_representative or bd_id as sale_rep override.
     */
    private function resolvePaymentHeadSaleRep(?Customer $customer, int $requestedSaleRepId): ?int
    {
        if (!$customer) {
            return null;
        }

        $allowed = array_values(array_filter([
            (int) ($customer->sale_representative ?? 0),
            (int) ($customer->bd_id ?? 0),
        ]));

        if ($requestedSaleRepId > 0 && in_array($requestedSaleRepId, $allowed, true)) {
            return $requestedSaleRepId;
        }

        return (int) ($customer->sale_representative ?? 0) ?: null;
    }

    public function updateReferralPercentage($paymentHeadId)
    {
        $payments = UsCustomerAccountPaymentStatusDetail::where("payment_head_id", $paymentHeadId)->get();
        foreach ($payments as $payment) {
            $invoice = $payment->invoice;
            if (!$invoice) continue;
            $customer = $invoice->customer;
            if (!$customer) continue;
            $referralCommission = $invoice->commision_percentage;
            if (!$referralCommission) continue;
            $amount_received = $payment->amount;
            if ($referralCommission) {
                $commissionAmount = $amount_received * ($referralCommission / 100);
                $commisionLog = ReferralCommissionLog::where("payment_id", $payment->id)->first() ?? new ReferralCommissionLog();
                $commisionLog->referral_id = $customer->referral_id;
                $commisionLog->amount = $commissionAmount;
                $commisionLog->payment_id = $payment->id;
                $commisionLog->commission = $referralCommission;
                $commisionLog->date = $payment->payment_date;
                $commisionLog->save();
            }
        }
    }

    public function syncWithOdoo($id)
    {
        $paymentHead = InvoicePaymentHead::find($id);
        $this->syncToOdoo($paymentHead);
        return response()->json(['success' => true, 'message' => 'Payment synced with Odoo successfully']);
    }

    public function verify($id)
    {
        // return response()->json([
        //         'success' => false,
        //         'message' => 'Unauthorized: Only admin users can verify payments.',
        //     ], 403);
        if (!checkUserRoles('admin','accountant')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Only admin users can verify payments.',
            ], 403);
        }

        DB::beginTransaction();
        try {
            $paymentHead = InvoicePaymentHead::findOrFail($id);

            if ((bool) $paymentHead->is_verified) {
                return response()->json([
                    'success' => true,
                    'message' => 'Payment is already verified.',
                    'already_verified' => true,
                ]);
            }

            $paymentHead->is_verified = 1;
            $paymentHead->verified_by = auth()->id();
            $paymentHead->verified_at = now();
            $paymentHead->save();

            $hasNonSampleInvoice = $paymentHead->paymentDetails->some(function($detail) {
                return $detail->invoice->sample == 0;
            });

            // check if first payment date column is null in customers table then update
            $customer = Customer::find($paymentHead->customer_id);
            if($customer->first_payment_date == null && $hasNonSampleInvoice) {
                $customer->first_payment_date = $paymentHead->date;
                $customer->first_payment = (int)$paymentHead->total_amount;
                $customer->save();
            }
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payment verified successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error verifying payment: ' . $e->getMessage(),
            ], 500);
        }
    }
}
