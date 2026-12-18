<?php

namespace App\Http\Controllers\UsCustomers;

use App\Models\Contact;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerOwnerTransfer;
use App\Models\CustomerShipTo;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\WorldCity;
use App\Models\WorldCountry;
use App\Referral;
use App\Services\CustomerBdEditAccessService;
use App\Services\Zoho\ZohoCustomerService;
use App\State;
use App\WorldState;
use App\Status;
use App\Traits\Customer_Lead;
use App\Traits\TwilioHelper;
use App\TwilioContact;
use App\UserUser;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use App\Traits\CustomerLedger;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsCustomerController extends Controller
{
    use Customer_Lead;

    protected $custom_tabs;

    private const COLORWING_COMPANY_ID = 2;

    private const PRINT247_COMPANY_ID = 1;

    private const CLONE_CUSTOMER_FIELDS = [
        'name',
        'last_name',
        'company_name',
        'phone_no',
        'email',
        'address',
        'city',
        'state',
        'zipcode',
        'website',
        'type',
        'country_id',
        'currency_id',
        'street',
        'whatsapp',
        'mobile',
        'lookup',
        'terms',
        'customer_type',
        'zoho_lead_source',
        'zoho_tags',
        'lead_source',
        'tags',
        'customer_lead_source',
        'referral_id',
        'referral_commission',
        'status_active',
    ];

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    use CustomerLedger, TwilioHelper;

    public function __construct()
    {
        $this->custom_tabs = ["pending", "approve", "all"];
        $this->middleware(function ($request, $next) {
            if (checkUserRoles("admin")) {
                // Insert Dispute after Approve for admins only
                $tabs = $this->custom_tabs;
                $approveIdx = array_search('approve', $tabs, true);
                if ($approveIdx === false) {
                    $tabs[] = 'dispute';
                } else {
                    array_splice($tabs, $approveIdx + 1, 0, ['dispute']);
                }
                $this->custom_tabs = $tabs;
            }
            if (checkUserRoles("developer")) {
                $this->custom_tabs[] = "pending_odoo";
            }
            if (checkUserRoles("admin", "accountant")) {
                $this->custom_tabs[] = "payment_term";
            }
            return $next($request);
        });
    }


    public function index()
    {
        if (checkUserRoles('admin')) {
            $this->ensureCloneCustomerRole();
        }

        $tabs = $this->custom_tabs;
        if (checkUserRoles("admin", "accountant") && !in_array("payment_term", $tabs, true)) {
            $tabs[] = "payment_term";
            $this->custom_tabs = $tabs;
        }

        $columns = ["rep", "id", "company"];
        if (checkUserRoles("admin")) {
            $columns[] = "match";
        }
        // Payment-term columns (visible only on Payment Term tab)
        if (checkUserRoles("admin", "accountant")) {
            $columns[] = "payment_term";
            $columns[] = "schedule";
            $columns[] = "credit_limit";
            $columns[] = "contract";
        }
        $columns = array_merge($columns, ["name", "phone", "email", "city", "state", "zip_code", "status"]);
        if (checkUserRoles("admin")) {
            $columns[] = "odoo_id";
            $columns[] = "zoho_id";
        }
        $columns = array_merge($columns, ["actions"]);

        $paymentTermTabs = [];
        if (checkUserRoles("admin", "accountant")) {
            $termQuery = \App\PaymentTerm::query()->orderBy('id');
            $termCols = ['id', 'name', 'payment_type', 'status'];
            if (\Illuminate\Support\Facades\Schema::hasColumn('payment_terms', 'customer_display_name')) {
                $termCols[] = 'customer_display_name';
            }
            $paymentTermTabs = $termQuery->get($termCols)
                ->map(function ($term) {
                    $label = trim((string) ($term->customer_display_name ?? '')) ?: trim((string) ($term->name ?? ''));
                    return [
                        'id' => (int) $term->id,
                        'name' => $label !== '' ? $label : ('Term #' . $term->id),
                        'active' => (int) $term->status === 1,
                    ];
                })
                ->values()
                ->all();
        }

        $selectedTab = "approved";

        return view('vendor.voyager.us_customers.browse', compact('tabs', 'columns', 'selectedTab', 'paymentTermTabs'));
    }

    /**
     * Export customers who had at least 1 order go to production in the last 1 year.
     * Columns: Name, Company Name, Term.
     */
    public function exportOrderedCustomersCsv(): StreamedResponse
    {
        abort_unless(Auth::user()->hasRole('admin'), 403);

        $fromDate = Carbon::now()->subYear()->startOfDay();

        $ecommerceRepIds = User::whereHas('roles', function ($q) {
            $q->where('name', 'e_com_user');
        })->pluck('id')->toArray();

        $customers = Customer::query()
            ->with(['paymentTerm:id,name'])
            ->when(!empty($ecommerceRepIds), function ($query) use ($ecommerceRepIds) {
                $query->where(function ($q) use ($ecommerceRepIds) {
                    $q->whereNull('sale_representative')
                        ->orWhereNotIn('sale_representative', $ecommerceRepIds);
                });
            })
            ->whereHas('customer_order_latest', function ($q) use ($fromDate) {
                $q->where('new_status', 3)
                    ->where(function ($dateQ) use ($fromDate) {
                        $dateQ->where('created_at', '>=', $fromDate)
                            ->orWhere('job_date', '>=', $fromDate->toDateString());
                    });
            })
            ->orderBy('company_name')
            ->orderBy('name')
            ->get(['id', 'name', 'last_name', 'company_name', 'terms']);

        $filename = 'sales-customers-production-1-year-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($customers) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'Company Name', 'Term']);

            foreach ($customers as $customer) {
                $name = trim(($customer->name ?? '') . ' ' . ($customer->last_name ?? ''));
                fputcsv($out, [
                    $name !== '' ? $name : 'N/A',
                    $customer->company_name ?? 'N/A',
                    optional($customer->paymentTerm)->name ?? 'N/A',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function getCustomersDataTable(Request $request, $tab)
    {
        $tab = $request->tab;
        $user = Auth::user();
        $userIds = [];

        if ($user->hasRole('sale-head')) {
            $userIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
        }
        $userIds[] = $user->id;
        $query = Customer::with(['representative_name:id,name,color,whatsapp', 'bd_user:id,name', 'dynamicStatus:id,title,slug', 'paymentTerm'])
            ->when(checkUserRoles('sales', 'sale-head'), function ($query) use ($userIds) {
                return $query->where(function ($q) use ($userIds) {
                    $q->whereIn('sale_representative', $userIds)
                        ->orWhereIn('bd_id', $userIds);
                });
            })->whereIn('company_id', getCompanyIdForAccountantRole());

        $departmentFilter = $request->input('department_filter', 'all');
        if (!in_array($departmentFilter, ['all', 'sales', 'ecom'], true)) {
            $departmentFilter = 'all';
        }
        if (in_array($departmentFilter, ['sales', 'ecom'], true)) {
            if ($departmentFilter === 'sales') {
                $departmentSaleRepIds = User::whereHas('roles', function ($q) {
                    $q->where('name', 'active_agents')->where('name', '!=', 'e_com_user');
                })->pluck('id')->toArray();
            } else {
                $departmentSaleRepIds = User::whereHas('roles', function ($q) {
                    $q->where('name', 'e_com_user');
                })->pluck('id')->toArray();
            }
            $query->whereIn('sale_representative', $departmentSaleRepIds ?: [0]);
        }

        $customerFilter = $request->input('customer_filter');
        if (!empty($customerFilter) && $customerFilter !== 'all') {
            $query->where('id', (int) $customerFilter);
        }

        $dateRange = null;
        if (checkUserRoles('admin')) {
            $representativeFilter = $request->input('representative_filter');
            if (!empty($representativeFilter) && $representativeFilter !== 'all') {
                $query->where('sale_representative', (int) $representativeFilter);
            }

            $dateFilters = dateFilters();
            $dateFilter = $request->input('date_filter', 'last_30_days');
            if ($dateFilter === 'custom') {
                $fromDate = $request->input('from_date');
                $toDate = $request->input('to_date');
                if ($fromDate && $toDate && strtotime($toDate) >= strtotime($fromDate)) {
                    $dateRange = [
                        Carbon::parse($fromDate)->startOfDay()->format('Y-m-d H:i:s'),
                        Carbon::parse($toDate)->endOfDay()->format('Y-m-d H:i:s'),
                    ];
                } else {
                    $dateRange = $dateFilters['last_30_days'] ?? $dateFilters[array_key_first($dateFilters)];
                }
            } elseif ($dateFilter && $dateFilter !== 'all' && isset($dateFilters[$dateFilter])) {
                $dateRange = $dateFilters[$dateFilter];
            }
            if ($dateRange) {
                $query->whereBetween('created_at', $dateRange);
            }
        }

        $overAllTotal = (clone $query)->get();
        $overAllCounts = [];
        $paymentTermCounts = [];
        $disputeCounts = [];
        $duplicateEmailCounts = [];
        $duplicatePhoneCounts = [];
        $disputeEmailValues = [];
        $disputePhoneValues = [];
        $disputeBothIds = [];
        $duplicateBothCounts = [];
        $disputeBothCustomers = collect();
        $canSeeDispute = checkUserRoles('admin');

        if ($canSeeDispute) {
            // Prefix keys so PHP does not cast numeric phones to int array keys
            // (that broke Collection::get() and showed "Phone ×0").
            $duplicateEmailGroups = $overAllTotal
                ->filter(function ($customer) {
                    return trim((string) ($customer->email ?? '')) !== '';
                })
                ->groupBy(function ($customer) {
                    return 'e:' . strtolower(trim((string) $customer->email));
                })
                ->filter(function ($group) {
                    return $group->count() > 1;
                });
            $duplicatePhoneGroups = $overAllTotal
                ->filter(function ($customer) {
                    return trim((string) ($customer->phone_no ?? '')) !== '';
                })
                ->groupBy(function ($customer) {
                    return 'p:' . trim((string) $customer->phone_no);
                })
                ->filter(function ($group) {
                    return $group->count() > 1;
                });
            // Same email + same phone on more than one customer
            $duplicateBothGroups = $overAllTotal
                ->filter(function ($customer) {
                    return trim((string) ($customer->email ?? '')) !== ''
                        && trim((string) ($customer->phone_no ?? '')) !== '';
                })
                ->groupBy(function ($customer) {
                    return 'ep:' . strtolower(trim((string) $customer->email))
                        . '|' . trim((string) $customer->phone_no);
                })
                ->filter(function ($group) {
                    return $group->count() > 1;
                });

            foreach ($duplicateEmailGroups as $key => $group) {
                $duplicateEmailCounts[(string) $key] = $group->count();
            }
            foreach ($duplicatePhoneGroups as $key => $group) {
                $duplicatePhoneCounts[(string) $key] = $group->count();
            }
            foreach ($duplicateBothGroups as $key => $group) {
                $duplicateBothCounts[(string) $key] = $group->count();
            }

            $disputeEmailCustomers = $overAllTotal->filter(function ($customer) use ($duplicateEmailCounts) {
                $emailKey = 'e:' . strtolower(trim((string) ($customer->email ?? '')));
                return trim((string) ($customer->email ?? '')) !== ''
                    && isset($duplicateEmailCounts[$emailKey]);
            });
            $disputePhoneCustomers = $overAllTotal->filter(function ($customer) use ($duplicatePhoneCounts) {
                $phoneKey = 'p:' . trim((string) ($customer->phone_no ?? ''));
                return trim((string) ($customer->phone_no ?? '')) !== ''
                    && isset($duplicatePhoneCounts[$phoneKey]);
            });
            $disputeBothCustomers = $duplicateBothGroups->flatten(1)->unique('id')->values();
            $disputeBothIds = $disputeBothCustomers->pluck('id')->map(function ($id) {
                return (int) $id;
            })->values()->all();

            $disputeCounts = [
                'both' => $disputeBothCustomers->count(),
                'email' => $disputeEmailCustomers->count(),
                'phone' => $disputePhoneCustomers->count(),
            ];

            $disputeEmailValues = $duplicateEmailGroups->map(function ($group) {
                return $group->pluck('email')->filter()->map(function ($email) {
                    return (string) $email;
                })->unique()->values()->all();
            })->flatten()->unique()->values()->all();
            $disputePhoneValues = $duplicatePhoneGroups->map(function ($group) {
                return $group->pluck('phone_no')->filter()->map(function ($phone) {
                    return (string) $phone;
                })->unique()->values()->all();
            })->flatten()->unique()->values()->all();
        }

        foreach ($this->custom_tabs as $__tab) {
            if ($__tab == "pending") {
                $counts = $overAllTotal->where('erp_update', 0);
            } else if ($__tab == "approve") {
                $counts = $overAllTotal->where('erp_update', 1);
            } else if ($__tab == "pending_odoo") {
                $counts = $overAllTotal->whereNull('odoo_id');
            } else if ($__tab == "payment_term" || $__tab == "credit") {
                $counts = $overAllTotal->filter(function ($customer) {
                    return !empty($customer->terms);
                });
            } else if ($__tab == "dispute") {
                $counts = $disputeBothCustomers;
            } else if ($__tab == "all") {
                $counts = $overAllTotal;
            } else {
                $counts = collect();
            }
            $overAllCounts[$__tab] = $counts->count();
        }

        if (checkUserRoles('admin', 'accountant')) {
            $paymentTermCounts['all'] = $overAllTotal->filter(function ($customer) {
                return !empty($customer->terms);
            })->count();
            foreach ($overAllTotal->groupBy(function ($c) {
                return (int) ($c->terms ?? 0);
            }) as $termId => $group) {
                if ((int) $termId > 0) {
                    $paymentTermCounts[(string) $termId] = $group->count();
                }
            }
        }

        // Apply tab filter
        switch ($tab) {
            case 'pending':
                $query->where('erp_update', 0);
                break;
            case 'approve':
                $query->where('erp_update', 1);
                break;
            case 'pending_odoo':
                $query->whereNull('odoo_id');
                break;
            case 'dispute':
                if (!$canSeeDispute) {
                    $query->whereRaw('1 = 0');
                    break;
                }
                $disputeType = strtolower((string) $request->input('dispute_type', 'both'));
                if ($disputeType === 'email') {
                    if (empty($disputeEmailValues)) {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->whereIn('email', $disputeEmailValues);
                    }
                } elseif ($disputeType === 'phone') {
                    if (empty($disputePhoneValues)) {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->whereIn('phone_no', $disputePhoneValues);
                    }
                } else {
                    // Default: same email AND same phone duplicated together
                    if (empty($disputeBothIds)) {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->whereIn('id', $disputeBothIds);
                    }
                }
                break;
            case 'payment_term':
            case 'credit':
                if (!checkUserRoles('admin', 'accountant')) {
                    $query->whereRaw('1 = 0');
                    break;
                }
                $termId = (int) $request->input('payment_term_id', 0);
                if ($termId > 0) {
                    $query->where('terms', $termId);
                } else {
                    $query->whereNotNull('terms')->where('terms', '!=', 0);
                }
                break;
            case 'all':
            default:
                // No additional filter for all
                break;
        }
        $totalRecords = (clone $query)->count();

        // Search functionality
        if ($request->filled('search.value')) {
            $searchValue = $request->input('search.value');
            $query->where(function ($q) use ($searchValue) {
                $q->where('id', '=', $searchValue)
                    ->orWhere('company_name', 'LIKE', "%{$searchValue}%")
                    ->orWhere('name', 'LIKE', "%{$searchValue}%")
                    ->orWhere('lookup', 'LIKE', "%{$searchValue}%")
                    ->orWhere('last_name', 'LIKE', "%{$searchValue}%")
                    ->orWhere('phone_no', 'LIKE', "%{$searchValue}%")
                    ->orWhere('email', 'LIKE', "%{$searchValue}%")
                    ->orWhere('city', 'LIKE', "%{$searchValue}%")
                    ->orWhere('state', 'LIKE', "%{$searchValue}%")
                    ->orWhere('zipcode', 'LIKE', "%{$searchValue}%")
                    ->orWhere('zoho_ref_id', 'LIKE', "%{$searchValue}%")
                    // Search by status (Active/DeActivate based on status_active field)
                    ->orWhere(function ($statusQuery) use ($searchValue) {
                        if (stripos($searchValue, 'active') !== false) {
                            $statusQuery->where('status_active', 1);
                        } elseif (stripos($searchValue, 'deactivate') !== false || stripos($searchValue, 'inactive') !== false) {
                            $statusQuery->where('status_active', 0);
                        }
                    })
                    // Search for "New" customers (created this month)
                    ->orWhere(function ($newQuery) use ($searchValue) {
                        if (stripos($searchValue, 'new') !== false) {
                            $newQuery->where('status_active', 1)
                                ->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [date('Y-m')]);
                        }
                    })
                    ->orWhereHas('representative_name', function ($repQuery) use ($searchValue) {
                        $repQuery->where('name', 'LIKE', "%{$searchValue}%");
                    })
                    ->orWhereHas('dynamicStatus', function ($statusQuery) use ($searchValue) {
                        $statusQuery->where('title', 'LIKE', "%{$searchValue}%");
                    });
            });
        }
        $filteredRecords = (clone $query)->count();

        // Column sorting
        $columns = ['id', 'company_name', 'name', 'phone_no', 'email', 'city', 'state', 'zipcode', 'status_active', 'created_at'];
        if ($request->filled('order.0.column') && isset($columns[$request->input('order.0.column')])) {
            $column = $columns[$request->input('order.0.column')];
            $direction = $request->input('order.0.dir', 'asc');

            // Handle special sorting for status field
            if ($column === 'status_active') {
                $query->orderBy('status_active', $direction);
            } elseif ($column === 'created_at') {
                $query->orderBy('created_at', $direction);
            } else {
                $query->orderBy($column, $direction);
            }
        } elseif ($tab === 'dispute') {
            // Keep duplicate groups together (email first, then phone)
            $query->orderByRaw("CASE WHEN email IS NULL OR TRIM(email) = '' THEN 1 ELSE 0 END")
                ->orderBy('email')
                ->orderByRaw("CASE WHEN phone_no IS NULL OR TRIM(phone_no) = '' THEN 1 ELSE 0 END")
                ->orderBy('phone_no')
                ->orderBy('id', 'desc');
        } else {
            $query->orderBy('id', 'desc');
        }


        // Pagination
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        $query->skip($start)->take($length);

        $customers = $query->get();
        $print247Clones = $this->print247CloneMap(
            $customers->pluck('id')->map(function ($id) {
                return (int) $id;
            })->all()
        );

        $canSeeCreditCols = checkUserRoles('admin', 'accountant');
        $hasPolicyProofCol = $canSeeCreditCols
            && \Illuminate\Support\Facades\Schema::hasColumn('customers', 'policy_proof');

        $data = [];
        foreach ($customers as $customer) {
            $emailRaw = trim((string) ($customer->email ?? ''));
            $phoneRaw = trim((string) ($customer->phone_no ?? ''));
            $emailKey = 'e:' . strtolower($emailRaw);
            $phoneKey = 'p:' . $phoneRaw;
            $emailGroupCount = (int) ($duplicateEmailCounts[$emailKey] ?? 0);
            $phoneGroupCount = (int) ($duplicatePhoneCounts[$phoneKey] ?? 0);
            $bothKey = ($emailRaw !== '' && $phoneRaw !== '')
                ? ('ep:' . strtolower($emailRaw) . '|' . $phoneRaw)
                : '';
            $bothGroupCount = $bothKey !== '' ? (int) ($duplicateBothCounts[$bothKey] ?? 0) : 0;
            $matchBadges = [];
            if ($bothGroupCount > 1) {
                $matchBadges[] = '<span class="label label-danger" title="Same email and phone on multiple customers">'
                    . 'Both ×' . $bothGroupCount . '</span>';
            } else {
                if ($emailGroupCount > 1) {
                    $matchBadges[] = '<span class="label label-warning" title="Duplicate email group">'
                        . 'Email ×' . $emailGroupCount . '</span>';
                }
                if ($phoneGroupCount > 1) {
                    $matchBadges[] = '<span class="label label-danger" title="Duplicate phone group">'
                        . 'Phone ×' . $phoneGroupCount . '</span>';
                }
            }
            $matchHtml = $matchBadges
                ? '<div style="display:flex;flex-wrap:wrap;gap:4px;">' . implode('', $matchBadges) . '</div>'
                : '<span style="color:#9ca3af;">-</span>';

            $singleRow = [
                'rep' => getUserProfileIcon($customer->representative_name),
                'id' => $customer->id,
                'company' => $customer->company_name,
                'match' => $matchHtml,
                'name' => $customer->name . ' ' . $customer->last_name,
                'phone' => $customer->phone_no,
                'email' => $customer->email,
                'city' => str_limit($customer->city, 30),
                'state' => $customer->state,
                'zip_code' => $customer->zipcode,
                'status' => $customer->status_active == 1 ?
                    '<span style="font-weight: bolder;color: green">Active' .
                    (date("Y-m", strtotime($customer->created_at)) == date("Y-m") ? ' / New' : '') . '</span>' :
                    '<span style="font-weight: bolder;color: red">DeActivate</span>',
                'actions' => $this->getCustomerActionButtons($customer, $print247Clones[(int) $customer->id] ?? null),
            ];

            if (checkUserRoles("admin")) {
                $singleRow['odoo_id'] = $customer->odoo_id;
                $singleRow['zoho_id'] = $customer->zoho_ref_id;
            }

            // Credit fields always present for admin/accountant (UI hides them off Credit tab)
            if ($canSeeCreditCols) {
                $term = $customer->paymentTerm;
                $termName = $term
                    ? trim((string) ($term->customer_display_name ?: $term->name))
                    : '-';

                $schedule = '-';
                if ($term) {
                    if (method_exists($term, 'scheduleSummary')) {
                        $summary = trim((string) $term->scheduleSummary());
                        if ($summary !== '') {
                            $schedule = $summary;
                        }
                    }
                    if ($schedule === '-') {
                        $days = $term->after_ship_credit_days ?: $term->due_days;
                        $prodPct = method_exists($term, 'productionPercentRequired')
                            ? (float) $term->productionPercentRequired()
                            : 0;
                        $bits = [];
                        if ($prodPct > 0) {
                            $bits[] = rtrim(rtrim(number_format($prodPct, 2, '.', ''), '0'), '.') . '%';
                        }
                        if ($days) {
                            $bits[] = $days . ' days';
                        }
                        if ($bits) {
                            $schedule = implode(' · ', $bits);
                        }
                    }
                }

                $limit = getCustomerCreditLimit($customer);
                $limitLabel = $limit !== null ? '$' . number_format($limit, 2) : 'No cap';

                $contractHtml = '<span style="color:#9ca3af;">-</span>';
                $proofUrl = $hasPolicyProofCol ? ($customer->policy_proof ?? null) : null;
                if (!empty($proofUrl)) {
                    $contractHtml = '<a href="' . e($proofUrl) . '" target="_blank" rel="noopener" class="btn btn-xs btn-info">'
                        . '<i class="voyager-eye"></i> View</a>';
                }

                $singleRow['payment_term'] = '<span style="font-weight:600">' . e($termName) . '</span>';
                $singleRow['schedule'] = e($schedule);
                $singleRow['credit_limit'] = '<span style="font-weight:600;color:#0f766e">' . e($limitLabel) . '</span>';
                $singleRow['contract'] = $contractHtml;
            }

            $data[] = $singleRow;
        }

        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
            'overAllCounts' => $overAllCounts,
            'paymentTermCounts' => $paymentTermCounts,
            'disputeCounts' => $disputeCounts,
        ]);
    }

    /**
     * Get customer action buttons HTML
     */
    private function getCustomerActionButtons($customer, ?array $print247Clone = null)
    {
        $buttons = '<div class="dropdown">';
        $buttons .= '<button class="btn btn-primary dropdown-toggle" type="button" data-toggle="dropdown" aria-expanded="false">';
        $buttons .= 'Actions <span class="caret"></span>';
        $buttons .= '</button>';
        $buttons .= '<ul class="dropdown-menu">';

        if (checkUserRoles("admin", "supervisor", "sales", "accountant")) {
            $buttons .= '<li><a href="' . url("admin/us-customers/{$customer->id}") . '" style="text-decoration: none;background: #ffc107;color:white; font-size: 12px;padding: 5px 7px"><i class="voyager-eye"></i> <span>View</span></a></li>';
            if (checkUserRoles("admin")) {
                $buttons .= '<li><a href="javascript:void(0);" class="view-customer-summary-btn" data-customer-id="' . $customer->id . '" data-customer-name="' . htmlspecialchars($customer->company_name ?? 'N/A') . '" style="text-decoration: none;background: #28a745;color:white; font-size: 12px;padding: 5px 7px"><i class="voyager-bar-chart"></i> <span>Summary Report</span></a></li>';
            }
            if (checkUserRoles("admin")) {
                $productionLink = \Illuminate\Support\Facades\URL::signedRoute('customer.production-orders.public', ['customer' => $customer->id]);
                $buttons .= '<li><a href="' . e($productionLink) . '" target="_blank" rel="noopener" title="Open link: orders in production, not delivered" style="text-decoration: none;background: #ea580c;color:white; font-size: 12px;padding: 5px 7px"><i class="voyager-world"></i> <span>Production Orders Link</span></a></li>';
            }
            if (checkUserRoles("admin", "supervisor", "sales") && $this->hasCustomerEditAccess($customer)) {
                $buttons .= '<li><a href="' . url("admin/us-customers/{$customer->id}/edit") . '" style="text-decoration: none;background: blue;color:white; font-size: 12px;padding: 5px 7px"><i class="voyager-plus"></i><span>Add Ship To</span></a></li>';
            }

            if (Auth::user()->role->name == 'admin') {
                $buttons .= '<li><a href="' . url("admin/customer/{$customer->id}/report") . '" style="text-decoration: none;background: blue;color:white; font-size: 12px;padding: 5px 7px"><i class="voyager-plus"></i> <span>Report</span></a></li>';

                if ($customer->odoo_id == null) {
                    $buttons .= '<li><a data-id="' . $customer->id . '" class="sync-in-odoo" style="text-decoration: none;background: #0e989c;color:white; font-size: 12px;padding: 5px 7px;cursor:pointer;"><span>Sync In Odoo</span></a></li>';
                }
            }

            if (checkUserRoles("admin", "supervisor", "sales", "accountant") && $this->hasCustomerEditAccess($customer)) {
                $buttons .= '<li><a href="' . url("admin/us-customers/{$customer->id}/customer_edit") . '" style="text-decoration: none;background: blue;color:white; font-size: 12px;padding: 5px 7px" class="btn btn-success"><i class="voyager-edit"></i> <span>Edit</span></a></li>';
            }
        }

        if ($this->canTransferCustomerOwner()) {
            $currentOwnerId = (int) ($customer->sale_representative ?? 0);
            $currentOwnerName = optional($customer->representative_name)->name ?: 'Unassigned';
            $company = htmlspecialchars($customer->company_name ?? ('Customer #' . $customer->id), ENT_QUOTES, 'UTF-8');
            $ownerNameEsc = htmlspecialchars($currentOwnerName, ENT_QUOTES, 'UTF-8');
            $buttons .= '<li><a href="javascript:void(0);" class="transfer-customer-owner-btn"'
                . ' data-customer-id="' . (int) $customer->id . '"'
                . ' data-company="' . $company . '"'
                . ' data-current-owner-id="' . $currentOwnerId . '"'
                . ' data-current-owner-name="' . $ownerNameEsc . '"'
                . ' style="text-decoration: none;background: #7c3aed;color:white; font-size: 12px;padding: 5px 7px">'
                . '<i class="voyager-people"></i> <span>Transfer Owner</span></a></li>';
        }

        if ($this->canCloneColorwingCustomer() && (int) $customer->company_id === self::COLORWING_COMPANY_ID) {
            $synced = $print247Clone && !empty($print247Clone['zoho_ref_id']);
            if (!$synced) {
                $mode = $print247Clone ? 'retry' : 'clone';
                $label = $print247Clone ? 'Retry CRM Sync' : 'Clone to Print247';
                $company = htmlspecialchars($customer->company_name ?? ('Customer #' . $customer->id), ENT_QUOTES, 'UTF-8');
                $buttons .= '<li><a href="javascript:void(0);" class="clone-print247-btn"'
                    . ' data-customer-id="' . (int) $customer->id . '"'
                    . ' data-company="' . $company . '"'
                    . ' data-mode="' . $mode . '"'
                    . ' style="text-decoration: none;background: #0f766e;color:white; font-size: 12px;padding: 5px 7px">'
                    . '<i class="voyager-documentation"></i> <span>' . $label . '</span></a></li>';
            }
        }

        $buttons .= '</ul>';
        $buttons .= '</div>';

        // Add status dropdown if user has permission
        // if (checkUserRoles("admin", "supervisor", "sales")) {
        //     $buttons .= '<div class="btn-group pull-right des" style="margin-top: 5px;">';
        //     $buttons .= '<button type="button" style="color: white;background: grey;padding: 2px 2px 3px 10px;margin: -1px;" class="btn btn-sm btn-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Select Status</button>';
        //     $buttons .= '<div class="dropdown-menu">';

        //     $statuses = Status::all();
        //     foreach ($statuses as $status) {
        //         if (Auth::user()->role->name == 'sales') {
        //             if ($status->slug == 'inactive') {
        //                 $buttons .= '<a data-id="' . $customer->id . '" data-browse="' . ($customer->dynamicStatus ? $customer->dynamicStatus->slug : '') . '" data-action="' . $status->slug . '" class="updatecustomerstatus" style="text-decoration: none; font-size: 10px; display:flex; border-radius: 5px; color: white; font-weight: 600;cursor: pointer; background: #6e8f8f; padding: 5px 10px; gap: 5px; margin: 4px 10px; align-items: center;"><i class="voyager-edit" style="display: flex;"></i><span>' . $status->title . '</span></a>';
        //             }
        //         } else {
        //             $buttons .= '<a data-id="' . $customer->id . '" data-browse="' . ($customer->dynamicStatus ? $customer->dynamicStatus->slug : '') . '" data-action="' . $status->slug . '" class="updatecustomerstatus" style="text-decoration: none; font-size: 10px; display:flex; border-radius: 5px; color: white; font-weight: 600;cursor: pointer; background: #6e8f8f; padding: 5px 10px; gap: 5px; margin: 4px 10px; align-items: center;"><i class="voyager-edit" style="display: flex;"></i><span>' . $status->title . '</span></a>';
        //         }
        //     }

        //     $buttons .= '</div>';
        //     $buttons .= '</div>';
        // }

        return $buttons;
    }


    public function getTabData(Request $request, $tab)
    {
        $user = Auth::user();
        $userIds = [];
        if ($user->hasRole('sale-head')) {
            $userIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
        }
        $userIds[] = $user->id;

        $allCustomers = Customer::with('representative_name')
            ->when(checkUserRoles('sales', 'sale-head'), function ($query) use ($userIds) {
                return $query->where(function ($q) use ($userIds) {
                    $q->whereIn('sale_representative', $userIds)
                        ->orWhereIn('bd_id', $userIds);
                });
            })->orderBy("id", "desc")->get();
        $pending = $allCustomers->where('erp_update', 0);
        $approve = $allCustomers->where('erp_update', 1);
        $pending_odoo = $allCustomers->where('odoo_id', null);
        $all = $allCustomers;
        $customers = compact("pending", "approve", "pending_odoo", "all");
        $data = @$customers[$tab];
        $statuses = Status::all();
        $counts = [
            "pending" => $pending->count(),
            "approve" => $approve->count(),
            "pending_odoo" => $pending_odoo->count(),
            "all" => $all->count(),
        ];
        $html = view('vendor.voyager.us_customers.table', compact('customers', 'tab', 'user', 'data', 'statuses'))->render();
        return compact("html", "counts");
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function customer_outstanding_balance()
    {
        $from = date('Y-m-d', strtotime('2019-07-01'));
        $to = date('Y-m-d');
        $customers = Customer::uscustomer()->get();
        $g_customer_ledger = $this->ledger($customers, $from, $to);
        $this->array_sort_by_column($g_customer_ledger, 'temp', SORT_DESC);


        //dd(array_slice($g_customer_ledger,0,5));
        $data = $g_customer_ledger;
        $balance_as = 0;
        foreach ($data as $dt) {
            if ($dt['temp'] > 0) {
                $balance_as = $balance_as + $dt['temp'];
            }
        }
        return view('vendor.voyager.us_customers.customer_outstanding_balance', compact('g_customer_ledger'));
    }

    public function create()
    {
        return redirect("admin/us-customers");
        $currency = Currency::all();
        $country = Country::all();
        $state = State::all();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();

        return view('vendor.voyager.us_customers.create', compact('country', 'currency', 'state', 'sale_represents'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        return redirect("admin/us-customers");
        if (!Auth::user()->hasRole('admin')) {
            $validator = Validator::make($request->all(), [
                'company_name' => 'required|unique:customers',
                'phone_no' => 'required|unique:customers',
                'email' => 'required|unique:customers',
            ]);
            if ($validator->fails()) {
                return redirect()->back()->with(['message' => $validator->errors()->first(), 'alert-type' => 'error']);
            }
        }
        $biotech_customer = new Customer();

        $biotech_customer->setConnection('mysql2');


        $biotech_customer->name = $request->name;
        $biotech_customer->company_name = $request->company_name;
        $biotech_customer->address = $request->address;
        $biotech_customer->city = $request->city;
        $biotech_customer->zipcode = $request->zipcode;
        $biotech_customer->phone_no = $request->phone_no;
        $biotech_customer->email = $request->email;
        $biotech_customer->state = $request->state;
        $biotech_customer->type = $request->country;
        $biotech_customer->save();

        $customer = new Customer();

        $customer->name = $request->name;
        $customer->last_name = $request->last_name;
        $customer->company_name = $request->company_name;
        $customer->address = $request->address;
        $customer->sale_representative = $request->sale_representative;
        $customer->lookup = $request->lookup;
        $customer->city = $request->city;
        $customer->zipcode = $request->zipcode;
        $customer->phone_no = $request->phone_no;
        $customer->street = $request->street;
        $customer->mobile = $request->mobile;
        $customer->whatsapp = $request->whatsapp;
        $customer->email = $request->email;
        $customer->state = $request->state;
        $customer->currency_id = 2;
        $customer->country_id = 2;
        $customer->type = $request->country;
        $customer->biotech_id = $biotech_customer->id;
        $customer->save();
        $customer_shipto = new CustomerShipTo();
        $customer_shipto->customer_id = $customer->id;
        $customer_shipto->name = $request->name . " " . $request->last_name;
        $customer_shipto->company_name = $request->company_name;
        $customer_shipto->address = $request->address;
        $customer_shipto->city = $request->city;
        $customer_shipto->zipcode = $request->zipcode;
        $customer_shipto->phone_no = $request->phone_no;
        $customer_shipto->street = $request->street;
        $customer_shipto->mobile = $request->mobile;
        $customer_shipto->whatsapp = $request->whatsapp;
        $customer_shipto->email = $request->email;
        $customer_shipto->country = $request->country;
        $customer_shipto->state = $request->state;
        $customer_shipto->save();


        $sname = $request->sname;
        if (!empty($sname)) {
            foreach ($sname as $key => $data) {
                $customer_shipto = new CustomerShipTo();
                $customer_shipto->customer_id = $customer->id;
                $customer_shipto->name = $data;
                $customer_shipto->company_name = $request->scompany_name[$key];
                $customer_shipto->phone_no = $request->sphone_no[$key];
                $customer_shipto->email = $request->semail[$key];
                $customer_shipto->address = $request->saddress[$key];
                $customer_shipto->city = $request->scity[$key];
                $customer_shipto->state = $request->sstate[$key];
                $customer_shipto->country = $request->scountry[$key];
                $customer_shipto->zipcode = $request->szipcode[$key];
                $customer_shipto->street = $request->sstreet[$key];
                $customer_shipto->mobile = $request->smobile[$key];
                $customer_shipto->whatsapp = $request->swhatsapp[$key];
                $customer_shipto->save();
            }
        }
        //        sync with website lead
        $this->synCustomerWithLead($customer->id);

        //        create twilio contact
        $number = '1' . preg_replace('/[^0-9]/', '', $customer->phone_no);
        $contact = TwilioContact::where('number', $number)->where('user_id', $request->sale_representative)->first();
        if ($contact) {
            $contact->customer_id = $customer->id;
            $contact->save();
        } else {
            TwilioContact::create(['customer_id' => $customer->id, 'name' => $customer->name, 'number' => $number, 'user_id' => $request->sale_representative]);
        }
        //        create customer in odoo
        $states = getOdooStates();
        $data = ['name' => $customer->company_name, 'email' => $customer->email, 'company_id' => 1, 'phone' => $customer->phone, 'street' => $customer->address, 'zip' => $customer->zipcode, 'city' => $customer->city, 'country_id' => 233, 'customer_rank' => 1];
        if (!empty($customer->state)) {
            $data['state_id'] = $states[$customer->state];
        }
        //        try {
        //            $response = OdooController::create_res_partner($data);
        //            $customer->odoo_id = $id;
        //            $customer->save();
        //        } catch (\Exception $e) {
        ////            return redirect('admin/us-customers')->with(['message'=>'Customer Added Successfully','alert-type'=>'success']);
        //        }


        return redirect('admin/us-customers')->with(['message' => 'Customer Added Successfully', 'alert-type' => 'success']);
    }

    public function ship_to_edit($id)
    {

        $customer_shipto = CustomerShipTo::find($id);
        $state = State::all();
        return view('vendor.voyager.us_customers.edit_ship_to', compact('customer_shipto', 'state'));
    }

    public function ship_to_update(Request $request, $id)
    {

        $customer_shipto = CustomerShipTo::find($id);
        $customer_shipto->name = $request->name;
        $customer_shipto->company_name = $request->company_name;
        $customer_shipto->phone_no = $request->phone_no;
        $customer_shipto->email = $request->email;
        $customer_shipto->address = $request->address;
        $customer_shipto->city = $request->city;
        $customer_shipto->state = $request->state;
        $customer_shipto->zipcode = $request->zipcode;
        $customer_shipto->street = @$request->street;
        $customer_shipto->mobile = $request->mobile;
        $customer_shipto->whatsapp = $request->whatsapp;
        $customer_shipto->country = $request->country;
        $customer_shipto->save();

        return redirect('admin/us-customers')->with(['message' => 'Ship To updated', 'alert-type' => 'info']);
    }

    public function ship_to_view($id)
    {
        $customer_ship_to = CustomerShipTo::find($id);
        return view('vendor.voyager.us_customers.ship_to_view', compact('customer_ship_to'));
    }

    /**
     * Worldwide ship-to v2 (developer only) — does not replace legacy ship_to_* methods.
     */
    public function storeShipToV2(Request $request, $customerId)
    {
        if (!checkUserRoles('developer')) {
            return redirect()->back()->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }

        $customer = Customer::find($customerId);
        if (!$customer || !$this->hasCustomerEditAccess($customer)) {
            return redirect()->back()->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }

        $validated = $this->validateShipToV2Request($request);
        $shipTo = new CustomerShipTo();
        $shipTo->customer_id = (int) $customerId;
        $this->fillShipToV2($shipTo, $validated);
        $shipTo->save();

        return redirect('admin/us-customers/' . $customerId . '/edit')
            ->with(['message' => 'Ship To (v2) added successfully', 'alert-type' => 'success']);
    }

    public function editShipToV2($id)
    {
        if (!checkUserRoles('developer')) {
            return redirect()->back()->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }

        $customer_shipto = CustomerShipTo::find($id);
        if (!$customer_shipto) {
            return redirect()->back()->with(['message' => 'Ship To not found', 'alert-type' => 'error']);
        }

        $customer = Customer::find($customer_shipto->customer_id);
        if (!$customer || !$this->hasCustomerEditAccess($customer)) {
            return redirect()->back()->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }

        $countries = WorldCountry::query()->orderBy('name')->get(['id', 'name', 'iso2', 'emoji']);

        return view('vendor.voyager.us_customers.edit_ship_to_v2', compact('customer_shipto', 'countries'));
    }

    public function updateShipToV2(Request $request, $id)
    {
        if (!checkUserRoles('developer')) {
            return redirect()->back()->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }

        $customer_shipto = CustomerShipTo::find($id);
        if (!$customer_shipto) {
            return redirect()->back()->with(['message' => 'Ship To not found', 'alert-type' => 'error']);
        }

        $customer = Customer::find($customer_shipto->customer_id);
        if (!$customer || !$this->hasCustomerEditAccess($customer)) {
            return redirect()->back()->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }

        $validated = $this->validateShipToV2Request($request);
        $this->fillShipToV2($customer_shipto, $validated);
        $customer_shipto->save();

        return redirect('admin/us-customers/' . $customer_shipto->customer_id . '/edit')
            ->with(['message' => 'Ship To (v2) updated successfully', 'alert-type' => 'success']);
    }

    public function shipToV2States(Request $request)
    {
        if (!checkUserRoles('developer')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $countryId = (int) $request->input('country_id', 0);
        if ($countryId < 1) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $states = WorldState::query()
            ->where('country_id', $countryId)
            ->orderBy('name')
            ->get(['id', 'name', 'iso2']);

        return response()->json(['success' => true, 'data' => $states]);
    }

    public function shipToV2Cities(Request $request)
    {
        if (!checkUserRoles('developer')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $countryId = (int) $request->input('country_id', 0);
        $stateId = (int) $request->input('state_id', 0);
        if ($countryId < 1) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $query = WorldCity::query()
            ->where('country_id', $countryId)
            ->orderBy('name');

        if ($stateId > 0) {
            $query->where('state_id', $stateId);
        } else {
            $hasStates = WorldState::query()->where('country_id', $countryId)->exists();
            if ($hasStates) {
                // State not chosen yet — return empty until a state is selected.
                return response()->json(['success' => true, 'data' => []]);
            }
            $query->where(function ($q) {
                $q->whereNull('state_id')->orWhere('state_id', 0);
            });
        }

        return response()->json(['success' => true, 'data' => $query->get(['id', 'name', 'state_id'])]);
    }

    protected function validateShipToV2Request(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:191',
            'company_name' => 'required|string|max:191',
            'phone_no' => 'required|string|max:50',
            'mobile' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:191',
            'country_id' => 'required|integer|min:1|exists:world_countries,id',
            'state_id' => 'nullable|integer|min:1|exists:world_states,id',
            'city_id' => 'required|integer|min:1|exists:world_cities,id',
            'zipcode' => 'required|string|max:30',
            'street' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
        ]);
    }

    protected function fillShipToV2(CustomerShipTo $shipTo, array $data): void
    {
        $country = WorldCountry::find($data['country_id']);
        $state = !empty($data['state_id']) ? WorldState::find($data['state_id']) : null;
        $city = WorldCity::find($data['city_id']);

        $shipTo->name = $data['name'];
        $shipTo->company_name = $data['company_name'];
        $shipTo->phone_no = $data['phone_no'];
        $shipTo->mobile = $data['mobile'] ?? null;
        $shipTo->whatsapp = $data['whatsapp'] ?? null;
        $shipTo->email = $data['email'] ?? null;
        $shipTo->street = $data['street'];
        $shipTo->zipcode = $data['zipcode'];
        $shipTo->address = $data['address'] ?? null;

        // Keep legacy string columns populated so packing/invoice flows keep working.
        $shipTo->country = $country->name ?? ($country->country ?? null);
        $shipTo->state = $state->name ?? null;
        $shipTo->city = $city->name ?? null;

        if (\Illuminate\Support\Facades\Schema::hasColumn('customer_ship_tos', 'country_id')) {
            $shipTo->country_id = (int) $data['country_id'];
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('customer_ship_tos', 'state_id')) {
            $shipTo->state_id = !empty($data['state_id']) ? (int) $data['state_id'] : null;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('customer_ship_tos', 'city_id')) {
            $shipTo->city_id = (int) $data['city_id'];
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('customer_ship_tos', 'ship_to_version')) {
            $shipTo->ship_to_version = 2;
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
        $customer = Customer::find($id);
        if (!$this->hasCustomerViewAccess($customer)) {
            return redirect()->back()->with(["message" => "Access Denied", "alert-type" => "error"]);
        }
        return view('vendor.voyager.us_customers.read', compact('customer'));
    }

    public function hasRecordAccess($customer)
    {
        return $this->hasCustomerEditAccess($customer);
    }

    public function hasCustomerViewAccess($customer)
    {
        if (!$customer) {
            return false;
        }
        if (checkUserRoles("admin", "supervisor", "accountant")) {
            return true;
        }
        $user = Auth::user();
        $userIds = $user->children->pluck('id')->toArray();
        $userIds[] = $user->id;
        $userIds = array_map('intval', $userIds);

        return in_array((int) $customer->sale_representative, $userIds, true)
            || in_array((int) $customer->bd_id, $userIds, true);
    }

    public function hasCustomerEditAccess($customer)
    {
        if (!$customer) {
            return false;
        }
        if (checkUserRoles("admin", "supervisor", "accountant")) {
            return true;
        }
        $user = Auth::user();
        $userIds = $user->children->pluck('id')->toArray();
        $userIds[] = $user->id;
        $userIds = array_map('intval', $userIds);

        // BD never add/edit on customers table — only sale representative (or admin roles above).
        return in_array((int) $customer->sale_representative, $userIds, true);
    }

    public function canManageBdEditAccess(): bool
    {
        return checkUserRoles('manager', 'admin', 'supervisor');
    }

    public function bdEditAccessIndex(Request $request, CustomerBdEditAccessService $bdEditAccess)
    {
        if (!$this->canManageBdEditAccess()) {
            return redirect()->back()->with(["message" => "Access Denied", "alert-type" => "error"]);
        }

        $saleReps = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->orderBy('name')->get(['id', 'name']);

        $saleRepId = (int) $request->input('sale_rep_id', 0);
        $bds = $saleRepId ? $bdEditAccess->bdsForSaleRep($saleRepId) : collect();
        $timeline = $saleRepId
            ? $bdEditAccess->timelineForSaleRep($saleRepId, 40)
            : collect();

        return view('vendor.voyager.us_customers.bd_edit_access', compact(
            'saleReps',
            'saleRepId',
            'bds',
            'timeline'
        ));
    }

    public function grantBdEditAccessBySaleRep(Request $request, CustomerBdEditAccessService $bdEditAccess)
    {
        if (!$this->canManageBdEditAccess()) {
            return redirect()->back()->with(["message" => "Access Denied", "alert-type" => "error"]);
        }

        $validator = Validator::make($request->all(), [
            'sale_rep_id' => 'required|integer|min:1',
            'bd_ids' => 'required|array|min:1',
            'bd_ids.*' => 'integer|min:1',
            'duration_hours' => 'nullable|integer|min:1|max:8760',
            'expires_at' => 'nullable|date|after:now',
            'note' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with(['message' => $validator->errors()->first(), 'alert-type' => 'error']);
        }

        try {
            if ($request->filled('expires_at')) {
                $expiresAt = Carbon::parse($request->expires_at);
            } elseif ($request->filled('duration_hours')) {
                $expiresAt = now()->addHours((int) $request->duration_hours);
            } else {
                return redirect()->back()->with(['message' => 'Choose duration or expiry time.', 'alert-type' => 'error']);
            }

            $saleRepId = (int) $request->sale_rep_id;
            $bdIds = array_values(array_unique(array_map('intval', (array) $request->input('bd_ids', []))));

            $result = $bdEditAccess->grantForSaleRep(
                $saleRepId,
                $expiresAt,
                (int) Auth::id(),
                $request->input('note'),
                $bdIds
            );

            return redirect()
                ->to(url('admin/bd-edit-access') . '?sale_rep_id=' . $saleRepId)
                ->with([
                    'message' => sprintf(
                        'BD edit granted to %d BD(s) / %d customer(s) until %s',
                        $result['bd_count'],
                        $result['customer_count'],
                        $expiresAt->format('Y-m-d H:i')
                    ),
                    'alert-type' => 'success',
                ]);
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }
    }

    public function revokeBdEditAccessBySaleRep(Request $request, CustomerBdEditAccessService $bdEditAccess)
    {
        if (!$this->canManageBdEditAccess()) {
            return redirect()->back()->with(["message" => "Access Denied", "alert-type" => "error"]);
        }

        $saleRepId = (int) $request->input('sale_rep_id', 0);
        $bdIds = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('bd_ids', [])))));
        if ($saleRepId < 1 || empty($bdIds)) {
            return redirect()->back()->with(['message' => 'Sale rep and at least one BD are required.', 'alert-type' => 'error']);
        }

        $count = $bdEditAccess->revokeForSaleRep($saleRepId, (int) Auth::id(), $bdIds);

        return redirect()
            ->to(url('admin/bd-edit-access') . '?sale_rep_id=' . $saleRepId)
            ->with([
                'message' => "BD edit revoked for {$count} customer(s).",
                'alert-type' => 'success',
            ]);
    }

    public function customer_edit($id)
    {
        $customer = Customer::find($id);
        if (!$customer) {
            return redirect()->back()->with(["message" => "Customer not found", "alert-type" => "error"]);
        }

        if (!$this->hasCustomerEditAccess($customer)) {
            return redirect()->back()->with(["message" => "Access Denied", "alert-type" => "error"]);
        }
        $currency = Currency::all();
        $country = Country::all();
        $customer_ship_to = CustomerShipTo::where('customer_id', $id)->get();
        $state = State::all();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        // BD is separate from sale rep; until a dedicated Voyager role exists, pick from sales users.
        $bd_users = User::whereHas('role', function ($q) {
            $q->whereIn('name', ['bd', 'sales']);
        })->orderBy('name')->get();
        $referrals = Referral::all();
        $paymentTerms = \App\PaymentTerm::active()->orderBy('id')->get();
        // Keep current legacy term visible if customer still on No/Partial/Half
        if ($customer->terms && !$paymentTerms->contains('id', (int) $customer->terms)) {
            $legacyTerm = \App\PaymentTerm::withTrashed()->find($customer->terms);
            if ($legacyTerm) {
                $paymentTerms = $paymentTerms->prepend($legacyTerm);
            }
        }
        $unpaidInvoiceCount = \App\Models\Invoice::query()
            ->where('customer_id', $customer->id)
            ->where(function ($q) {
                $q->whereNull('payment_status')->orWhere('payment_status', '!=', 2);
            })
            ->where(function ($q) {
                $q->whereNull('delete_status')->orWhere('delete_status', 0);
            })
            ->whereNull('deleted_at')
            ->count();

        $canEditCustomer = true;

        return view('vendor.voyager.us_customers.customer_edit', compact(
            'customer',
            'customer_ship_to',
            'currency',
            'country',
            'state',
            'sale_represents',
            'bd_users',
            'referrals',
            'paymentTerms',
            'unpaidInvoiceCount',
            'canEditCustomer'
        ));
    }

    public function customer_update(Request $request, $id)
    {
        $customer = Customer::find($id);
        
        if (!$this->hasCustomerEditAccess($customer)) {
            return redirect()->back()->with(["message" => "Access Denied", "alert-type" => "error"]);
        }
        //        ddWithUserId(43,$customer);
        // if (isDomainLive()) {
        //     if ($customer->biotech_id) {
        //         $biotech_customer = Customer::on('mysql2')->find($customer->biotech_id);
        //     } else {
        //         $biotech_customer = new Customer();
        //         $biotech_customer->setConnection('mysql2');
        //     }

        //     //        dd($biotech_customer);

        //     $biotech_customer->name = $request->name;
        //     $biotech_customer->company_name = $request->company_name;
        //     $biotech_customer->address = $request->address;
        //     $biotech_customer->city = $request->city;
        //     $biotech_customer->zipcode = $request->zipcode;
        //     $biotech_customer->phone_no = $request->phone_no;
        //     $biotech_customer->email = $request->email;
        //     $biotech_customer->state = $request->state;
        //     $biotech_customer->type = 'usa';
        //     $biotech_customer->save();
        // }


        $customer->name = $request->name;
        $customer->last_name = @$request->last_name;

        $customer->company_name = $request->company_name;
        $customer->address = $request->address;
        $customer->city = $request->city;
        $customer->zipcode = $request->zipcode;
        $customer->phone_no = $request->phone_no;
        $customer->street = $request->street;
        $customer->mobile = $request->mobile;
        $customer->whatsapp = $request->whatsapp;
        $customer->email = $request->email;
        $customer->state = $request->state;
        $customer->country_id = $request->country_id;
        $customer->currency_id = 2;
        // $customer->country_id = 2;
        $oldTerms = (int) ($customer->terms ?? 0);
        if (!empty($request->terms)) {
            $customer->terms = $request->terms;
        }
        if (
            checkUserRoles('admin', 'accountant')
            && \Illuminate\Support\Facades\Schema::hasColumn('customers', 'credit_limit')
            && $request->exists('credit_limit')
        ) {
            $raw = $request->input('credit_limit');
            $customer->credit_limit = ($raw === null || $raw === '')
                ? null
                : max(
                    (float) \App\PaymentTerm::CREDIT_LIMIT_FLOOR,
                    min((float) \App\PaymentTerm::CREDIT_LIMIT_CEILING, (float) $raw)
                );
        }
        if (
            checkUserRoles('admin', 'accountant')
            && \Illuminate\Support\Facades\Schema::hasColumn('customers', 'policy_proof')
            && $request->filled('policy_proof')
        ) {
            $customer->policy_proof = $request->input('policy_proof');
        }
        if ($request->sale_representative) {
            $customer->sale_representative = $request->sale_representative;
        }
        if (checkUserRoles("admin")) {
            if ($request->exists('bd_id')) {
                $customer->bd_id = $request->bd_id !== null && $request->bd_id !== ''
                    ? (int) $request->bd_id
                    : null;
            }
            $customer->referral_id = $request->referral_id;
            $customer->referral_commission = $request->referral_commission;
        }
        $customer->erp_update = 1;

        $customer->save();

        $updatedUnpaid = 0;
        $newTerms = (int) ($customer->terms ?? 0);
        if (
            $newTerms
            && $oldTerms !== $newTerms
            && $request->boolean('update_unpaid_invoices')
            && \Illuminate\Support\Facades\Schema::hasColumn('invoices', 'payment_term_id')
        ) {
            $updatedUnpaid = Invoice::query()
                ->where('customer_id', $customer->id)
                ->where(function ($q) {
                    $q->whereNull('payment_status')->orWhere('payment_status', '!=', 2);
                })
                ->where(function ($q) {
                    $q->whereNull('delete_status')->orWhere('delete_status', 0);
                })
                ->whereNull('deleted_at')
                ->update(['payment_term_id' => $newTerms]);
        }


        //        $detail = $request->detailid;
        //        dd($request->all());

        //        if ($detail != "") {
        //            foreach ($detail as $key => $data) {
        ////                dd($request->sstreet[$key]);
        //
        //                if ($data != null) {
        //                    $customer_shipto = CustomerShipTo::find($data);
        //                    $customer_shipto->name = $request->sname[$key];
        //                    $customer_shipto->company_name = $request->scompany_name[$key];
        //                    $customer_shipto->phone_no = $request->sphone_no[$key];
        //                    $customer_shipto->email = $request->semail[$key];
        //                    $customer_shipto->address = $request->saddress[$key];
        //                    $customer_shipto->city = $request->scity[$key];
        //                    $customer_shipto->street = $request->sstreet[$key];
        //                    $customer_shipto->mobile = $request->smobile[$key];
        //                    $customer_shipto->whatsapp = $request->swhatsapp[$key];
        //                    $customer_shipto->state = $request->sstate[$key];
        //                    $customer_shipto->zipcode = $request->szipcode[$key];
        //                    $customer_shipto->save();
        //                } else {
        //
        //                    $customer_shipto = new CustomerShipTo();
        //                    $customer_shipto->customer_id = $customer->id;
        //                    $customer_shipto->name = $request->sname[$key];
        //                    $customer_shipto->company_name = $request->scompany_name[$key];
        //                    $customer_shipto->phone_no = $request->sphone_no[$key];
        //                    $customer_shipto->email = $request->semail[$key];
        //                    $customer_shipto->address = $request->saddress[$key];
        //                    $customer_shipto->city = $request->scity[$key];
        //                    $customer_shipto->street = $request->sstreet[$key];
        //                    $customer_shipto->mobile = $request->smobile[$key];
        //                    $customer_shipto->whatsapp = $request->swhatsapp[$key];
        //                    $customer_shipto->state = $request->sstate[$key];
        //                    $customer_shipto->zipcode = $request->szipcode[$key];
        //                    $customer_shipto->save();
        //
        //                }
        //            }
        //        }


        $number = '1' . preg_replace('/[^0-9]/', '', $customer->phone_no);

        TwilioContact::where('customer_id', $customer->id)->update(['name' => $customer->name, 'number' => $number]);
        if (@$request->project) {
            return redirect('https://erp.print247.us/admin/projects/' . $request->project);
        }

        $msg = 'Updated Successfully';
        if (!empty($updatedUnpaid)) {
            $msg .= '. New payment term applied to ' . (int) $updatedUnpaid . ' unpaid invoice(s).';
        } elseif ($oldTerms !== $newTerms && !$request->boolean('update_unpaid_invoices')) {
            $msg .= '. Unpaid invoices kept their existing payment term.';
        }

        return redirect('admin/us-customers')->with(['message' => $msg, 'alert-type' => 'info']);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $customer = Customer::find($id);
        if (!$this->hasCustomerEditAccess($customer)) {
            return redirect()->back()->with(["message" => "Access Denied", "alert-type" => "error"]);
        }
        if (!$customer) {
            return redirect()->back()->with('info', 'This customer not belongs to you!');
        }

        $customer_ship_to = CustomerShipTo::where('customer_id', $id)->get();
        $state = State::all();
        $countries = checkUserRoles('developer')
            ? WorldCountry::query()->orderBy('name')->get(['id', 'name', 'iso2', 'emoji'])
            : collect();

        return view('vendor.voyager.us_customers.edit', compact('customer', 'customer_ship_to', 'state', 'countries'));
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
        $customer = Customer::find($id);
        if (!$this->hasCustomerEditAccess($customer)) {
            return redirect()->back()->with(["message" => "Access Denied", "alert-type" => "error"]);
        }

        $customer_shipto = new CustomerShipTo();
        $customer_shipto->customer_id = $id;
        $customer_shipto->name = @$request->name;
        $customer_shipto->company_name = @$request->company_name;
        $customer_shipto->phone_no = @$request->phone_no;
        $customer_shipto->mobile = @$request->mobile;
        $customer_shipto->whatsapp = @$request->whatsapp;
        $customer_shipto->email = @$request->email;
        $customer_shipto->address = @$request->address;
        $customer_shipto->city = @$request->city;
        $customer_shipto->street = @$request->street;
        $customer_shipto->state = @$request->state;
        $customer_shipto->zipcode = @$request->zipcode;
        $customer_shipto->website = @$request->website;
        $customer_shipto->country = @$request->country;

        $customer_shipto->save();


        return redirect('admin/us-customers/' . $id . '/edit')->with(['message' => 'Added Successfully', 'alert-type' => 'info']);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {

        if (checkUserRoles("admin")) {
            Customer::find($id)->delete();

            return redirect('admin/us-customers')->with(['message' => 'Successfully Deleted', 'alert-type' => 'info']);
        }
    }

    public function change_status(Request $request, $id)
    {
        $customer = Customer::find($id);
        $customer->status_active = $request->status;
        $customer->save();
        return $customer;
    }

    public function change_status2(Request $request, $id)
    {


        $customer = CustomerShipTo::find($id);
        $count = CustomerShipTo::where('customer_id', $customer->customer_id)->where('status_active', 1)->count();
        if ($request->status == 0) {
            if ($count > 1) {
                $customer->status_active = $request->status;
                $customer->save();
                return 1;
            } else {
                return 0;
            }
        } else {
            $customer->status_active = $request->status;
            $customer->save();
            return 1;
        }
    }


    public function changeDynamicStatus(Request $request)
    {


        try {

            $customer_id = $request->customer_id;
            $selected_status = $request->selected_status;
            $status = Status::where('slug', $selected_status)->firstOrFail();

            $customer = Customer::findOrFail($customer_id);
            $customer->dynamic_status = $status->id;
            if ($selected_status != "active") {
                $customer->sale_representative = null;
            }
            $customer->save();


            return response()->json(['success' => true, 'message' => 'Customer status updated successfully']);
        } catch (ModelNotFoundException $e) {
            // Handle the case when the customer or status is not found
            return response()->json(['success' => false, 'message' => 'Customer or status not found'], 404);
        } catch (Exception $e) {
            // Handle other exceptions
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getSaleRep($customer_id)
    {
        $sale_reps = User::whereHas('role', function ($query) {
            $query->where('name', 'sales');
        })->get();
        $current_sale_rep = DB::table('customers')->where('id', $customer_id)->pluck('sale_representative')->first();
        $view = View('vendor.voyager.us_customers.getsalereps', compact('sale_reps', 'customer_id', 'current_sale_rep'))->render();
        return $view;
    }

    public function changeCustomerRep(Request $request)
    {

        $custoemr_id = $request->customer_id;
        $sale_rep_id = $request->sale_rep_id;
        $status_id = DB::table('statuses')->where('slug', 'active')->pluck('id')->first();


        $customer = Customer::find($custoemr_id);
        $customer->sale_representative = $sale_rep_id;
        $customer->dynamic_status = $status_id;
        $customer->save();
        return response()->json(['success' => true, 'message' => 'sale rep of customer updated']);
    }

    /**
     * Transfer owner modal data (current owner + assignable owners excluding current).
     */
    public function transferOwnerForm($id)
    {
        if (!$this->canTransferCustomerOwner()) {
            return response()->json(['success' => false, 'message' => 'Access Denied'], 403);
        }

        $customer = Customer::with('representative_name:id,name')->find((int) $id);
        if (!$customer) {
            return response()->json(['success' => false, 'message' => 'Customer not found'], 404);
        }

        $currentOwnerId = (int) ($customer->sale_representative ?? 0);
        $owners = $this->transferableOwnersQuery($currentOwnerId)
            ->get(['id', 'name'])
            ->map(function ($user) {
                return ['id' => (int) $user->id, 'name' => $user->name];
            })
            ->values();

        return response()->json([
            'success' => true,
            'customer' => [
                'id' => (int) $customer->id,
                'company_name' => $customer->company_name,
                'current_owner_id' => $currentOwnerId,
                'current_owner_name' => optional($customer->representative_name)->name ?: 'Unassigned',
            ],
            'owners' => $owners,
        ]);
    }

    /**
     * Assign a new customer owner and save transfer comment.
     */
    public function transferOwner(Request $request, $id)
    {
        if (!$this->canTransferCustomerOwner()) {
            return response()->json(['success' => false, 'message' => 'Access Denied'], 403);
        }

        $validated = $request->validate([
            'new_owner_id' => 'required|integer|min:1|exists:users,id',
            'comment' => 'required|string|min:3|max:2000',
        ]);

        $customer = Customer::find((int) $id);
        if (!$customer) {
            return response()->json(['success' => false, 'message' => 'Customer not found'], 404);
        }

        $fromOwnerId = (int) ($customer->sale_representative ?? 0);
        $toOwnerId = (int) $validated['new_owner_id'];

        if ($toOwnerId === $fromOwnerId) {
            return response()->json([
                'success' => false,
                'message' => 'New owner must be different from the current owner.',
            ], 422);
        }

        $allowedOwnerIds = $this->transferableOwnersQuery($fromOwnerId)->pluck('id')->map(function ($uid) {
            return (int) $uid;
        })->all();

        if (!in_array($toOwnerId, $allowedOwnerIds, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Selected user is not an assignable owner.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($customer, $fromOwnerId, $toOwnerId, $validated) {
                $customer->sale_representative = $toOwnerId;
                $customer->save();

                CustomerOwnerTransfer::create([
                    'customer_id' => (int) $customer->id,
                    'from_owner_id' => $fromOwnerId > 0 ? $fromOwnerId : null,
                    'to_owner_id' => $toOwnerId,
                    'comment' => trim($validated['comment']),
                    'transferred_by' => (int) Auth::id(),
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Transfer failed. Please try again.',
            ], 500);
        }

        $newOwner = User::find($toOwnerId);

        return response()->json([
            'success' => true,
            'message' => 'Customer owner transferred successfully.',
            'new_owner_name' => optional($newOwner)->name,
        ]);
    }

    protected function canTransferCustomerOwner(): bool
    {
        return checkUserRoles('admin', 'supervisor', 'customer-transfer');
    }

    /**
     * Sale owners available for transfer (exclude current owner).
     */
    protected function transferableOwnersQuery(int $excludeOwnerId = 0)
    {
        return User::query()
            ->where(function ($q) {
                $q->whereHas('role', function ($r) {
                    $r->where('name', 'sales');
                })->orWhereHas('roles', function ($r) {
                    $r->where('name', 'sales');
                });
            })
            ->when(
                \Illuminate\Support\Facades\Schema::hasColumn('users', 'is_active'),
                function ($q) {
                    $q->where('is_active', 1);
                }
            )
            ->when($excludeOwnerId > 0, function ($q) use ($excludeOwnerId) {
                $q->where('id', '!=', $excludeOwnerId);
            })
            ->orderBy('name');
    }

    /**
     * Sale reps for cloning a Colorwing customer onto Print247.
     */
    public function cloneToPrint247Form($id)
    {
        if (!$this->canCloneColorwingCustomer()) {
            return response()->json(['success' => false, 'message' => 'Access Denied'], 403);
        }

        $this->ensureCloneCustomerRole();
        $this->ensureClonedFromColumn();

        $customer = $this->colorwingCustomerForClone((int) $id);
        if (!$customer) {
            return response()->json(['success' => false, 'message' => 'Colorwing customer not found'], 404);
        }

        $clone = $this->existingPrint247Clone((int) $customer->id);
        $saleReps = $this->print247SaleRepsQuery()
            ->get(['id', 'name', 'zoho_client_id'])
            ->map(function ($user) {
                return [
                    'id' => (int) $user->id,
                    'name' => $user->name,
                    'has_zoho' => !empty($user->zoho_client_id),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'customer' => [
                'id' => (int) $customer->id,
                'company_name' => $customer->company_name,
                'current_owner_name' => optional($customer->representative_name)->name ?: 'Unassigned',
                'already_cloned' => (bool) $clone,
                'clone_id' => $clone ? (int) $clone->id : null,
                'crm_synced' => $clone && !empty($clone->zoho_ref_id),
            ],
            'selected_sale_rep_id' => $clone ? (int) ($clone->sale_representative ?? 0) : 0,
            'sale_reps' => $saleReps,
        ]);
    }

    /**
     * Clone a Colorwing customer as a Print247 customer, assign a sale rep, and sync Zoho CRM.
     */
    public function cloneToPrint247(Request $request, $id)
    {
        if (!$this->canCloneColorwingCustomer()) {
            return response()->json(['success' => false, 'message' => 'Access Denied'], 403);
        }

        $this->ensureCloneCustomerRole();
        $this->ensureClonedFromColumn();

        $validated = $request->validate([
            'sale_representative_id' => 'required|integer|min:1|exists:users,id',
        ]);
        $saleRepId = (int) $validated['sale_representative_id'];

        $saleRep = $this->print247SaleRepsQuery()->whereKey($saleRepId)->first();
        if (!$saleRep) {
            return response()->json([
                'success' => false,
                'message' => 'Selected user is not an active Print247 sale rep.',
            ], 422);
        }
        if (empty($saleRep->zoho_client_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Selected sale rep is not linked to Zoho CRM, so the account cannot be synced.',
            ], 422);
        }

        try {
            $clone = DB::transaction(function () use ($id, $saleRepId) {
                $source = Customer::withDisputed()
                    ->withoutGlobalScope('company')
                    ->whereKey((int) $id)
                    ->lockForUpdate()
                    ->first();

                if (!$source || (int) $source->company_id !== self::COLORWING_COMPANY_ID) {
                    throw new \RuntimeException('Only a Colorwing customer can be cloned to Print247.');
                }

                $existing = $this->existingPrint247Clone((int) $source->id, true);
                if ($existing) {
                    if ((int) $existing->sale_representative !== $saleRepId && empty($existing->zoho_ref_id)) {
                        $existing->sale_representative = $saleRepId;
                        $existing->save();
                    }

                    return $existing;
                }

                $clone = new Customer();
                $sourceAttrs = $source->getAttributes();
                foreach (self::CLONE_CUSTOMER_FIELDS as $field) {
                    if (array_key_exists($field, $sourceAttrs)) {
                        $clone->{$field} = $sourceAttrs[$field];
                    }
                }
                $clone->company_id = self::PRINT247_COMPANY_ID;
                $clone->sale_representative = $saleRepId;
                $clone->cloned_from_customer_id = (int) $source->id;
                $clone->is_dispute = 0;
                $clone->dispute_resolve = 0;
                $clone->matched_ids = null;
                $clone->matched_reasons = null;
                $clone->zoho_ref_id = null;
                $clone->zoho_ref_type = null;
                $clone->odoo_id = null;
                $clone->erp_update = 0;
                $clone->sync_with_zoho = 0;
                $clone->bd_id = null;
                $clone->bd_edit = 0;
                $clone->first_payment = null;
                $clone->first_payment_date = null;
                $clone->production_flow_system_id = null;
                $clone->save();

                foreach (Contact::where('customer_id', $source->id)->get() as $contact) {
                    $copy = $contact->replicate();
                    $copy->customer_id = $clone->id;
                    $copy->zoho_id = null;
                    $copy->save();
                }

                $shipTos = CustomerShipTo::where('customer_id', $source->id)->where('status_active', 1)->get();
                foreach ($shipTos as $shipTo) {
                    $copy = $shipTo->replicate();
                    $copy->customer_id = $clone->id;
                    $copy->production_flow_system_id = null;
                    $copy->save();
                }

                return $clone;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Clone Colorwing customer failed', ['customer_id' => $id, 'error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => 'Clone failed. Please try again.'], 500);
        }

        if (!empty($clone->zoho_ref_id) && (int) $clone->sale_representative !== $saleRepId) {
            return response()->json([
                'success' => true,
                'crm_synced' => true,
                'customer_id' => (int) $clone->id,
                'message' => 'This customer is already on Print247 as #' . $clone->id . ' and synced to CRM.',
            ]);
        }

        $clone->load('country');
        try {
            $zoho = (new ZohoCustomerService())->syncClonedPrint247Customer($clone, $saleRep);
        } catch (\Throwable $e) {
            Log::error('Clone customer CRM sync threw', ['customer_id' => $clone->id, 'error' => $e->getMessage()]);
            $zoho = ['status' => 'error', 'message' => $e->getMessage()];
        }

        $label = $clone->company_name ?: ('Customer #' . $clone->id);
        if (($zoho['status'] ?? '') === 'success') {
            return response()->json([
                'success' => true,
                'crm_synced' => true,
                'customer_id' => (int) $clone->id,
                'message' => sprintf(
                    '%s cloned to Print247 as #%d and assigned to %s. %s',
                    $label,
                    $clone->id,
                    $saleRep->name,
                    $zoho['message'] ?? 'CRM account synced.'
                ),
            ]);
        }

        Log::warning('Clone customer CRM sync failed', [
            'customer_id' => $clone->id,
            'sale_rep_id' => $saleRep->id,
            'zoho' => $zoho,
        ]);

        return response()->json([
            'success' => true,
            'crm_synced' => false,
            'customer_id' => (int) $clone->id,
            'message' => sprintf(
                'Print247 customer #%d was created and assigned to %s, but CRM sync failed: %s Use Retry CRM Sync to try again.',
                $clone->id,
                $saleRep->name,
                $zoho['message'] ?? 'Zoho did not accept the account.'
            ),
        ]);
    }

    protected function canCloneColorwingCustomer(): bool
    {
        return checkUserRoles('admin', 'clone-customer');
    }

    protected function ensureCloneCustomerRole(): void
    {
        try {
            if (DB::table('roles')->where('name', 'clone-customer')->exists()) {
                return;
            }

            DB::table('roles')->insert([
                'name' => 'clone-customer',
                'display_name' => 'Clone Customer',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            if (!DB::table('roles')->where('name', 'clone-customer')->exists()) {
                throw $e;
            }
        }
    }

    protected function ensureClonedFromColumn(): void
    {
        try {
            if (Schema::hasColumn('customers', 'cloned_from_customer_id')) {
                return;
            }

            Schema::table('customers', function ($table) {
                $table->unsignedBigInteger('cloned_from_customer_id')->nullable()->index()->after('company_id');
            });
        } catch (\Throwable $e) {
            if (!Schema::hasColumn('customers', 'cloned_from_customer_id')) {
                throw $e;
            }
        }
    }

    protected function colorwingCustomerForClone(int $id): ?Customer
    {
        return Customer::withDisputed()
            ->withoutGlobalScope('company')
            ->with('representative_name:id,name')
            ->whereKey($id)
            ->where('company_id', self::COLORWING_COMPANY_ID)
            ->first();
    }

    protected function existingPrint247Clone(int $sourceId, bool $lock = false): ?Customer
    {
        $query = Customer::withDisputed()
            ->withoutGlobalScope('company')
            ->where('cloned_from_customer_id', $sourceId);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    protected function print247CloneMap(array $customerIds): array
    {
        if (!$this->canCloneColorwingCustomer() || $customerIds === []) {
            return [];
        }

        try {
            $this->ensureClonedFromColumn();

            $rows = Customer::withDisputed()
                ->withoutGlobalScope('company')
                ->whereIn('cloned_from_customer_id', $customerIds)
                ->get(['id', 'cloned_from_customer_id', 'zoho_ref_id']);
        } catch (\Throwable $e) {
            Log::warning('Print247 clone lookup failed', ['error' => $e->getMessage()]);

            return [];
        }

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->cloned_from_customer_id] = [
                'id' => (int) $row->id,
                'zoho_ref_id' => $row->zoho_ref_id,
            ];
        }

        return $map;
    }

    protected function print247SaleRepsQuery()
    {
        return User::query()
            ->where('company_id', self::PRINT247_COMPANY_ID)
            ->where(function ($q) {
                $q->whereHas('role', function ($r) {
                    $r->where('name', 'sales');
                })->orWhereHas('roles', function ($r) {
                    $r->where('name', 'sales');
                });
            })
            ->when(Schema::hasColumn('users', 'is_active'), function ($q) {
                $q->where('is_active', 1);
            })
            ->orderBy('name');
    }

    public function customerReport($customer_id)
    {


        $customer = Customer::with('customer_order_latest')->with(['invoices_new' => function ($q) {
            $q->where('status', '!=', '1');
        }])->where('id', $customer_id)->first();
        $invoices = Invoice::where('customer_id', $customer_id)->get();
        $now = Carbon::now();
        $customer_phone_no = '';
        if (isset($customer->phone_no)) {
            $str = preg_replace('/[^a-zA-Z0-9\s]/', '', $customer->phone_no);
            $str = str_replace(' ', '', $str);
            $customer_phone_no = '1' . $str;
        }
        $chated_sale_reps_ids = DB::table('twilio_contacts')->where('number', $customer_phone_no)->pluck('user_id')->toArray();
        $sale_rep_names = DB::table('users')->wherein('id', $chated_sale_reps_ids)->pluck('name', 'id');


        //        $customer = DB::table('customers')->where('customers.id', $customer_id)
        //            ->select('customers.id', 'customers.name', 'customers.company_name',
        //                DB::raw('SUM(invoices.total) as total_business'),
        //                DB::raw('SUM(us_customer_account_payment_status_detail.amount) as total_paid_business'),
        //                'us_customer_order.created_at as last_order'
        //
        //            )
        //            ->leftJoin('us_customer_order', function ($join) {
        //                $join->on('us_customer_order.customer_id', '=', 'customers.id')->orderBy('us_customer_order.id', 'desc')
        //                    ->whereRaw('us_customer_order.id = (SELECT MAX(id) FROM us_customer_order WHERE customer_id = customers.id)');
        //            })
        //            ->leftJoin('invoices',function ($query) use ($customer_id){
        //                $query->on( 'invoices.customer_id', 'customers.id')->where('invoices.customer_id',$customer_id);
        //            })
        //            ->leftJoin('us_customer_account_payment_status_detail', 'us_customer_account_payment_status_detail.invoice_id', '=', 'invoices.id')
        //            ->groupBy('customers.id', 'customers.name', 'customers.company_name', 'last_order')
        //            ->first();


        //        $invoices = DB::table('invoices')
        //            ->where('invoices.customer_id', $customer_id)
        //            ->select('invoices.id as id', 'invoices.sale_person as sale_person', 'invoices.total as total',
        //                DB::raw("GROUP_CONCAT(us_customer_account_payment_status_detail.amount SEPARATOR ', ') as payment_detail"),
        //                DB::raw("GROUP_CONCAT(CONCAT('<span class=\"orders-list\" >', us_customer_order.id, '</span>') SEPARATOR ', ') as orders"),
        //                DB::raw("CASE
        //                    WHEN invoices.status = 1 THEN '<span style=\"font-weight: 600; color: red;\">Canceled</span>'
        //                    WHEN invoices.status = 2 THEN '<span style=\"font-weight: 600; color: darkgreen;\">Approved</span>'
        //                    ELSE 'unknown'
        //                END AS status"),
        //                DB::raw('SUM(us_customer_account_payment_status_detail.amount) as total_received_payment'),
        //                DB::raw('(SELECT MAX(created_at) FROM us_customer_account_payment_status_detail WHERE invoice_id = invoices.id) as max_created_at'),
        //            )
        //            ->leftjoin('us_customer_account_payment_status_detail', 'us_customer_account_payment_status_detail.invoice_id', '=', 'invoices.id')
        //            ->leftJoin('invoice_details', function ($join) {
        //                $join->on('invoice_details.invoice_id', '=', 'invoices.id')->orderBy('invoice_details.id', 'desc');
        ////                    ->whereRaw('invoice_details.id = (SELECT MAX(id) FROM invoice_details WHERE invoice_id = invoices.id)');
        //            })
        //            ->leftJoin('us_customer_order', 'us_customer_order.invoice_detail_id', 'invoice_details.id')
        //            ->groupBy('invoices.id', 'invoices.sale_person', 'invoices.total', 'max_created_at', 'status')->orderBy('max_created_at', 'desc')
        //            ->get();

        return view('vendor.voyager.us_customers.report', compact('customer', 'invoices', 'now', 'sale_rep_names', 'customer_phone_no'));
    }

    public function getMultiChartData($customer_id, $filter)
    {
        $date_array = [];
        $day_in_this_month = cal_days_in_month(CAL_GREGORIAN, date('m'), date('Y'));
        $date_filter = '';

        if ($filter == 'this_month') {
            $first_date = date('m-01-Y');
            $last_date = date('m-t-Y');
            $date_filter = '%Y-%m-%d';
            for ($i = 1; $i <= $day_in_this_month; $i++) {
                $date_array[$i] = 0;
            }
            $date_array = array_reverse($date_array);
        } elseif ($filter == 'last_6_months') {
            $first_date = date("Y-m-d", strtotime("-6 months"));
            $last_date = date('Y-m-d');
            $date_filter = '%b';
            for ($i = 0; $i < 6; $i++) {
                $date_array[date("M", strtotime(date('Y-m-01') . " -$i months"))] = 0;
            }
            $date_array = array_reverse($date_array);
        } elseif ($filter == 'this_year') {
            $first_date = date('Y-m-d', strtotime('first day of january this year'));
            $last_date = date('Y-m-d');
            $date_filter = '%b';
            $date_array = ['jan' => 0, 'feb' => 0, 'march' => 0, 'apr' => 0, 'May' => 0, 'Jun' => 0, 'Jul' => 0, 'Aug' => 0, 'Sep' => 0, 'Oct' => 0, 'Nov' => 0, 'Dec' => 0];
        } elseif ($filter == 'last_year') {
            $first_date = date("Y", strtotime("-1 year")) . "-01-01";
            $last_date = date("Y", strtotime("-1 year")) . "-12-31";
            $date_filter = '%b';
            $date_array = ['jan' => 0, 'feb' => 0, 'march' => 0, 'apr' => 0, 'May' => 0, 'Jun' => 0, 'Jul' => 0, 'Aug' => 0, 'Sep' => 0, 'Oct' => 0, 'Nov' => 0, 'Dec' => 0];
        }


        $invoices = DB::table('invoices')->select(DB::raw("DATE_FORMAT(invoices.created_at, '" . $date_filter . "') as format_created_at"), DB::raw('COUNT(*) as count'))
            ->groupBy('format_created_at')->where('customer_id', '=', $customer_id)->whereBetween('created_at', [$first_date, $last_date])->get()->toArray();
        $quries = DB::table('us_customer_order_latests')->select(DB::raw("DATE_FORMAT(us_customer_order_latests.created_at, '" . $date_filter . "') as format_created_at"), DB::raw('COUNT(*) as count'))
            ->groupBy('format_created_at')->where('customer_id', '=', $customer_id)->whereBetween('created_at', [$first_date, $last_date])->get()->toArray();
        $estimate_invoice = DB::table('us_estimate_invoice')->select(DB::raw("DATE_FORMAT(us_estimate_invoice.created_at, '" . $date_filter . "') as format_created_at"), DB::raw('COUNT(*) as count'))
            ->groupBy('format_created_at')->where('customer_id', '=', $customer_id)->whereBetween('created_at', [$first_date, $last_date])->get()->toArray();

        $new_invoices = $new_quries = $new_estimate_invoice = $date_array;
        foreach ($date_array as $key => $val) {
            foreach ($invoices as $invoice) {

                if ($key == $invoice->format_created_at) {
                    $new_invoices[$key] = $invoice->count;
                }
            }

            foreach ($quries as $query) {
                if ($key == $query->format_created_at) {
                    $new_quries[$key] = $query->count;
                }
            }
            foreach ($estimate_invoice as $est) {
                if ($key == $est->format_created_at) {
                    $new_estimate_invoice[$key] = $est->count;
                }
            }
        }

        $data = ['invoice' => $new_invoices, 'quries' => $new_quries, 'estimate' => $new_estimate_invoice, 'date' => $date_array];
        return $data;
    }

    public function getUserChat($user_id, $customer_phone_no)
    {


        //        $twilio_contact=DB::table('twilio_contacts')->where('number',$customer_phone_no)->where('user_id',$user_id)->first();

        $twilio_conversation = DB::table('twilio_conversations')
            ->select('twilio_conversations.id')
            ->join('twilio_contacts', 'twilio_conversations.contact_id', 'twilio_contacts.id')
            ->join('users', 'twilio_contacts.user_id', 'users.id')
            ->where('twilio_contacts.number', $customer_phone_no)->where('twilio_contacts.user_id', $user_id)->first();
        $messages = [];

        if ($twilio_conversation) {
            $messages = $this->getMessagesAgainstConversation($twilio_conversation->id);
        }

        dd($messages);
    }

    public function getShipmentDetail($us_shipment_tracking)
    {
        $us_shipment_tracking = \App\Models\UsShipmentTracking::forPackingList((int) $us_shipment_tracking)->first();
        $html = view('vendor.voyager.us_customers.tracking', compact('us_shipment_tracking'))->render();
        return $html;
    }

    public function customerSaleRepReport(Request $request)
    {
        $customers = Customer::with('representative_name', 'lastInvoice', 'currentYearInvoices')->get()->groupBy('sale_representative');
        $html = view('vendor.voyager.us_customers.salerep-report', compact('customers'));
        return $html;

        $pdf = \App::make('snappy.pdf.wrapper');
        $pdf->loadHTML($html);
        return $pdf->download('Customer to sales person report ' . date('Y-m-d H:i:s') . ' .pdf');

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
        return $pdf->stream('Customer Assign to Sales person Report.pdf');
    }

    function updateOdooId(Request $request, $customer_id, $odoo_id)
    {
        $customer = Customer::find($customer_id);
        if ($customer && checkUserRoles("admin")) {
            $customer->odoo_id = $odoo_id;
            $customer->save();
            return ["status" => true, "message" => "Odoo Id Updated Successfully"];
        }
        return ["status" => false, "message" => "Customer Not Found"];
    }

    function getCustomerAddresses(Request $request, $customer_id)
    {
        $shipTos = CustomerShipTo::where("customer_id", $customer_id)->get();
        $addresses = [];
        foreach ($shipTos as $address) {
            $addresses[$address->id] = "{$address->company_name} - ({$address->address}, {$address->street}, {$address->city}, {$address->state}, {$address->zipcode})";
        }
        return compact("addresses");
    }

    function getCustomerHistoryFromQuery(Request $request, $queryId)
    {
        $query = UsCustomerOrderLastest::with("order_Detail.usOrderdelImg")->find($queryId);
        $customer_id = $query->customer_id;
        $firstQuery = $query->order_Detail->first();
        if ($firstQuery) {
            $type = $firstQuery->type;
            $image = $firstQuery->image;
            $dimension_string = $firstQuery->dimension;
            $dimensions = json_decode($dimension_string);

            $quotes = UsCustomerOrderLastest::where('customer_id', $customer_id)
                ->where(function ($q) {
                    $q->whereIn('status_order', [4, 5])
                        ->orWhereNotNull('quote_by');
                })
                ->where("status_active", 1)
                ->where('id', '!=', $queryId);



            //For Dimensions Matching
            $dimCount = count($dimensions);
            $fileType = $type == 1 ? 2 : ($type == 2 ? 1 : $type);
            $productIds = DB::table('us_customer_order_img')->where("dimension", $dimCount)->where('status', 1)->where("type", $fileType)->pluck("id")->toArray();
            $quoteIds = (clone $quotes)->pluck("id")->toArray();
            $details = DB::table("us_customer_order_latest_details")->whereNull('deleted_at')->whereIn("us_customer_order_id", $quoteIds)->whereIn("image", $productIds)->pluck("dimension", "id")->toArray();
            foreach ($details as $key => $dimension) {
                $match = true;
                if ($dimension == $dimension_string) {
                    $match = true;
                } else {
                    $dimArr = json_decode($dimension);
                    if(!is_array($dimArr)){
                        ddWithUserId(43,$dimArr,'dimArr',$key,$dimension);
                    }
                    if(!is_array($dimensions)){
                        ddWithUserId(43,$dimensions,'dimensions');
                    }
                    foreach ($dimensions as $k => $dim) {
                        $truncated = floor((float)$dim * 10) / 10;
                        $truncated2 = floor((float)$dimArr[$k] * 10) / 10;
                        if ($truncated != $truncated2) {
                            $match = false;
                            break;
                        }
                    }
                }
                if (!$match) {
                    unset($details[$key]);
                }
            }
            $detailIds = array_keys($details);
            $byProduct = clone $quotes;
            $byProduct = $byProduct->with('order_Detail.usOrderdelImg')->whereHas("order_Detail", function ($q) use ($type, $image) {
                $q->where("type", $type)->where("image", $image);
            })->orderBy("id", "desc")->get();

            $byDimension = clone $quotes;
            $byDimension = $byDimension->with('order_Detail.usOrderdelImg')->whereHas("order_Detail", function ($q) use ($type, $detailIds) {
                $q->where("type", $type)->whereIn("id", $detailIds);
            })->orderBy("id", "desc")->get();

            $quotes = $quotes->with('order_Detail.usOrderdelImg')->whereHas("order_Detail", function ($q) use ($type) {
                $q->where("type", $type);
            })->orderBy("id", "desc")->get();
            $cancelledQuotes = $quotes;
            $approvedQuotes = $quotes->where("status_order", 5);
            $cancelledQuotes = $cancelledQuotes->where("status_order", 6);
            $data = ["products" => $byProduct];
            if ($byDimension->count()) {
                $data["dimension"] = $byDimension;
            }
            $data["all"] = $quotes;

            $file_typeId = $type == 1 ? 2 : ($type == 2 ? 1 : $type);
            $finishingOptionDevNames = DB::table('finishing_options')
                ->select('name', 'dev_name')
                ->whereNotNull('dev_name')
                ->where('file_type', $file_typeId)
                ->get()
                ->groupBy(fn ($item) => strtolower($item->dev_name))
                ->map(function ($items) {
                    return $items->pluck('name')->toArray();
                })
                ->toArray();

            $currentDetails = collect($query->order_Detail ?? [])->values();
            $currentDetailFinishes = [];
            foreach ($currentDetails as $currentDetail) {
                $currentDetailFinishes[$currentDetail->id] = $this->getFinishesForDetail(
                    $currentDetail,
                    $finishingOptionDevNames
                );
            }

            foreach ($data as $list) {
                foreach ($list as $quote) {
                    $quote->history_match_rows = $this->buildCustomerHistoryMatchesForQuote(
                        $quote,
                        $currentDetails,
                        $currentDetailFinishes,
                        $finishingOptionDevNames
                    );
                }
            }

            $html = view('vendor.voyager.customer-history-data', compact('approvedQuotes', 'data', 'cancelledQuotes'))->render();
            return compact("html");
        }
    }

    protected function buildCustomerHistoryMatchesForQuote($quote, $currentDetails, array $currentDetailFinishes, array $finishingOptionDevNames): array
    {
        $rows = [];
        $historyDetails = collect($quote->order_Detail ?? [])->values();
        $historyDetailsCount = $historyDetails->count();
        $usedHistoryDetailIds = [];

        foreach ($currentDetails as $index => $currentDetail) {
            $historyDetail = $historyDetails->first(function ($detail) use ($currentDetail, $usedHistoryDetailIds) {
                return !in_array($detail->id, $usedHistoryDetailIds, true)
                    && (int) $detail->type === (int) $currentDetail->type
                    && (string) $detail->image === (string) $currentDetail->image;
            });

            if (!$historyDetail) {
                continue;
            }

            $usedHistoryDetailIds[] = $historyDetail->id;
            $currentFinishes = $currentDetailFinishes[$currentDetail->id]
                ?? $this->getFinishesForDetail($currentDetail, $finishingOptionDevNames);
            $finishesThisRow = $this->getFinishesForDetail($historyDetail, $finishingOptionDevNames);

            $matches = [];
            if ($finishesThisRow['uv'] == $currentFinishes['uv']) {
                $matches['u'] = 'U';
            }
            if ($finishesThisRow['finishes'] == $currentFinishes['finishes']) {
                $matches['f'] = 'F';
            }
            if ($finishesThisRow['otherFinishings'] == $currentFinishes['otherFinishings']) {
                $matches['o'] = 'O';
            } else {
                $matches['d'] = 'D';
            }
            if ($historyDetail->board_id == $currentDetail->board_id) {
                $matches['m'] = 'M';
            }

            $multiple = '';
            if ((int) $historyDetail->type === 1 && $historyDetailsCount > 1) {
                $plans = $historyDetail->plans ? json_decode($historyDetail->plans, true) : [];
                if (!is_array($plans)) {
                    $plans = [];
                }
                $isGang = false;
                foreach ($plans as $plan) {
                    if (is_string($plan) && stripos($plan, 'gang') !== false) {
                        $isGang = true;
                        break;
                    }
                }
                $multiple = $isGang ? 'G' : 'M';
            }

            $rows[] = [
                'job_name' => trim((string) ($historyDetail->job_name ?? '')) ?: (trim((string) ($currentDetail->job_name ?? '')) ?: ('Detail ' . ($index + 1))),
                'product_name' => trim((string) (optional($currentDetail->usOrderdelImg)->img_name ?? '')) ?: 'Product',
                'matches' => $matches,
                'multiple' => $multiple,
            ];
        }

        return $rows;
    }

    function getProductHistoryFromQueryDetail(Request $request, $queryDetailId)
    {
        if ($request->new == 1) {
            return $this->getProductHistoryFromQueryDetailNew($request, $queryDetailId);
        }
        $queryDetail = UsCustomerOrderLatestDetails::with("main")->find($queryDetailId);
        $queryType = $queryDetail->type;

        if ($queryType == 10) {
            $selectedType = $request->type;
        } else {
            $selectedType = $request->type ?? "dimension";
        }

        $allTypes = ["dimension", "area"];

        $currentSaleRep = $queryDetail->main->sale_representative_id;
        $customer_id = $queryDetail->main->customer_id;
        $image = $queryDetail->image;
        $dimension_string = $queryDetail->dimension;
        $dimensions = json_decode($dimension_string);
        $integers = [];

        $data = DB::table('us_customer_order_latest_details as q_d')
            ->join('us_customer_order_latests as q', 'q_d.us_customer_order_id', '=', 'q.id')
            ->leftJoin('users as u', 'q.sale_representative_id', '=', 'u.id')
            ->leftJoin('customers as c', 'q.customer_id', '=', 'c.id')
            ->leftJoin('invoice_details as i_d', function ($join) {
                $join->on('i_d.query_detail_id', '=', 'q_d.id')
                    ->whereRaw('i_d.id = (
                SELECT MAX(id)
                FROM invoice_details
                WHERE query_detail_id = q_d.id
             )');
            })

            // LEFT JOIN latest us_customer_order for this invoice_detail
            ->leftJoin('us_customer_order as o', function ($join) {
                $join->on('o.invoice_detail_id', '=', 'i_d.id')
                    ->whereRaw('o.id = (
                SELECT MAX(id)
                FROM us_customer_order
                WHERE invoice_detail_id = i_d.id
             )');
            })
            ->selectRaw("
    q_d.id,
    q.customer_id,
    q_d.dimension,
    q_d.dimensions_1dp,
    q_d.board_id,
    q_d.first,
    q_d.pasting,
    q_d.glass,
    q_d.bossing,
    q_d.extra_finishes,
    q_d.cut,
    q_d.zipper,
    q_d.tear_notch,
    q_d.hole,
    q.sale_representative_id as sal_rep,
    c.company_name as customer,
    u.name as sal_rep_name,
    q.id as query_id,
    q.ref_order_id,
    i_d.id as invoice_detail_id,
    o.id as order_id,
    o.new_status as status,
    i_d.unit_quantity as approve_qty,
    q_d.sku_qty1,
    q_d.sku_qty2,
    q_d.sku_qty3,
    q_d.unit_cost1 as cost1,
    q_d.unit_cost2 as cost2,
    q_d.unit_cost3 as cost3,
    q_d.no_of_qty as no_of_sku,
    q_d.deleted_at,
    q_d.plans,
    q_d.type,
    q_d.selected_tier,
    (SELECT GROUP_CONCAT(fo.name ORDER BY fo.name SEPARATOR ',')
     FROM query_detail_finishings qdf
     INNER JOIN finishing_options fo ON fo.id = qdf.finishing_id
     WHERE qdf.query_detail_id = q_d.id AND qdf.finishing_id NOT IN (" . implode(",", onlyPricingFinishIds()) . ")) as all_finishes,
     (SELECT COUNT(*) FROM us_customer_order_latest_details d WHERE d.us_customer_order_id = q.id AND d.deleted_at IS NULL) as details_count,
     (SELECT COUNT(*) FROM quote_versions q_v WHERE q_v.query_detail_id = q_d.id) as quote_versions_count
")
            ->where(function ($query) {
                $query->whereIn('q.status_order', [4, 5])
                    ->orWhere(function ($query) {
                        // Once quoted, then returned to Created (0) or Soft Edit (-3).
                        $query->whereIn('q.status_order', [0, -3])
                            ->where(function ($query) {
                                $query->whereNotNull('q.quote_date')
                                    ->orWhereExists(function ($sub) {
                                        $sub->select(DB::raw(1))
                                            ->from('quote_versions')
                                            ->whereColumn('quote_versions.us_customer_order_id', 'q.id');
                                    });
                            });
                    });
            })
            ->where('q_d.id', '!=', $queryDetail->id)
            ->where('q_d.final_unit_price1', '!=', null)
            ->where('q_d.image', $image);
        if ($selectedType && $selectedType != "") {
            if ($selectedType === "dimension") {
                $data = $data->where("q_d.dimensions_1dp", $queryDetail->dimensions_1dp);
            } else {
                $area = $queryDetail->area;
                $percentageMargin = 2;
                $percentageMarginArea = $area * ($percentageMargin / 100);
                $areaBetween = [$area - $percentageMarginArea, $area + $percentageMarginArea];
                $data = $data->whereBetween("area", $areaBetween);
            }
        }
        $data = $data->orderBy("q.id", "desc")
            // ->limit(100) // Limit results to improve performance
            ->get();
        $modifiedData = [];
        $noOfSku = $queryDetail->no_of_qty;
        $file_typeId = $queryType == 1 ? 2 : ($queryType == 2 ? 1 : $queryType);
        $finishingOptionDevNames = DB::table('finishing_options')
    ->select('name', 'dev_name')
    ->whereNotNull('dev_name')
    ->where('file_type',$file_typeId)
    ->get()
    ->groupBy(fn ($item) => strtolower($item->dev_name))
    ->map(function ($items) {
        return $items->pluck('name')->toArray();
    })
    ->toArray();
    $finishes = $this->getFinishesForDetail($queryDetail,$finishingOptionDevNames);

        foreach ($data as $row) {
            if($row->details_count > 1 && $row->type == 1){
                $row->multiple = true;
            }

            $matches = [];

            $finishesThisRow = $this->getFinishesForDetail($row,$finishingOptionDevNames);
            if ($finishesThisRow["uv"] == $finishes["uv"]) {
                $matches["u"] = "U";
            }
            if ($finishesThisRow["finishes"] == $finishes["finishes"]) {
                $matches["f"] = "F";
            }
            if ($finishesThisRow["otherFinishings"] == $finishes["otherFinishings"]) {
                $matches["o"] = "O";
            } else {
                $matches["d"] = "D";
            }

            if ($row->board_id == $queryDetail->board_id) {
                $matches["m"] = "M";
            }
            $skuClass = $row->no_of_sku > $noOfSku ? "sku-high" : ($row->no_of_sku < $noOfSku ? "sku-low" : "");
            $rowPlans = $row->plans ? json_decode($row->plans) : [];
            $selectedTiers = $row->selected_tier ? json_decode($row->selected_tier) : [1,2,3];
            foreach ($selectedTiers as $i) {
                $isGang = false;
                if($row->type == 1){
                    $plan = $rowPlans[$i-1] ?? "";
                    $isGang = strpos($plan, "gang") !== false;
                }
                $qty = "sku_qty" . $i;
                $qty = array_sum(json_decode($row->$qty));
                $price = "cost" . $i;
                $status = ($row->status == 3 && $qty == $row->approve_qty) ? "Approved" : "Pending";
                $dimension = "(" . implode(" x ", json_decode($row->dimension)) . ")";
                $modifiedData[] = [
                    "customer_id" => $row->customer_id,
                    "qty" => $qty,
                    "price" => $row->$price,
                    "status" => $status,
                    "ref_order_id" => $row->ref_order_id,
                    "id" => $row->query_id,
                    "sal_rep" => $row->sal_rep,
                    "customer" => $row->customer,
                    "sal_rep_name" => $row->sal_rep_name,
                    "dimension" => $dimension,
                    "no_of_sku" => $row->no_of_sku,
                    "skuClass" => $skuClass,
                    "deleted_at" => $row->deleted_at,
                    "matches" => $matches,
                    "tier" => $i,
                    "multiple" => @$row->multiple ? ($isGang ? 'G' : 'M') : '',
                    "versions" => $row->quote_versions_count,
                    "query_detail_id" => $row->id,
                ];
            }
        }
        $eComUsers = User::whereHas('roles', function ($q) {
            $q->where('name', 'e_com_user');
        })->pluck("id")->toArray();
        $queryDetailQty = [array_sum(json_decode($queryDetail->sku_qty1)), array_sum(json_decode($queryDetail->sku_qty2)), array_sum(json_decode($queryDetail->sku_qty3))];

        $html = view('vendor.voyager.product-history-data', compact('modifiedData', 'customer_id', 'queryDetail', 'eComUsers', 'queryDetailQty', 'allTypes', 'selectedType', 'currentSaleRep'))->render();

        \Log::info("query end");
        return compact("html");
    }

    function getProductHistoryFromQueryDetailNew($request, $queryDetailId)
    {
        $queryDetail = UsCustomerOrderLatestDetails::with("main")->find($queryDetailId);
        $queryType = $queryDetail->type;

        if ($queryType == 10) {
            $selectedType = $request->type;
        } else {
            $selectedType = $request->type ?? "dimension";
        }

        $allTypes = ["dimension", "area"];

        $currentSaleRep = $queryDetail->main->sale_representative_id;
        $customer_id = $queryDetail->main->customer_id;
        $image = $queryDetail->image;
        $dimension_string = $queryDetail->dimension;
        $dimensions = json_decode($dimension_string);
        $integers = [];

        $data = DB::table('quote_versions as q_v')
            ->join('us_customer_order_latest_details as q_d', 'q_v.query_detail_id', '=', 'q_d.id')
            ->join('us_customer_order_latests as q', 'q_v.us_customer_order_id', '=', 'q.id')
            ->leftJoin('users as u', 'q_v.sale_rep_id', '=', 'u.id')
            ->leftJoin('customers as c', 'q_v.customer_id', '=', 'c.id')
            ->selectRaw("
    q_v.id as version_id,
    q_v.query_detail_id as id,
    q_v.customer_id,
    q_v.dimension,
    q_v.dimensions_1dp,
    q_v.board_id,
    q_v.first,
    q_v.pasting,
    q_v.glass,
    q_v.bossing,
    q_v.extra_finishes,
    q_v.cut,
    q_v.zipper,
    q_v.tear_notch,
    q_v.hole,
    q_v.approved,
    q_v.sku_qty1,
    q_v.sku_qty2,
    q_v.sku_qty3,
    q_v.unit_cost1 as cost1,
    q_v.unit_cost2 as cost2,
    q_v.unit_cost3 as cost3,
    q_v.no_of_qty as no_of_sku,
    q_v.sale_rep_id as sal_rep,
    c.company_name as customer,
    u.name as sal_rep_name,
    q.id as query_id,
    q.ref_order_id,
    q.status_order,
    q_d.deleted_at,
    (SELECT COUNT(*) FROM quote_versions qv2 WHERE qv2.query_detail_id = q_d.id) as quote_versions_count
")
            ->where('q_v.unit_cost1', '!=', null)
            ->where('q_v.image', $image);
        if ($selectedType && $selectedType != "") {
            if ($selectedType === "dimension") {
                $data = $data->where("q_v.dimensions_1dp", $queryDetail->dimensions_1dp);
            } else {
                $area = $queryDetail->area;
                $percentageMargin = 2;
                $percentageMarginArea = $area * ($percentageMargin / 100);
                $areaBetween = [$area - $percentageMarginArea, $area + $percentageMarginArea];
                $data = $data->whereBetween("q_v.area", $areaBetween);
            }
        }
        $data = $data->orderBy("q.id", "desc")
            // ->limit(100) // Limit results to improve performance
            ->get();
        $modifiedData = [];
        $noOfSku = $queryDetail->no_of_qty;
        $finishes = $this->getFinishesForDetail($queryDetail);

        foreach ($data as $row) {
            $matches = [];


            $finishesThisRow = $this->getFinishesForDetail($row);

            if ($finishesThisRow["uv"] == $finishes["uv"]) {
                $matches["u"] = "U";
            }
            if ($finishesThisRow["finishes"] == $finishes["finishes"]) {
                $matches["f"] = "F";
            }
            if ($finishesThisRow["otherFinishings"] == $finishes["otherFinishings"]) {
                $matches["o"] = "O";
            } else {
                $matches["d"] = "D";
            }

            if ($row->board_id == $queryDetail->board_id) {
                $matches["m"] = "M";
            }
            if ($row->version_id == 32481) {
                // dd($row);
            }
            $skuClass = $row->no_of_sku > $noOfSku ? "sku-high" : ($row->no_of_sku < $noOfSku ? "sku-low" : "");
            for ($i = 1; $i <= 3; $i++) {
                $qty = "sku_qty" . $i;
                $qty = array_sum(json_decode($row->$qty));
                $price = "cost" . $i;
                $status = $row->approved == $i ? "Approved" : "Pending";
                $dimension = "(" . implode(" x ", json_decode($row->dimension)) . ")";
                $modifiedData[] = [
                    "customer_id" => $row->customer_id,
                    "qty" => $qty,
                    "price" => $row->$price,
                    "status" => $status,
                    "ref_order_id" => $row->ref_order_id,
                    "id" => $row->query_id,
                    "sal_rep" => $row->sal_rep,
                    "customer" => $row->customer,
                    "sal_rep_name" => $row->sal_rep_name,
                    "dimension" => $dimension,
                    "no_of_sku" => $row->no_of_sku,
                    "skuClass" => $skuClass,
                    "deleted_at" => $row->deleted_at,
                    "matches" => $matches,
                    "version_id" => $row->version_id,
                    "tier" => $i,
                    "versions" => $row->quote_versions_count,
                    "query_detail_id" => $row->id,
                ];
            }
        }
        $eComUsers = User::whereHas('roles', function ($q) {
            $q->where('name', 'e_com_user');
        })->pluck("id")->toArray();
        $queryDetailQty = [array_sum(json_decode($queryDetail->sku_qty1)), array_sum(json_decode($queryDetail->sku_qty2)), array_sum(json_decode($queryDetail->sku_qty3))];

        $html = view('vendor.voyager.product-history-data', compact('modifiedData', 'customer_id', 'queryDetail', 'eComUsers', 'queryDetailQty', 'allTypes', 'selectedType', 'currentSaleRep'))->render();

        \Log::info("query end");
        return compact("html");
    }

    public function getQuoteVersionHistory($queryDetailId)
    {
        if (!checkUserRoles('admin')) {
            return response()->json(['status' => 'error', 'message' => 'Access denied'], 403);
        }

        $versions = DB::table('quote_versions')
            ->where('query_detail_id', $queryDetailId)
            ->orderBy('id')
            ->get();

        if ($versions->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => 'No versions found'], 404);
        }

        $boardIds = $versions->pluck('board_id')->filter()->unique()->values();
        $materials = $boardIds->isNotEmpty()
            ? DB::table('us_order_materials')->whereIn('id', $boardIds)->pluck('product_name', 'id')
            : collect();

        $rows = [];
        foreach ($versions as $index => $version) {
            $rows[] = [
                'version' => $index + 1,
                'dimensions' => $this->formatVersionDimensions($version->dimension),
                'sku' => (string) ($version->no_of_qty ?? ''),
                'qty_t1' => (string) $this->sumSkuQty($version->sku_qty1),
                'qty_t2' => (string) $this->sumSkuQty($version->sku_qty2),
                'qty_t3' => (string) $this->sumSkuQty($version->sku_qty3),
                'price_t1' => $this->formatVersionPrice($version->unit_cost1 ?? null),
                'price_t2' => $this->formatVersionPrice($version->unit_cost2 ?? null),
                'price_t3' => $this->formatVersionPrice($version->unit_cost3 ?? null),
                'material' => (string) ($materials[$version->board_id] ?? ''),
                'finishes' => $this->formatVersionFinishes($version),
            ];
        }

        return response()->json([
            'status' => 'success',
            'query_detail_id' => (int) $queryDetailId,
            'versions' => $rows,
        ]);
    }

    private function formatVersionDimensions($dimension)
    {
        $decoded = json_decode($dimension ?? '[]', true);
        if (!is_array($decoded) || empty($decoded)) {
            return '';
        }

        return '(' . implode(' x ', $decoded) . ')';
    }

    private function sumSkuQty($skuQty)
    {
        $decoded = json_decode($skuQty ?? '[]', true);
        if (!is_array($decoded)) {
            return 0;
        }

        return array_sum($decoded);
    }

    private function formatVersionPrice($price)
    {
        if ($price === null || $price === '') {
            return '';
        }

        return number_format((float) $price, 3, '.', '');
    }

    private function formatVersionFinishes($row)
    {
        $finishes = $this->getFinishesForDetail($row);
        $parts = array_merge($finishes['uv'], $finishes['finishes'], $finishes['otherFinishings']);

        return implode(', ', array_filter($parts));
    }

    function getFinishesForDetail($queryDetail,$finishingOptionDevNames = [])
    {
        $allFinishings = @$queryDetail->all_finishes ? explode(",", $queryDetail->all_finishes) : [];

        $glass = json_decode($queryDetail->glass) ?? [];
        $uv = $finishes = [];

        $spot_uv = $finishingOptionDevNames['spot_uv'] ?? [];
        $spot_uv_3d_raised = $finishingOptionDevNames['spot_uv_3d_raised'] ?? [];

        foreach ($glass as $finish) {
            if(in_array($finish,$spot_uv)){
                $uv[] = "spot_uv";
            } elseif(in_array($finish,$spot_uv_3d_raised)){
                $uv[] = "spot_uv_3d_raised";
            } else {
                $finishes[] = $finish;
            }
        }
        $otherFinishingsArr = [
            json_decode($queryDetail->first) ?? [],
            json_decode($queryDetail->pasting) ?? [],
            json_decode($queryDetail->extra_finishes) ?? [],
            json_decode($queryDetail->cut) ?? [],
            $queryDetail->zipper && $queryDetail->zipper != "null" && $queryDetail->zipper != "" ? [$queryDetail->zipper] : [],
            $queryDetail->tear_notch == 1 ? ["Tear Notch"] : [],
            $queryDetail->hole != null && $queryDetail->hole != "" && $queryDetail->hole != 0 ? ["Hang Hole (" . $queryDetail->hole . ")"] : [],
        ];
        $otherFinishings = [];
        foreach ($otherFinishingsArr as $key => $item) {
            $otherFinishings = array_merge($otherFinishings, $item);
        }
        if ($allFinishings) {
            $remainingFinishings = array_diff($allFinishings, array_merge($uv, $finishes, $otherFinishings));
            $otherFinishings = array_merge($otherFinishings, $remainingFinishings);
        }
        return compact("uv", "finishes", "otherFinishings");
    }

    function syncInOdoo(Request $request, $customerId)
    {
        $customer = Customer::find($customerId);
        if (!$customer) {
            return response()->json(['status' => 'error', 'message' => 'Customer not found']);
        }
        if ($customer->odoo_id != null) {
            return response()->json(['status' => 'error', 'message' => 'Customer already in Odoo']);
        }
        //        dd($customer);
        sendCustomerInOdoo($customer);
        $customer = Customer::find($customerId);
        $odoo_id = $customer->odoo_id;
        return response()->json(['status' => 'success', 'message' => 'Customer sent in Odoo', 'data' => ['odoo_id' => $odoo_id]]);
    }


    function changeCreditCharge(Request $request, $customerId)
    {
        if (checkUserRoles("admin")) {
            $customer = Customer::find($customerId);
            if (!$customer) {
                return response()->json(['status' => 'error', 'message' => 'Customer not found']);
            }
            $customer->credit_charge = $request->credit_charge;
            $customer->save();
            return response()->json(['status' => 'success', 'message' => 'Customer sent in Odoo']);
        } else {
            return response()->json(['status' => 'error', 'message' => 'Access Denied']);
        }
    }

    /**
     * Build dimension search query for finding similar dimensions
     * Searches for exact dimension match OR dimensions with same integer values (one digit after decimal)
     */
    private function buildDimensionSearchQuery($query, $dimensions, $dimension_string, $tableAlias = 'q_d')
    {
        // Calculate truncated dimensions for comparison (one decimal place)
        $truncatedDimensions = array_map(function ($dim) {
            return floor((float)$dim * 10) / 10;
        }, $dimensions);

        $rawConditions = [];
        $bindings = [];

        foreach ($truncatedDimensions as $i => $value) {
            // ✅ Use correct JSON path syntax '$[0]', '$[1]', '$[2]'
            $rawConditions[] = "FLOOR(CAST(JSON_UNQUOTE(JSON_EXTRACT({$tableAlias}.dimension, '$[{$i}]')) AS DECIMAL(10,2)) * 10) / 10 = ?";
            $bindings[] = $value;
        }

        $rawQuery = implode(" AND ", $rawConditions);

        return $query->where(function ($q) use ($tableAlias, $dimension_string, $rawQuery, $bindings) {
            // First try exact JSON match
            $q->orWhere("{$tableAlias}.dimension", $dimension_string);

            // Then try matching dimension by dimension
            if (!empty($rawQuery)) {
                $q->orWhereRaw("({$rawQuery})", $bindings);
            }
        });
    }

    function getMenuList()
    {
        $menus = menu('admin', '_json');
        $data = [];
        foreach ($menus as $item) {
            if ($item->children->count() > 0) {
                foreach ($item->children as $child) {
                    $data[] = [
                        'id' => $child->id,
                        'title' => $child->title,
                        'url' => $child->href,
                        'icon' => $child->icon_class,
                    ];
                }
            } else {
                $data[] = [
                    'id' => $item->id,
                    'title' => $item->title,
                    'url' => $item->href,
                    'icon' => $item->icon_class,
                ];
            }
        }
        // dd($data);
        return response()->json($data);
    }
}
