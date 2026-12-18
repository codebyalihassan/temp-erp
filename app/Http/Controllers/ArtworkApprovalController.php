<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Models\InvoiceDetail;
use App\Models\UsCustomerOrder;
use App\Models\User;
use App\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ArtworkApprovalController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function index()
    {
        $pdfs = DB::table('pdfs')
            ->leftJoin('customers', 'customers.id', 'pdfs.customer_id')
            ->leftJoin('users as sale_rep', 'sale_rep.id', 'pdfs.user_id')
            ->leftJoin('users as designer', 'designer.id', 'pdfs.designer_name')
            ->leftJoin('invoices', 'invoices.id', 'pdfs.invoice_id')
            ->leftJoin('invoice_details', 'invoice_details.pdf_id', 'pdfs.id')
            ->leftJoin('us_customer_order', 'invoice_details.id', 'us_customer_order.invoice_detail_id')
            ->select(
                'pdfs.id',
                'pdfs.serial',
                'pdfs.invoice_id',
                'customers.company_name as company_name',
                'sale_rep.name as sale_rep_name',
                'pdfs.name as job_name',
                'designer.name as designer_name',
                'pdfs.design_type as design_type',
                'pdfs.status as status',
                'pdfs.designer_name as designer_id',
                'design_status',
                DB::raw('COALESCE(pdfs.customer_order_type, us_customer_order.order_type) as order_type'),
                DB::raw("DATE_FORMAT(pdfs.created_at, '%Y-%m-%d %H:%i:%s') as created_at"),
                DB::raw("CONCAT(LPAD(us_customer_order.ref_order_id, GREATEST(4, LENGTH(us_customer_order.ref_order_id)), '0'), DATE_FORMAT(us_customer_order.job_date, '-%Y-%m')) AS ref_order_id")
            )
            ->where("pdfs.dieline_type", '!=', 1)
            ->where("pdfs.is_approve", 0)
            ->where("pdfs.status", '!=', 4);
        if (!checkUserRoles('it_department')) {
            $pdfs = $pdfs->whereNotIn('pdfs.user_id', [10]);
        }
        $pdfs = $pdfs->orderBy("id", "desc")
            ->get();

        $designers = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();

        return view('vendor.voyager.artwork-approvals.browse', compact('pdfs', 'designers'));
    }

    public function changeDesigner(Request $request, $serial)
    {
        $pdf = Pdf::where("serial", $serial)->first();
        if ($pdf) {
            $pdf->designer_name = $request->designer_id;
            $pdf->save();
            return redirect()->back()->with(['message' => "Designer Changed Successfully", 'alert-type' => 'success']);
        }
        return redirect()->back()->with(['message' => "Artwork not found", 'alert-type' => 'error']);
    }

    public function update(Request $request, $serial)
    {
        $pdf = Pdf::where("serial", $serial)->first();
        if (!$pdf) {
            return redirect()->back()->with(['message' => "Artwork not found", 'alert-type' => 'error']);
        }

        $requiresOrderType = in_array((string) $pdf->design_type, ['Design', 'Design_Manual'], true);
        $allowedOrderTypes = array_keys(orderTypes());

        $rules = [
            'designer_id' => 'required|integer|exists:users,id',
            'action_type' => 'nullable|string|in:save,approve',
        ];
        $messages = [
            'designer_id.required' => 'Designer is required.',
            'designer_id.exists' => 'Selected designer is invalid.',
        ];

        if ($requiresOrderType) {
            $rules['order_type'] = ['required', 'string', Rule::in($allowedOrderTypes)];
            $messages['order_type.required'] = 'Order type is required.';
            $messages['order_type.in'] = 'Selected order type is invalid.';
        }

        $request->validate($rules, $messages);

        $pdf->designer_name = (int) $request->designer_id;
        if ($requiresOrderType) {
            $pdf->customer_order_type = $request->order_type;
        }
        $pdf->save();

        if ($requiresOrderType) {
            $invoiceDetailIds = InvoiceDetail::query()->where('pdf_id', $pdf->id)->pluck('id');
            if ($invoiceDetailIds->isEmpty() && $pdf->invoice_id) {
                $invoiceDetailIds = InvoiceDetail::query()->where('invoice_id', $pdf->invoice_id)->pluck('id');
            }
            if ($invoiceDetailIds->isNotEmpty()) {
                $this->updateOrderTypeForDetails($invoiceDetailIds, $request->order_type);
            }
        }

        if ($request->input('action_type') === 'save') {
            return redirect()->back()->with(['message' => "Artwork Info Saved Successfully", 'alert-type' => 'success']);
        }

        if (!(int) $pdf->designer_name) {
            return redirect()->back()->with(['message' => "Designer Not Assigned", 'alert-type' => 'error']);
        }

        $pdf->is_approve = 1;
        $pdf->save();

        sendDesignAssignedMessages($pdf);

        return redirect()->back()->with(['message' => "Artwork Approved Successfully", 'alert-type' => 'success']);
    }

    protected function updateOrderTypeForDetails($invoiceDetailIds, $orderType): void
    {
        $orders = UsCustomerOrder::query()->whereIn('invoice_detail_id', $invoiceDetailIds)->get();
        foreach ($orders as $order) {
            if ((string) $order->order_type === (string) $orderType) {
                continue;
            }
            $order->order_type = $orderType;
            $order->save();
        }
    }
}
