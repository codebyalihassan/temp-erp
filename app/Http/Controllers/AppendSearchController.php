<?php

namespace App\Http\Controllers;


use App\Models\Customer;
use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsEstimateInvoice;
use App\Models\UsOrderPackingList;
use App\Models\User;
use App\Pdf;
use App\Project;
use Illuminate\Http\Request;

class AppendSearchController extends Controller
{
    public function search(Request $request)
    {
      $id=$request->id;
      $module=$request->module;
        if (strpos($id, 'P-') === false) {
            $cleanOrder = str_replace("-", "", $id);
        } else {
            $cleanOrder = $id;
        }

        $query = collect([]);
        $estimate = collect([]);
        $invoice = collect([]);
        $order = collect([]);
        $paking_list = collect([]);
        $project = collect([]);
        $pdfs=collect([]);

        if($module=="all" || $module=="Quote"){
              if(is_numeric($cleanOrder)){
                  $query = UsCustomerOrderLastest::where('ref_order_id', 'LIKE',$cleanOrder . '%')->orderBy('updated_at', 'desc')->get();
              }else{
                  $query = UsCustomerOrderLastest::whereHas('order_Detail', function ($q) use ($cleanOrder) {
                      $q->where('job_name', 'LIKE',$cleanOrder . '%');
                  })->orderBy('updated_at', 'desc')->get();

              }
          }
          if($module=="all" || $module=="Estimate"){
              if(is_numeric($cleanOrder)) {
                  $estimate = UsEstimateInvoice::where('id', 'LIKE', $cleanOrder . '%')->orderBy('updated_at', 'desc')->get();
              }else{
                  $estimate = UsEstimateInvoice::whereHas('estimate_detail',function ($q) use ($cleanOrder) {
                      $q->where('heading', 'LIKE',$cleanOrder . '%');
                  })->orderBy('updated_at', 'desc')->get();
              }
          }
          if($module=="all" || $module=="Invoice"){
              if(is_numeric($cleanOrder)) {
                  $invoice = Invoice::where('id', 'LIKE',$cleanOrder . '%')->orderBy('updated_at', 'desc')->get();
              }else{
                  $invoice = Invoice::whereHas('estimate_detail',function ($q) use ($cleanOrder) {
                      $q->where('heading', 'LIKE',$cleanOrder . '%');
                  })->orderBy('updated_at', 'desc')->get();
              }
          }
        if($module=="all" || $module=="Order"){
            if(is_numeric($cleanOrder)) {
                $order = UsCustomerOrder::where('ref_order_id', 'LIKE',$cleanOrder . '%')->orderBy('updated_at', 'desc')->get();
            }else{
                $order = UsCustomerOrder::whereHas('order_takingDetail',function ($q) use ($cleanOrder) {
                    $q->where('job_name', 'LIKE',$cleanOrder . '%');
                })->orderBy('updated_at', 'desc')->get();
            }
        }
        if($module=="all" || $module=="Packing List"){
            if(is_numeric($cleanOrder)) {
                $paking_list = UsOrderPackingList::where('ref_no', 'LIKE',$cleanOrder . '%')->orderBy('updated_at', 'desc')->get();
            }else{
                $paking_list = UsOrderPackingList::whereHas('packingDetail',function ($q) use ($cleanOrder) {
                    $q->where('commodity', 'LIKE',$cleanOrder . '%');
                })->orderBy('updated_at', 'desc')->get();
            }
        }
        if($module=="all" || $module=="Project"){
            if(is_numeric($cleanOrder)) {
                $project = Project::where('project_no', 'LIKE',$cleanOrder . '%')->orderBy('updated_at', 'desc')->get();
            }else{
                $project = Project::where('project_name', 'LIKE',$cleanOrder . '%')->orwhere('project_no', 'LIKE',$cleanOrder . '%')->orderBy('updated_at', 'desc')->get();
            }
        }
        if($module=="all" || $module=="Share & Approve"){
                $pdfs = Pdf::where('name', 'LIKE',$cleanOrder . '%')->orwhere('serial', 'LIKE',$cleanOrder . '%')->orderBy('updated_at', 'desc')->get();
        }



        return view('vendor.voyager.appendsearch', compact('query','module','estimate','invoice','order','paking_list','project','pdfs'));


    }

