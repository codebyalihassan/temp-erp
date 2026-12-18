<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\SampleRequest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class SampleRequestController extends Controller
{
    public function index()
    {
        $query = SampleRequest::with([
            'customer:id,company_name,name',
            'cad:id,cad_no,serial,name',
            'saleRep:id,name',
            'designer:id,name',
        ]);

        if ($this->canDesignerRole() && !checkUserRoles('admin') && !checkUserRoles('sales', 'sale-head')) {
            $query->whereIn('status', [
                SampleRequest::STATUS_WITH_DESIGNER,
                SampleRequest::STATUS_COMPLETED,
            ]);
        } elseif (checkUserRoles('sales', 'sale-head') && !checkUserRoles('admin')) {
            $query->whereIn('sale_rep_id', getChildSaleRepIds());
        }

        $requests = $query->orderByDesc('id')->get();

        return view('vendor.voyager.sample-request.browse', compact('requests'));
    }

    public function create()
    {
        if (!$this->canSaleRepAct()) {
            return redirect()->to(url('admin/sample-requests'))
                ->with(['message' => 'Only sale rep can create sample requests.', 'alert-type' => 'error']);
        }

        $customers = $this->saleRepCustomers();

        return view('vendor.voyager.sample-request.form', [
            'mode' => 'create',
            'customers' => $customers,
            'sampleRequest' => null,
        ]);
    }

    public function show($id)
    {
        $sampleRequest = SampleRequest::with([
            'customer:id,company_name,name,email,phone_no',
            'cad:id,cad_no,serial,name,size',
            'saleRep:id,name',
            'designer:id,name',
            'completedBy:id,name',
        ])->findOrFail($id);

        if (!$this->canView($sampleRequest)) {
            return redirect()->to(url('admin/sample-requests'))
                ->with(['message' => 'Access denied.', 'alert-type' => 'error']);
        }

        $canEdit = $this->canSaleRepEdit($sampleRequest);
        $canSend = $canEdit;
        $canReverse = $this->canDesignerAct($sampleRequest);
        $canComplete = $this->canDesignerAct($sampleRequest);

        return view('vendor.voyager.sample-request.form', [
            'mode' => 'view',
            'sampleRequest' => $sampleRequest,
            'customers' => collect([$sampleRequest->customer])->filter(),
            'canEdit' => $canEdit,
            'canSend' => $canSend,
            'canReverse' => $canReverse,
            'canComplete' => $canComplete,
        ]);
    }

    public function edit($id)
    {
        $sampleRequest = SampleRequest::with(['customer', 'cad'])->findOrFail($id);

        if (!$this->canSaleRepEdit($sampleRequest)) {
            return redirect()->to(url('admin/sample-requests/' . $id))
                ->with(['message' => 'This sample request cannot be edited in the current status.', 'alert-type' => 'error']);
        }

        $customers = $this->saleRepCustomers();

        return view('vendor.voyager.sample-request.form', [
            'mode' => 'edit',
            'sampleRequest' => $sampleRequest,
            'customers' => $customers,
        ]);
    }

    public function store(Request $request)
    {
        if (!$this->canSaleRepAct()) {
            return redirect()->to(url('admin/sample-requests'))
                ->with(['message' => 'Only sale rep can create sample requests.', 'alert-type' => 'error']);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
            'cad_id' => 'nullable|exists:pdfs,id',
            'with_printing' => 'required|in:0,1',
            'attachment' => 'nullable|string',
            'comments' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with(['message' => $validator->errors()->first(), 'alert-type' => 'error']);
        }

        $withPrinting = (int) $request->with_printing === SampleRequest::PRINTING_WITH;
        $attachments = $this->normalizeAttachments($request->attachment);
        if ($withPrinting && empty($attachments)) {
            return redirect()->back()
                ->withInput()
                ->with(['message' => 'Attachments are required for With Printing sample requests.', 'alert-type' => 'error']);
        }

        $cad = $this->resolveCad($request);
        if ($request->filled('cad_id') && !$cad) {
            return redirect()->back()
                ->withInput()
                ->with(['message' => 'Selected CAD does not belong to this customer.', 'alert-type' => 'error']);
        }

        $sampleRequest = SampleRequest::create([
            'customer_id' => $request->customer_id,
            'cad_id' => $cad->id ?? null,
            'cad_no' => $cad->cad_no ?? null,
            'with_printing' => $withPrinting ? SampleRequest::PRINTING_WITH : SampleRequest::PRINTING_WITHOUT,
            'attachment' => empty($attachments) ? null : json_encode($attachments),
            'comments' => null,
            'status' => SampleRequest::STATUS_PENDING,
            'sale_rep_id' => Auth::id(),
            'designer_id' => null,
        ]);

        $sampleRequest->setOpenComment($request->comments);
        $sampleRequest->save();

        return redirect()
            ->to(url('admin/sample-requests'))
            ->with(['message' => 'Sample request submitted successfully.', 'alert-type' => 'success']);
    }

    public function update(Request $request, $id)
    {
        $sampleRequest = SampleRequest::findOrFail($id);

        if (!$this->canSaleRepEdit($sampleRequest)) {
            return redirect()->to(url('admin/sample-requests/' . $id))
                ->with(['message' => 'This sample request cannot be edited in the current status.', 'alert-type' => 'error']);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
            'cad_id' => 'nullable|exists:pdfs,id',
            'with_printing' => 'required|in:0,1',
            'attachment' => 'nullable|string',
            'comments' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with(['message' => $validator->errors()->first(), 'alert-type' => 'error']);
        }

        $withPrinting = (int) $request->with_printing === SampleRequest::PRINTING_WITH;
        $attachments = $this->normalizeAttachments($request->attachment);
        if ($withPrinting && empty($attachments)) {
            return redirect()->back()
                ->withInput()
                ->with(['message' => 'Attachments are required for With Printing sample requests.', 'alert-type' => 'error']);
        }

        $cad = $this->resolveCad($request);
        if ($request->filled('cad_id') && !$cad) {
            return redirect()->back()
                ->withInput()
                ->with(['message' => 'Selected CAD does not belong to this customer.', 'alert-type' => 'error']);
        }

        $sampleRequest->customer_id = $request->customer_id;
        $sampleRequest->cad_id = $cad->id ?? null;
        $sampleRequest->cad_no = $cad->cad_no ?? null;
        $sampleRequest->with_printing = $withPrinting ? SampleRequest::PRINTING_WITH : SampleRequest::PRINTING_WITHOUT;
        $sampleRequest->attachment = empty($attachments) ? null : json_encode($attachments);
        $sampleRequest->setOpenComment($request->comments);
        $sampleRequest->save();

        return redirect()
            ->to(url('admin/sample-requests/' . $sampleRequest->id))
            ->with(['message' => 'Sample request updated successfully.', 'alert-type' => 'success']);
    }

    public function getCads($customerId)
    {
        $customer = Customer::find($customerId);
        if (!$customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found',
                'data' => [],
            ], 404);
        }

        if (checkUserRoles('sales')) {
            $childSaleRepIds = getChildSaleRepIds();
            if (!in_array((int) $customer->sale_representative, array_map('intval', $childSaleRepIds))) {
                return response()->json([
                    'status' => false,
                    'message' => 'Access denied',
                    'data' => [],
                ], 403);
            }
        }

        $cads = Pdf::with('usCustomerOrderImg:id,dimension_name')->where('customer_id', $customerId)
            ->whereNotNull('cad_no')
            ->where('cad_no', '!=', '')
            ->orderBy('cad_no')
            ->get(['id', 'cad_no', 'name', 'dimension', 'product']);

        $data = $cads->map(function ($cad) {
            $dimensionNames = json_decode($cad->usCustomerOrderImg->dimension_name, true);
            $dimensionValues = json_decode($cad->dimension, true);

            $dimensions = [];
            $dimenstionsStrArr = [];
            foreach ($dimensionValues as $key => $dimension) {
                $dim_name = strtoupper($dimensionNames[$key]);
                $dimensions[$dim_name] = $dimension;
                $dimenstionsStrArr[] = $dim_name . ": " . $dimension;
            }
            $cad->size = implode(', ', $dimenstionsStrArr);

            $labelParts = array_filter([
                $cad->cad_no ? ('CAD# ' . $cad->cad_no) : null,
                $cad->name,
                $cad->size,
            ]);

            return [
                'id' => $cad->id,
                'cad_no' => $cad->cad_no,
                'serial' => $cad->serial,
                'name' => $cad->name,
                'label' => implode(' — ', $labelParts),
            ];
        })->values();

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function getCadDetails($cadId)
    {
        $cad = Pdf::with('usCustomerOrderImg:id,dimension_name,img_name,type,name')
            ->where('id', $cadId)
            ->whereNotNull('cad_no')
            ->where('cad_no', '!=', '')
            ->first([
                'id', 'serial', 'cad_no', 'name', 'dimension', 'product', 'product_type', 'customer_id',
                'dxf_file1', 'dxf_file2', 'dxf_file3',
            ]);

        if (!$cad) {
            return response()->json([
                'status' => false,
                'message' => 'CAD not found',
            ], 404);
        }

        $customer = Customer::find($cad->customer_id);
        if (!$customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found',
            ], 404);
        }

        if (checkUserRoles('sales')) {
            $childSaleRepIds = getChildSaleRepIds();
            if (!in_array((int) $customer->sale_representative, array_map('intval', $childSaleRepIds))) {
                return response()->json([
                    'status' => false,
                    'message' => 'Access denied',
                ], 403);
            }
        }

        $size = '';
        $dimensionNames = json_decode(optional($cad->usCustomerOrderImg)->dimension_name, true);
        $dimensionValues = json_decode($cad->dimension, true);
        if (is_array($dimensionNames) && is_array($dimensionValues)) {
            $parts = [];
            foreach ($dimensionValues as $key => $dimension) {
                if (!isset($dimensionNames[$key])) {
                    continue;
                }
                $parts[] = strtoupper($dimensionNames[$key]) . ': ' . $dimension;
            }
            $size = implode(', ', $parts);
        }

        $category = null;
        $fileTypeId = $cad->product_type ?: optional($cad->usCustomerOrderImg)->type;
        if ($fileTypeId) {
            $fileType = DB::table('file_types')
                ->where('id', $fileTypeId)
                ->first(['id', 'name', 'image', 'color']);

            if ($fileType) {
                $imagePath = trim((string) ($fileType->image ?? ''));
                $imageUrl = '';
                if ($imagePath !== '') {
                    if (preg_match('#^https?://#i', $imagePath)) {
                        $imageUrl = $imagePath;
                    } else {
                        $imageUrl = asset('storage/' . ltrim($imagePath, '/'));
                    }
                }

                $category = [
                    'id' => $fileType->id,
                    'name' => $fileType->name,
                    'color' => $fileType->color ?: '#1d4ed8',
                    'image' => $imageUrl,
                ];
            }
        }

        $productName = optional($cad->usCustomerOrderImg)->img_name ?: null;

        $jobs = UsCustomerOrderLatestDetails::with('main:id,ref_order_id','usCustomerOrder:id,ref_order_id,order_no')
            ->where('pdf_id', $cad->id)
            ->whereNotNull('job_name')
            ->where('job_name', '!=', '')
            ->orderByDesc('id')
            ->get(['id', 'job_name', 'us_customer_order_id', 'order_no'])
            ->map(function ($job) {
                return [
                    'id' => $job->id,
                    'job_name' => $job->job_name,
                    'query_id' => $job->main->ref_order_id,
                    'order_no' => $job->usCustomerOrder->ref_order_id,
                ];
            })
            ->values();

        $dxfFiles = [];
        foreach ([1, 2, 3] as $i) {
            $url = $cad->{'dxf_file' . $i};
            if (!empty($url)) {
                $dxfFiles[] = [
                    'index' => $i,
                    'url' => $url,
                    'download_url' => url('admin/download-dxf/' . $cad->serial . '/' . $i),
                ];
            }
        }

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $cad->id,
                'serial' => $cad->serial,
                'cad_no' => $cad->cad_no,
                'name' => $cad->name,
                'size' => $size,
                'product' => $cad->product,
                'product_name' => $productName,
                'category' => $category,
                'dxf_files' => $dxfFiles,
                'jobs' => $jobs,
            ],
        ]);
    }

    public function sendToDesigner($id)
    {
        $sampleRequest = SampleRequest::findOrFail($id);

        if (!$this->canSaleRepEdit($sampleRequest)) {
            return redirect()->back()
                ->with(['message' => 'Only sale rep can send a pending sample request to designer.', 'alert-type' => 'error']);
        }

        if ($sampleRequest->requiresAttachment() && !$sampleRequest->hasAttachments()) {
            return redirect()->back()
                ->with(['message' => 'Attachment is required for With Printing before sending to designer.', 'alert-type' => 'error']);
        }

        $sampleRequest->lockOpenComments();
        $sampleRequest->status = SampleRequest::STATUS_WITH_DESIGNER;
        $sampleRequest->save();
        $message = "📦 Sample Request Recived\nRef No: " . $sampleRequest->reference_no;
        foreach(dielineSuperVisorEmails() as $email){
            zohoCliqSendTextMessage($email, $message);
        }
        return redirect()
            ->to(url('admin/sample-requests'))
            ->with(['message' => 'Sample request sent to designer.', 'alert-type' => 'success']);
    }

    public function reverseToSaleRep(Request $request, $id)
    {
        $sampleRequest = SampleRequest::findOrFail($id);

        if (!$this->canDesignerAct($sampleRequest)) {
            return redirect()->back()
                ->with(['message' => 'Only designer can reverse a sample request that is with designer.', 'alert-type' => 'error']);
        }

        $validator = Validator::make($request->all(), [
            'revision_comments' => 'required|string|min:3',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with(['message' => 'Revision comments are required when reversing to sale rep.', 'alert-type' => 'error']);
        }

        $sampleRequest->appendRevisionComment($request->revision_comments);
        $sampleRequest->status = SampleRequest::STATUS_PENDING;
        $sampleRequest->designer_id = Auth::id();
        $sampleRequest->save();

        $message = "↩️ Sample Request Reversed\nRef No: " . $sampleRequest->reference_no;
        zohoCliqSendTextMessage($sampleRequest->saleRep->email, $message);

        return redirect()
            ->to(url('admin/sample-requests'))
            ->with(['message' => 'Sample request returned to sale rep for changes.', 'alert-type' => 'success']);
    }

    public function complete($id)
    {
        $sampleRequest = SampleRequest::findOrFail($id);

        if (!$this->canDesignerAct($sampleRequest)) {
            return redirect()->back()
                ->with(['message' => 'Only designer can complete a sample request that is with designer.', 'alert-type' => 'error']);
        }

        $sampleRequest->status = SampleRequest::STATUS_COMPLETED;
        $sampleRequest->designer_id = Auth::id();
        $sampleRequest->completed_by = Auth::id();
        $sampleRequest->completed_at = Carbon::now();
        $sampleRequest->save();

        $message = "✅ Sample Request Completed\nRef No: " . $sampleRequest->reference_no;
        zohoCliqSendTextMessage($sampleRequest->saleRep->email, $message);

        return redirect()
            ->to(url('admin/sample-requests'))
            ->with(['message' => 'Sample request completed.', 'alert-type' => 'success']);
    }

    private function normalizeAttachments($raw): array
    {
        $attachments = SampleRequest::parseAttachments($raw);
        $valid = [];

        foreach ($attachments as $url) {
            if (filter_var($url, FILTER_VALIDATE_URL)) {
                $valid[] = $url;
            }
        }

        return array_values(array_unique($valid));
    }

    private function resolveCad(Request $request): ?Pdf
    {
        if (!$request->filled('cad_id')) {
            return null;
        }

        return Pdf::where('id', $request->cad_id)
            ->where('customer_id', $request->customer_id)
            ->first();
    }

    private function saleRepCustomers()
    {
        $customers = Customer::query();
        if (checkUserRoles('sales')) {
            $customers = $customers->whereIn('sale_representative', getChildSaleRepIds());
        }

        return $customers->where('erp_update', 1)->where('status_active', 1)->orderBy('company_name')->get();
    }

    private function canSaleRepAct(): bool
    {
        return checkUserRoles('sales', 'admin', 'sale-head');
    }

    private function canDesignerRole(): bool
    {
        return checkUserRoles('dieline_supervisor','admin');
    }

    private function canView(SampleRequest $sampleRequest): bool
    {
        if (checkUserRoles('admin')) {
            return true;
        }

        if ($this->canDesignerRole() && ($sampleRequest->isWithDesigner() || $sampleRequest->isCompleted())) {
            return true;
        }

        if ($this->canSaleRepAct()) {
            $childSaleRepIds = getChildSaleRepIds();
            return in_array((int) $sampleRequest->sale_rep_id, array_map('intval', $childSaleRepIds), true)
                || (int) $sampleRequest->sale_rep_id === (int) Auth::id();
        }

        return false;
    }

    private function canSaleRepEdit(SampleRequest $sampleRequest): bool
    {
        if (!$sampleRequest->isPending()) {
            return false;
        }

        if (checkUserRoles('admin')) {
            return true;
        }

        if (!$this->canSaleRepAct()) {
            return false;
        }

        $childSaleRepIds = getChildSaleRepIds();
        return in_array((int) $sampleRequest->sale_rep_id, array_map('intval', $childSaleRepIds), true)
            || (int) $sampleRequest->sale_rep_id === (int) Auth::id();
    }

    private function canDesignerAct(SampleRequest $sampleRequest): bool
    {
        return $sampleRequest->isWithDesigner() && $this->canDesignerRole();
    }

    public function destroy(Request $request, $id)
    {
        if (!checkUserRoles('admin')) {
            return redirect()->to(url('admin/sample-requests'))
                ->with(['message' => 'Only admin can delete sample requests.', 'alert-type' => 'error']);
        }

        $sampleRequest = SampleRequest::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'deletion_reason' => 'required|string|min:3',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('delete_form_action', url('admin/sample-requests/' . $sampleRequest->id . '/delete'))
                ->with('delete_form_ref', $sampleRequest->reference_no)
                ->with(['message' => 'Deletion reason is required.', 'alert-type' => 'error']);
        }

        $sampleRequest->deletion_reason = trim($request->deletion_reason);
        $sampleRequest->deleted_by = Auth::id();
        $sampleRequest->save();
        $sampleRequest->delete();

        return redirect()
            ->to(url('admin/sample-requests'))
            ->with(['message' => 'Sample request deleted successfully.', 'alert-type' => 'success']);
    }
}
