<?php

namespace App\Http\Controllers;

use App\FinishingAttribute;
use App\FinishingOption;
use App\Models\FileType;
use App\Models\UsCustomerOrderImg;
use App\Models\UsOrderMaterial;
use App\PendingRequest;
use App\UsCustomerOrderImgFinishingOption;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PendingRequestController extends Controller
{
    protected $columns;
    protected $statuses;

    public function __construct()
    {
       

        $this->columns = array(
            'module',
            'name',
            'file_type',
            'status',
            'requested_by',
            'requested_date',
        );

        $this->statuses = array(
            0 => 'Pending Product Image',
            1 => 'Pending Manager',
            2 => 'Pending IT. Dept.',
            3 => 'Approved',
            4 => 'Rejected',
            5 => 'Pending Finishes', // Only for products
            6 => 'Pending IT Approval', // After admin approve; developer IT-approves into Configuration
        );
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $columns = $this->columns;
        $fileTypes = FileType::pluck('name', 'id')->toArray();
        $finishingAttribute = FinishingAttribute::where("name", "!=", "dev")->pluck('name', 'id')->toArray();
        return view('vendor.voyager.pending-requests.browse', compact('fileTypes', 'finishingAttribute', "columns"));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //        return view('vendor/voyager/finish_request/edit-add',compact('fileTypes'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        return $this->storeAndUpdate($request);
    }


    public function storeAndUpdate($request, $id = null)
    {
        $pendingRequest = new PendingRequest();
        if ($id) {
            $pendingRequest = PendingRequest::find($id);
            if (!$pendingRequest || (checkUserRoles("sale") && $pendingRequest->user_id != Auth::user()->id)) {
                return response()->json(["status" => "error", "message" => "Request Not Found"]);
            }
            if ($pendingRequest->status >= 2) {
                return response()->json(["status" => "error", "message" => "Request Approved"]);
            }
        } else {
            $pendingRequest->user_id = Auth::user()->id;
        }
        $additionalValidations = $defaultValidations = [];

        if (checkUserRoles('sales', 'admin')) {
            $defaultValidations = [
                "request_type" => "required:in:finish,product,material",
                "file_type_id" => "required|exists:file_types,id",
                "name" => "required|string",
            ];
            if ($request->request_type == "finish") {
                $additionalValidations = [
                    "finishing_attribute" => "required|exists:finishing_attributes,id",
                ];
            } elseif ($request->request_type == "material") {
                if (in_array($request->file_type_id, [2, 3, 4])) {
                    $additionalValidations = [
                        "grammage" => "required|string",
                    ];
                }
            }
        } else if (checkUserRoles('dieline')) {
            $defaultValidations = [
                "request_type" => "required:in:finish,product,material",
                "dimension" => "required|in:1,2,3,4,5,6",
                "dimension_name" => "required|array|min:1",
                "dimension_name.*" => "required|string|in:L,W,H,G,D",
            ];
            if ($pendingRequest->image == null) {
                $additionalValidations = [
                    "image_base64" => "required|string", //base64 image
                ];
            }
        }


        $validations = array_merge($defaultValidations, $additionalValidations);
        $validator = Validator::make($request->all(), $validations);
        if ($validator->fails()) {
            return response()->json(["status" => "error", "message" => $validator->errors()->first()]);
        }
        if (checkUserRoles('sales', 'admin')) {
            if ($request->file_type_id) {
                $pendingRequest->file_type_id = $request->file_type_id;
            }
            if ($request->name) {
                $pendingRequest->name = $request->name;
            }
            if ($request->finishing_attribute) {
                $pendingRequest->finishing_attribute = $request->finishing_attribute;
            }
            if ($request->grammage) {
                $pendingRequest->grammage = $request->grammage;
            }
            if ($request->thickness) {
                $pendingRequest->thickness = $request->thickness;
            }
            $pendingRequest->request_type = $request->request_type;
            $record = null;
            switch ($request->request_type) {
                case "product":
                    $record = UsCustomerOrderImg::where('name', $request->name)->where('type', $request->file_type_id)->first();
                    break;
                case "finish":
                    $record = FinishingOption::where('name', $request->name)->where('file_type', $request->file_type_id)->first();
                    break;
                case "material":
                    $record = UsOrderMaterial::where('product_name', $request->name)->where('type', $request->file_type_id)->first();
                    break;
                default:
                    $record = null;
                    break;
            }
            if($record){
                return response()->json(["status" => "error", "message" => "Record Already Exists"]);
            }
            // $pendingRequest->user_id = Auth::id();
            if (!$id) {
                if ($request->request_type != "product") {
                    $pendingRequest->status = 1;
                }else{
                    $message = "📸 New Product Image Pending for Approval\nName: " . $request->name;
                    foreach(dielineSuperVisorEmails() as $email){
                        zohoCliqSendTextMessage($email, $message);
                    }
                }
            }
        }
        if (checkUserRoles('dieline', 'admin')) {
            if ($request->image_base64) {
                $pendingRequest->status = 1;
                $fileTypeName = str_replace(' ', '_', $pendingRequest->fileType->name);
                $pendingRequest->image = getBase64ImagePath($request->image_base64, $pendingRequest->name, "product-images/".$fileTypeName);
            }
            if ($request->dimension) {
                $pendingRequest->dimension = $request->dimension;
                $pendingRequest->dimension_name = json_encode($request->dimension_name);
            }
        }

        $pendingRequest->save();
        return response()->json(["status" => "success", "message" => "Request Submitted Successfully"]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        return $this->viewRecord($id, "view");
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        return $this->viewRecord($id, "edit");
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        return $this->storeAndUpdate($request, $id);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function getDataTables(Request $request)
    {
        $tab = $request->tab;
        $columns = $this->columns;

        //
        $orderNo = $request->order[0] ?? ['column' => 0, 'dir' => 'desc'];
        $columnName = $columns[$orderNo['column']] ?? 'id';
        ////
        $orderBy = $orderNo['dir'] ?? 'desc';
        $start = $request->start ?? 0;
        $length = $request->length ?? 25;
        $searchContent = $request->search['value'] ?? '';
        $pendingRequests = PendingRequest::with('user', 'actionBy', 'fileType');
        if (checkUserRoles('sales')) {
            $pendingRequests = $pendingRequests->where("user_id", Auth::user()->id);
        } else if (checkUserRoles('dieline')) {
            $pendingRequests = $pendingRequests->where("request_type", "product")->whereIn("status", [0, 1, 5]);
        }
        $pendingStatuses = [0, 1, 2, 5, 6];
        $overAllCounts = [
            (clone $pendingRequests)->whereIn("status", $pendingStatuses)->count(),
            (clone $pendingRequests)->where("status", 3)->count(),
            (clone $pendingRequests)->where("status", 4)->count(),
        ];
        if ($tab == 1 || $tab == 2) {
            $status = $tab == 1 ? 3 : ($tab == 2 ? 4 : 0);
            $pendingRequests = $pendingRequests->where("status", $status);
        } else {
            $pendingRequests = $pendingRequests->whereIn("status", $pendingStatuses);
        }
        $totalRecords = (clone $pendingRequests)->count();
        $filteredRecords = (clone $pendingRequests)->count();
        $Statuses = $this->statuses;
        $data = [];
        $isMobile = $request->boolean('mobile') || $request->is('pending-requests-mobile*');
        $pendingRequests = $pendingRequests->orderBy("id", "desc")->get();
        foreach ($pendingRequests as $pendingRequest) {
            $status = $Statuses[$pendingRequest->status] ?? 'Unknown';
            $module = $pendingRequest->request_type;
            $moduleName = ucfirst($module);
            if ($isMobile) {
                $row = [
                    "id" => $pendingRequest->id,
                    "module" => $module,
                    "module_label" => $moduleName,
                    "name" => $pendingRequest->name,
                    "file_type" => $pendingRequest->fileType->name ?? '',
                    "file_type_color" => $pendingRequest->fileType->color ?? '#333',
                    "status" => $status,
                    "status_code" => $pendingRequest->status,
                    "requested_by" => @$pendingRequest->user->name,
                    "requested_date" => $this->displayStamp($pendingRequest->created_at),
                    "actions" => $this->getActionButtons($pendingRequest, true),
                ];
            } else {
                $row = [
                    "module" =>  "<span class='module-name module-$module badge badge-success'>$moduleName</span>",
                    "name" =>  $pendingRequest->name,
                    "file_type" => "<span style='color: {$pendingRequest->fileType->color};font-weight: bold;'> {$pendingRequest->fileType->name} </span>",
                    "status" => "<span class='custom-status-$status'>$status</span>",
                    "requested_by" => @$pendingRequest->user->name,
                    "requested_date" => $this->displayStamp($pendingRequest->created_at),
                    "actions" => $this->getActionButtons($pendingRequest)
                ];
            }
            $data[] = $row;
        }

        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
            'overAllCounts' => $overAllCounts,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    private function displayStamp($value): string
    {
        if (!$value) {
            return '';
        }

        $storageName = (string) config('app.timezone', 'America/Chicago');
        $displayName = auth()->check() && method_exists(auth()->user(), 'displayTimezone')
            ? auth()->user()->displayTimezone()
            : $storageName;

        $storage = new \DateTimeZone($storageName);
        $instant = $value instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($value)
            : new \DateTimeImmutable((string) $value, $storage);

        if ($instant->getTimezone()->getName() !== $storageName) {
            $instant = new \DateTimeImmutable($instant->format('Y-m-d H:i:s'), $storage);
        }

        return $instant->setTimezone(new \DateTimeZone($displayName))->format('m-d-Y H:i:s');
    }

    private function getActionButtons($pendingRequest, $isMobile = false)
    {
        $userId = Auth::user()->id;
        $approveBtn = $rejectBtn = $uploadImageBtn = $editBtn = $itApproveBtn = false;

        // Check if request is completed (Approved or Rejected)
        $isApproved = $pendingRequest->status == 3;
        $isRejected = $pendingRequest->status == 4;

        if (($isApproved || $isRejected) && !checkUserRoles('admin', 'developer')) {
            return "";
        }

        // Always show view button
        $viewBtnHtml = "<li>
                <a data-id='{$pendingRequest->id}' class='custom-btn-gray custom-action-btn view-request-btn'>
                    <span>View</span>
                </a>
            </li>";

        // Upload Image button - for dieline/admin when status is 0 (Pending Image)
        if (checkUserRoles('dieline', 'admin') && $pendingRequest->request_type == "product" && ($pendingRequest->status == 0 || $pendingRequest->status == 1)) {
            $uploadImageBtn = true;
        }
        if ((checkUserRoles('admin') && $pendingRequest->status < 3 && $pendingRequest->status != 6) || ($pendingRequest->user_id == $userId && $pendingRequest->status < 2)) {
            $editBtn = true;
        }

        // Approve / Forward — admin/supervisor/it_department
        if (checkUserRoles('admin', 'supervisor', 'it_department')) {
            if ($pendingRequest->status == 5 && $pendingRequest->request_type == "product") {
                $approveBtn = true; // Forward to IT
            } else if ($pendingRequest->status == 2 && checkUserRoles('admin')) {
                $approveBtn = true; // Admin approve → Pending IT Approval
            } else if ($pendingRequest->status == 1 && checkUserRoles('admin', 'it_department', 'supervisor') && $pendingRequest->request_type != "product") {
                $approveBtn = true; // Non-product manager approve → Pending IT Approval
            }
        }

        // IT Approve — developer only, when Pending IT Approval
        if (checkUserRoles('developer') && $pendingRequest->status == 6) {
            $itApproveBtn = true;
        }

        // Reject button - when not approved/rejected, for admin/supervisor/IT/developer or request owner
        if (!$isApproved && !$isRejected && (checkUserRoles('admin', 'supervisor', 'it_department', 'developer') || $pendingRequest->user_id == $userId)) {
            $rejectBtn = true;
        }

        // Generate HTML for buttons
        $approveBtnHtml = $rejectBtnHtml = $uploadImageBtnHtml = $editBtnHtml = $itApproveBtnHtml = "";

        if ($uploadImageBtn) {
            $textForUploadImage = $pendingRequest->image == null ? "Upload Image" : "Change Image";
            $uploadImageBtnHtml = "<li>
                <a data-id='{$pendingRequest->id}' class='custom-btn-blue custom-action-btn upload-image-btn'>
                    <span>{$textForUploadImage}</span>
                </a>
            </li>";
        }

        if ($approveBtn) {
            if ($pendingRequest->status == 5 && $pendingRequest->request_type == "product") {
                $approveBtnHtml = "<li>
                    <a data-id='{$pendingRequest->id}' data-status='2' class='change-status-request custom-btn-green custom-action-btn'>
                        <span>Forward to IT</span>
                    </a>
                </li>";
            } else {
                // Admin/manager approve → Pending IT Approval (status 6), not yet Configuration
                $approveBtnHtml = "<li>
                    <a data-id='{$pendingRequest->id}' data-status='6' class='change-status-request custom-btn-green custom-action-btn'>
                        <span>Approve</span>
                    </a>
                </li>";
            }
        }

        if ($itApproveBtn) {
            $itApproveBtnHtml = "<li>
                <a data-id='{$pendingRequest->id}' data-status='3' class='change-status-request custom-btn-green custom-action-btn'>
                    <span>IT Approve</span>
                </a>
            </li>";
        }

        if ($rejectBtn) {
            $rejectBtnHtml = "<li>
                <a data-id='{$pendingRequest->id}' data-status='4' class='change-status-request custom-btn-red custom-action-btn'>
                    <span>Reject</span>
                </a>
            </li>";
        }
        if ($editBtn) {
            $editBtnHtml = "<li>
                <a data-id='{$pendingRequest->id}' class='custom-btn-blue custom-action-btn edit-request-btn'>
                    <span>Edit</span>
                </a>
            </li>";
        }

        // Mobile app: list shows View only; Approve/Reject live inside the view modal
        if ($isMobile) {
            return "<div class='mobile-actions'>$viewBtnHtml</div>";
        }

        return "<div class='dropdown custoom-action-dropdown'><button class='btn btn-primary dropdown-toggle' type='button' data-toggle='dropdown' style='margin-bottom:-10px;'>
        Actions<span class='caret'></span></button>
        <ul class='dropdown-menu' style='position: relative'>$viewBtnHtml $editBtnHtml $uploadImageBtnHtml $approveBtnHtml $itApproveBtnHtml $rejectBtnHtml</ul>
</div>";
    }
    public  function statusChange(Request $request, $id)
    {
        $sendMessage = false;
        $sendItApprovalMessage = false;
        DB::beginTransaction();
        try {
            $validator = Validator::make($request->all(), [
                "status" => "required|in:2,3,4,6",
            ]);
            if ($validator->fails()) {
                return response()->json(["status" => "error", "message" => $validator->errors()]);
            }

            $pendingRequest = PendingRequest::find($id);
            if (!$pendingRequest) {
                return response()->json(["status" => "error", "message" => "Request Not Found"]);
            }
            // Check if request is already completed
            if ($pendingRequest->status == 3) {
                return response()->json(["status" => "error", "message" => "Request has been already Approved"]);
            }
            if ($pendingRequest->status == 4) {
                return response()->json(["status" => "error", "message" => "Request has been already Rejected"]);
            }

            // Validate status transitions
            $currentStatus = $pendingRequest->status;
            $newStatus = (int) $request->status;

            if ($newStatus == 4) {
                // Reject
                if ($pendingRequest->image) {
                    $imagePath = storage_path('app/public/' . $pendingRequest->image);
                    if (file_exists($imagePath)) {
                        unlink($imagePath);
                    }
                }
                $message = "Request Rejected Successfully";
            } else if ($newStatus == 2) {
                // Forward to IT Department (from status 5 - Pending Finishes, or from status 1 for non-products)
                if ($pendingRequest->request_type == "product" && $currentStatus == 5) {
                    $message = "Forwarded to IT Department";
                } else if ($pendingRequest->request_type != "product" && $currentStatus == 1) {
                    $message = "Forwarded to IT Department";
                } else {
                    return response()->json(["status" => "error", "message" => "Invalid status transition"]);
                }
            } else if ($newStatus == 6) {
                // Admin/manager approve → Pending IT Approval (not yet added to Configuration)
                if (!checkUserRoles('admin', 'supervisor', 'it_department')) {
                    return response()->json(["status" => "error", "message" => "You are not authorized to approve this request"]);
                }
                if (!in_array($currentStatus, [1, 2, 5])) {
                    return response()->json(["status" => "error", "message" => "Invalid status transition to IT Approval"]);
                }
                $message = "Approved. Pending IT Approval before Configuration.";
                $sendItApprovalMessage = true;
            } else if ($newStatus == 3) {
                // IT Approve by developer — writes to Configuration catalog
                if (!checkUserRoles('developer')) {
                    return response()->json(["status" => "error", "message" => "Only developer can IT Approve requests"]);
                }
                if ($currentStatus != 6) {
                    return response()->json(["status" => "error", "message" => "Request must be Pending IT Approval"]);
                }
                $this->approvePendingRequest($pendingRequest->id, $request);
                $message = "IT Approved Successfully. Added to Configuration.";
                $sendMessage = true;
            }
            $pendingRequest->status = $newStatus;
            $pendingRequest->action_by = Auth::user()->id;
            $pendingRequest->save();
            DB::commit();
            if ($sendItApprovalMessage) {
                $this->sendPendingItApprovalMessage($pendingRequest->id);
            }
            if ($sendMessage) {
                $this->sendNewStockAddedMessage($pendingRequest->id);
            }
            return response()->json(["status" => "success", "message" => $message]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(["status" => "error", "message" => $e->getMessage()]);
        }
    }

    public function sendPendingItApprovalMessage($id)
    {
        $request = PendingRequest::find($id);
        if (!$request) {
            return;
        }
        $type = ucfirst($request->request_type);
        $name = $request->name;
        $message = "📥 *Pending IT Approval*\nType: *$type*\nName: *$name*";

        if ($request->request_type == "product" && $request->dimension_name) {
            $dimensions = implode(" x ", json_decode($request->dimension_name) ?: []);
            if ($dimensions) {
                $message .= "\nDimension: $dimensions";
            }
        } elseif ($request->request_type == "finish" && @$request->finishingAttribute->name) {
            $message .= "\nAttribute: " . $request->finishingAttribute->name;
        } elseif ($request->request_type == "material" && $request->grammage) {
            $message .= "\nGrammage: " . $request->grammage;
        }

        if (@$request->fileType->name) {
            $message .= "\nCategory: " . $request->fileType->name;
        }
        if (@$request->user->name) {
            $message .= "\nRequested By: " . $request->user->name;
        }
        $actionBy = Auth::user();
        if ($actionBy) {
            $message .= "\nApproved By: " . $actionBy->name;
        }

        // $message = tagUsersInClqMessage($request->user_id, $message);
        zohoCliqSendTextMessageInChannel(env("IT_ACKNOWLEDGEMENT_CHANNEL_ID"), $message);
    }

    public function sendNewStockAddedMessage($id)
    {
        $request = PendingRequest::find($id);
        $type = $request->request_type;
        if (!in_array($type, ["product", "finish", "material"])) {
            return;
        }
        $stockType = ucfirst($type);
        $name = $request->name;
        $message = "*New $stockType Added*\nName: *$name*";

        $category = $request->fileType->name;

        if ($request->request_type == "product") {
            $dimensions = implode(" x ", json_decode($request->dimension_name));
            $message .= "\nDimension: $dimensions";
        } elseif ($request->request_type == "finish") {
            $attribute = $request->finishingAttribute->name;
            if ($attribute) {
                $message .= "\nAttribute: $attribute";
            }
        } elseif ($request->request_type == "material") {
            $grammage = $request->grammage;
            if ($grammage) {
                $message .= "\nGrammage: $grammage";
            }
        }
        $category = $request->fileType->name;
        $message .= "\nCategory: $category";
        $message = tagUsersInClqMessage($request->user_id, $message);
        zohoCliqSendTextMessageInChannel(env("IT_QUERIES_CHANNEL_ID"), $message);
    }
    public function approvePendingRequest($id, $request = null)
    {
        $pendingRequest = PendingRequest::find($id);
        if ($pendingRequest->request_type == "product") {
            $product = new UsCustomerOrderImg();
            $product->name = $pendingRequest->image;
            $product->img_name = $pendingRequest->name;
            $product->type = $pendingRequest->file_type_id;
            $product->dimension = $pendingRequest->dimension;
            $product->dimension_name = $pendingRequest->dimension_name;
            $product->status = 1;
            $product->save();

            // Attach selected finishes if any
            if ($pendingRequest->selected_finishes) {
                $selectedFinishes = json_decode($pendingRequest->selected_finishes, true);
                if (is_array($selectedFinishes) && !empty($selectedFinishes)) {
                    foreach ($selectedFinishes as $finishId => $finishData) {
                        if (isset($finishData['enabled']) && $finishData['enabled']) {
                            $pivotRecord = new UsCustomerOrderImgFinishingOption();
                            $pivotRecord->us_customer_order_img_id = $product->id;
                            $pivotRecord->finishing_option_id = (int)$finishId;
                            $pivotRecord->select_type = $finishData['select_type'] ?? '';
                            $pivotRecord->save();
                        }
                    }
                }
            }
        } elseif ($pendingRequest->request_type == "finish") {
            $finish = new FinishingOption();
            $finish->name = $pendingRequest->name;
            $finish->file_type = $pendingRequest->file_type_id;
            $finish->finishing_attribute = $pendingRequest->finishing_attribute;
            $finish->save();

            // Enable for selected products
            if ($request && $request->has('selected_products')) {
                $productsData = $request->input('selected_products');
                if (is_array($productsData) && !empty($productsData)) {
                    foreach ($productsData as $prodData) {
                        $prodId = $prodData['id'] ?? null;
                        $finishFound = UsCustomerOrderImgFinishingOption::where("us_customer_order_img_id",$prodId)->first();
                        if ($prodId && $finishFound) {
                            $pivotRecord = new UsCustomerOrderImgFinishingOption();
                            $pivotRecord->us_customer_order_img_id = (int)$prodId;
                            $pivotRecord->finishing_option_id = $finish->id;
                            $pivotRecord->select_type = $prodData['select_type'] ?? '';
                            $pivotRecord->save();
                        }
                    }
                }
            }
        } elseif ($pendingRequest->request_type == "material") {
            $material = new UsOrderMaterial();
            $material->product_name = $pendingRequest->name;
            $material->type = $pendingRequest->file_type_id;
            $material->thickness = $pendingRequest->thickness;
            $material->gram = $pendingRequest->grammage;
            $material->active = 1;
            $material->save();
        }
    }

    /**
     * View pending request details
     */
    public function viewRequest($id)
    {
        try {
            $pendingRequest = PendingRequest::with('user', 'actionBy', 'fileType')->findOrFail($id);

            return response()->json([
                "status" => "success",
                "data" => [
                    "id" => $pendingRequest->id,
                    "name" => $pendingRequest->name,
                    "request_type" => $pendingRequest->request_type,
                    "file_type" => $pendingRequest->fileType->name ?? 'N/A',
                    "status" => $pendingRequest->status,
                    "image" => $pendingRequest->image,
                    "finishing_attribute" => $pendingRequest->finishing_attribute,
                    "requested_by" => $pendingRequest->user->name ?? 'N/A',
                    "action_by" => $pendingRequest->actionBy->name ?? 'N/A',
                    "created_at" => $pendingRequest->created_at->format('Y-m-d H:i:s'),
                    "updated_at" => $pendingRequest->updated_at->format('Y-m-d H:i:s'),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(["status" => "error", "message" => $e->getMessage()]);
        }
    }

    /**
     * Upload image for pending request
     */
    public function uploadImage(Request $request, $id)
    {
        return $this->viewRecord($id, "uploadImage");
    }
    /**
     * Upload image for pending request
     */
    // public function uploadImageStore(Request $request, $id)
    // {
    //     return $this->storeAndUpdate($request, $id);
    // }

    public function viewRecord($id, $type)
    {
        if (!isAjaxRequest()) {
            if (request()->is('pending-requests-mobile') || request()->is('pending-requests-mobile/*')) {
                return redirect('/pending-requests-mobile');
            }
            return redirect("/admin/pending-requests");
        }
        $pendingRequest = PendingRequest::find($id);
        if (!$pendingRequest) {
            return response()->json(["status" => "error", "message" => "Request Not Found"]);
        }
        $fileTypes = FileType::pluck('name', 'id')->toArray();
        $finishingAttribute = FinishingAttribute::where("name", "!=", "dev")->pluck('name', 'id')->toArray();
        $statuses = $this->statuses;
        $typeArr = [$type => true];

        // Load finishes for product requests with status 1 (Pending Manager) or status 5 (Pending Finishes)
        $finishes = null;
        $selectedFinishes = [];
        if ($pendingRequest->request_type == "product" && in_array($pendingRequest->status, [1, 5]) && $pendingRequest->file_type_id) {
            $fileTypeId = $pendingRequest->file_type_id;

            // Get all finishes for this file type, grouped by finishing attribute
            $allFinishes = FinishingOption::with('attribute')
                ->where('file_type', $fileTypeId)
                ->where('pricing', 0)
                ->where('p_finish_id', null)
                ->where('status_active', 1)
                ->orderBy('order_no', 'asc')
                ->get()
                ->groupBy('finishing_attribute');

            $orderBy = $fileTypeId == 2 ? "folding_piriority" : "default_piriority";
            $attributeAlignment = FinishingAttribute::where("name", "!=", "dev")
                ->whereNotIn("name", ["old"])
                ->orderBy($orderBy)
                ->pluck('name', 'id')
                ->toArray();

            $finishes = [];
            foreach ($attributeAlignment as $attrId => $attrName) {
                $attributeFinishes = $allFinishes->get($attrId, collect());
                if ($attributeFinishes->count() > 0) {
                    $finishes[$attrName] = $attributeFinishes;
                }
            }

            // Get previously selected finishes if any
            if ($pendingRequest->selected_finishes) {
                $selectedFinishes = json_decode($pendingRequest->selected_finishes, true) ?? [];
            }
        }

        $products = null;
        if ($pendingRequest->request_type == "finish" && $pendingRequest->file_type_id) {
            $products = UsCustomerOrderImg::where('type', $pendingRequest->file_type_id)
                ->where('status', 1)
                ->orderBy('img_name', 'asc')
                ->get();
        }

        $compactArr = compact('pendingRequest', 'fileTypes', 'finishingAttribute', 'statuses', 'finishes', 'selectedFinishes', 'products');
        $compactArr = array_merge($compactArr, $typeArr);
        return response()->json([
            "status" => "success",
            "view" => view('vendor.voyager.pending-requests.view', $compactArr)->render()
        ]);
    }

    /**
     * Save selected finishes for pending request
     */
    public function saveSelectedFinishes(Request $request, $id)
    {
        try {
            if (!checkUserRoles('supervisor', 'admin')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You are not authorized to save finishes'
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'selected_finishes' => 'nullable|array',
                'selected_finishes.*' => 'nullable|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $pendingRequest = PendingRequest::findOrFail($id);

            // Only allow for product type with status 1 (Pending Manager)
            if ($pendingRequest->request_type != "product" || $pendingRequest->status != 1) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Finishes can only be selected for product requests pending manager approval'
                ], 400);
            }

            // Save selected finishes as JSON
            $selectedFinishes = $request->selected_finishes ?? [];
            $pendingRequest->selected_finishes = json_encode($selectedFinishes);
            $pendingRequest->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Finishes saved successfully. Status updated to Pending Finishes.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error saving finishes: ' . $e->getMessage()
            ], 500);
        }
    }
}