    /**
     * Name-based search: return matching customers / users as selectable cards.
     */
    public function searchByName(Request $request)
    {
        $term = trim((string) $request->id);
        $customerMatches = collect();
        $userMatches = collect();

        if (strlen($term) < 3) {
            return view('vendor.voyager.appendsearch-by-name', compact('customerMatches', 'userMatches', 'term'));
        }

        $like = '%' . $term . '%';

        $customers = Customer::where('company_name', 'LIKE', $like)
            ->orderBy('company_name')
            ->limit(5)
            ->get(['id','company_name']);

        $customerMatches = $customers->map(function (Customer $customer) {
            return (object) [
                'type' => 'customer',
                'id' => $customer->id,
                'title' => $customer->company_name,
            ];
        });
        $users = User::query()
            ->where('name', 'LIKE', $like)
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name']);

        $userMatches = $users->map(function (User $user) {
            return (object) [
                'type' => 'user',
                'id' => $user->id,
                'title' => $user->name,
            ];
        });

        return view('vendor.voyager.appendsearch-by-name', compact('customerMatches', 'userMatches', 'term'));
    }

    /**
     * Records for a selected customer or sales rep (checked modules only).
     * modules: quotes,invoices,orders,packing
     * priority: JSON map of module => click timestamp (higher = on top)
     */
    public function searchByNameRecords(Request $request)
    {
        $type = $request->get('type');
        $id = (int) $request->get('id');
        $isCustomer = $type === 'customer';
        $limit = 4;
        $matchKey = $isCustomer ? 'customer' : 'user';

        $allowed = ['quotes', 'invoices', 'orders', 'packing'];
        $modules = array_values(array_filter(
            array_map('trim', explode(',', (string) $request->get('modules', 'quotes,invoices'))),
            function ($module) use ($allowed) {
                return in_array($module, $allowed, true);
            }
        ));

        if (empty($modules)) {
            $modules = ['quotes', 'invoices'];
        }

        $priority = json_decode((string) $request->get('priority', '{}'), true);
        if (!is_array($priority)) {
            $priority = [];
        }

        usort($modules, function ($a, $b) use ($priority) {
            return ((int) ($priority[$b] ?? 0)) <=> ((int) ($priority[$a] ?? 0));
        });

        if ($isCustomer) {
            $customer = Customer::find($id);
            $title = optional($customer)->company_name ?: optional($customer)->name ?: 'Customer';
        } else {
            $title = optional(User::find($id))->name ?: 'Sales Rep';
        }

        $quotes = collect();
        $invoices = collect();
        $orders = collect();
        $packingLists = collect();
        $hasMoreQuotes = false;
        $hasMoreInvoices = false;
        $hasMoreOrders = false;
        $hasMorePacking = false;

        foreach ($modules as $module) {
            if ($module === 'quotes') {
                $items = $this->fetchQuotesForMatch($matchKey, $id, 0, $limit);
                $hasMoreQuotes = $items->count() > $limit;
                $quotes = $items->take($limit);
            } elseif ($module === 'invoices') {
                $items = $this->fetchInvoicesForMatch($matchKey, $id, 0, $limit);
                $hasMoreInvoices = $items->count() > $limit;
                $invoices = $items->take($limit);
            } elseif ($module === 'orders') {
                $items = $this->fetchOrdersForMatch($matchKey, $id, 0, $limit);
                $hasMoreOrders = $items->count() > $limit;
                $orders = $items->take($limit);
            } elseif ($module === 'packing') {
                $items = $this->fetchPackingForMatch($matchKey, $id, 0, $limit);
                $hasMorePacking = $items->count() > $limit;
                $packingLists = $items->take($limit);
            }
        }

        $moduleOrder = $modules;

        return view('vendor.voyager.appendsearch-by-name-records', compact(
            'quotes',
            'invoices',
            'orders',
            'packingLists',
            'isCustomer',
            'title',
            'type',
            'id',
            'hasMoreQuotes',
            'hasMoreInvoices',
            'hasMoreOrders',
            'hasMorePacking',
            'moduleOrder'
        ));
    }

