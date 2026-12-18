<?php

namespace App\Http\Controllers;

use App\Audit;
use App\Models\ChangingInvoice;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\UsCustomerOrderImg;
use App\Models\User;
use App\Models\UsOrderMaterial;
use App\Models\UsOrderPackingList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PendingForApprovalController extends Controller
{
    public function index()
    {
        $tab=[];
        $key=0;
        $user=auth()->user();

            $pending_for_approval = Invoice::wherehas('changing_required', function ($q) {
                $q->where('invoice_id', '!=', null);
            })->get();
        $status = $user->hasRole('supervisor') ? [1] : $user->hasRole('accountant') ? [0] : [1,0];
        $packing_lists = UsOrderPackingList::whereIn('inv_status', $status);
        $pak = (clone $packing_lists)->where("country_type",1)->get();
        $china = (clone $packing_lists)->where("country_type",2)->get();
        $usa = (clone $packing_lists)->where("country_type",3)->get();
        $list = compact('pak', 'china', 'usa');

        if($user->hasRole('admin')){
            $tab[$key]['name']='Invoice Changing';
            $tab[$key]['data']=$pending_for_approval;
            $tab[$key]['file']='vendor.voyager.pending_for_approval.invoice_change_table';
            $key++;
        }
        if($user->hasRole('admin')){
            $tab[$key]['name']='Packing List';
            $tab[$key]['data']=$list;
            $tab[$key]['file']='vendor.voyager.pending_for_approval.packing_list_table';
            $key++;
        }
        if($user->hasRole('admin')){
            $tab=$this->artwork_aprpoval($tab,$key);
            $key++;
        }


        return view('vendor.voyager.pending_for_approval.browse', compact('tab'));
    }
    public function artwork_aprpoval($tab,$key)
    {
        $pdfs = DB::table('pdfs')
            ->leftJoin('customers', 'customers.id', 'pdfs.customer_id')
            ->leftJoin('users as sale_rep', 'sale_rep.id', 'pdfs.user_id')
            ->leftJoin('users as designer', 'designer.id', 'pdfs.designer_name')
            ->leftJoin('invoices', 'invoices.id', 'pdfs.invoice_id')
            ->leftJoin('invoice_details', 'invoice_details.pdf_id', 'pdfs.id')
            ->leftJoin('us_customer_order', 'invoice_details.id', 'us_customer_order.invoice_detail_id')
            ->select('pdfs.id', 'pdfs.serial', 'pdfs.invoice_id', 'customers.company_name as company_name',
                'sale_rep.name as sale_rep_name', 'pdfs.name as job_name', 'designer.name as designer_name', 'pdfs.design_type as design_type',
                'pdfs.status as status','pdfs.designer_name as designer_id',
                DB::raw("DATE_FORMAT(pdfs.created_at, '%Y-%m-%d %H:%i:%s') as created_at"),
                DB::raw("CONCAT(LPAD(us_customer_order.ref_order_id, GREATEST(4, LENGTH(us_customer_order.ref_order_id)), '0'), DATE_FORMAT(us_customer_order.job_date, '-%Y-%m')) AS ref_order_id")

            )
            ->where("pdfs.dieline_type",'!=',1)
            ->where("pdfs.is_approve",0)
            ->orderBy("id","desc")->get();
             $designers = User::whereHas('role', function ($q) {$q->where('name', 'designer');})->get();
            $tab[$key]['name']='Artwork Approval';
            $tab[$key]['data']=$pdfs;
            $tab[$key]['designers']=$designers;
            $tab[$key]['file']='vendor.voyager.pending_for_approval.artwork_approval';
            return $tab;
    }








    //
}