    /**
     * Load next page for a module.
     */
    public function searchByNameMore(Request $request)
    {
        $type = $request->get('type');
        $id = (int) $request->get('id');
        $module = $request->get('module'); // quotes | invoices | orders | packing
        $offset = max(0, (int) $request->get('offset', 0));
        $limit = 4;
        $isCustomer = $type === 'customer';
        $matchKey = $isCustomer ? 'customer' : 'user';

        $quotes = collect();
        $invoices = collect();
        $orders = collect();
        $packingLists = collect();

        if ($module === 'invoices') {
            $items = $this->fetchInvoicesForMatch($matchKey, $id, $offset, $limit);
            $hasMore = $items->count() > $limit;
            $invoices = $items->take($limit);
            $nextOffset = $offset + $invoices->count();
        } elseif ($module === 'orders') {
            $items = $this->fetchOrdersForMatch($matchKey, $id, $offset, $limit);
            $hasMore = $items->count() > $limit;
            $orders = $items->take($limit);
            $nextOffset = $offset + $orders->count();
        } elseif ($module === 'packing') {
            $items = $this->fetchPackingForMatch($matchKey, $id, $offset, $limit);
            $hasMore = $items->count() > $limit;
            $packingLists = $items->take($limit);
            $nextOffset = $offset + $packingLists->count();
        } else {
            $module = 'quotes';
            $items = $this->fetchQuotesForMatch($matchKey, $id, $offset, $limit);
            $hasMore = $items->count() > $limit;
            $quotes = $items->take($limit);
            $nextOffset = $offset + $quotes->count();
        }

        return view('vendor.voyager.appendsearch-by-name-more', compact(
            'module',
            'quotes',
            'invoices',
            'orders',
            'packingLists',
            'hasMore',
            'nextOffset',
            'type',
            'id'
        ));
    }

    protected function fetchQuotesForMatch(string $matchKey, int $id, int $offset, int $limit)
    {
        $query = UsCustomerOrderLastest::query()
            ->with(['order_Detail', 'customer:id,company_name,name', 'sale_represent:id,name'])
            ->whereIn('status_order', [4, 5])
            ->orderByDesc('quote_date');

        if ($matchKey === 'customer') {
            $query->where('customer_id', $id);
        } else {
            $query->where('sale_representative_id', $id);
        }

        return $query->skip($offset)->take($limit + 1)->get();
    }

    protected function fetchInvoicesForMatch(string $matchKey, int $id, int $offset, int $limit)
    {
        $query = Invoice::query()
            ->with(['estimate_detail', 'customer:id,company_name,name', 'sale_person_name:id,name'])
            ->orderByDesc('created_at');

        if ($matchKey === 'customer') {
            $query->where('customer_id', $id);
        } else {
            $query->where('sale_rep', $id);
        }

        return $query->skip($offset)->take($limit + 1)->get();
    }

    protected function fetchOrdersForMatch(string $matchKey, int $id, int $offset, int $limit)
    {
        $query = UsCustomerOrder::query()
            ->with(['order_takingDetail', 'customer:id,company_name,name', 'sale_represent:id,name'])
            ->orderByDesc('created_at');

        if ($matchKey === 'customer') {
            $query->where('customer_id', $id);
        } else {
            $query->where('sale_rep', $id);
        }

        return $query->skip($offset)->take($limit + 1)->get();
    }

    protected function fetchPackingForMatch(string $matchKey, int $id, int $offset, int $limit)
    {
        $query = UsOrderPackingList::query()
            ->with(['customer:id,company_name,name'])
            ->orderByDesc('updated_at');

        if ($matchKey === 'customer') {
            $query->where('customer_id', $id);
        } else {
            $query->whereHas('customer', function ($q) use ($id) {
                $q->where('sale_representative', $id);
            });
        }

        return $query->skip($offset)->take($limit + 1)->get();
    }
}
