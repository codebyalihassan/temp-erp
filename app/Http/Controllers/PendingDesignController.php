<?php

namespace App\Http\Controllers;

use App\Audit;
use App\CalendarHoliday;
use App\DesignerPdfLog;
use App\FinishingAttribute;
use App\FinishingOption;
use App\LabelType;
use App\LogsPdf;
use App\Models\Customer;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\PdfActivityLog;
use App\Models\UsCustomerOrder;
use App\Models\UsEstimateInvoiceDetails;
use App\Pdf;
use App\PdfFinishingOption;
use App\PendingApproval;
use App\PendingDesign;
use App\QueryDirection;
use App\Services\Zoho\ZohoAuthService;
use App\UserUser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use mysql_xdevapi\Exception;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use DateTime;
use App\Models\UsEstimateInvoice;
use App\Models\UsOrderMaterial;
use App\Models\UsCustomerOrderImg;
use App\CalculateTimeDuration;
use Illuminate\Database\Schema\Blueprint;
use PHPMailer\PHPMailer\PHPMailer;
use Illuminate\Support\Facades\DB;

class PendingDesignController extends Controller
{
    protected $zohoAuthService;

    public function __construct()
    {
        $this->zohoAuthService = new ZohoAuthService();
    }

    public function index(Request $request)
    {
        return redirect(url("admin/pdfs"));
    }


    public function create(Request $request, $serial = null)
    {
        return $this->createAndEdit($serial);
    }

    public function store(Request $request, $serial = null)
    {
        return $this->storeAndUpdate($request, $serial);
    }

    public function show(Request $request, $serial = null)
    {
        return $this->createAndEdit($serial, 1);
    }

    public function edit(Request $request, $serial = null)
    {
        return $this->createAndEdit($serial);
    }

    public function update(Request $request, $serial)
    {
        return $this->storeAndUpdate($request, $serial);
    }

    private function storeAndUpdate($request, $serial = null)
    {
        $isAjax = $request->ajax() || $request->wantsJson();

        DB::beginTransaction();
        try {
            $cad = Pdf::find($request->cad_id);

            if ($request->file) {
                $pdf = Pdf::where("serial", $serial)->first();

                if (checkUserRoles("Designer")) {
                    if (!in_array(@$pdf->designerPdfLogLast->status, ["start", "resume"])) {
                        DB::rollBack();
                        if ($isAjax) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Please Start this Job First'
                            ], 422);
                        }
                        return redirect()->back()->with(["alert-type" => "error", "message" => "Please Start this Job First"]);
                    }
                    $DesignerPdfLog = new DesignerPdfLog();
                    $DesignerPdfLog->user_id = Auth::user()->id;
                    $DesignerPdfLog->pdf_id = $pdf->id;
                    $DesignerPdfLog->status = "complete";
                    $DesignerPdfLog->save();
                }
                $pdf->file = $request->file;
                $pdf->status_designer = 1;
                $pdf->status = 0;
                $pdf->job_status = 0;
                $versionsCount = $pdf->file_versions ?? 0;
                $pdf->file_versions = $versionsCount + 1;
                $pdf->save();



                $this->createManualDesignVersion($pdf->id);

                notifyOnFileAttach($pdf);
                if (Auth::user()->id == 43) {
                    dd(43, 22222);
                }
                // dd(34,22222);


                DB::commit();
                if ($isAjax) {
                    return response()->json([
                        'success' => true,
                        'message' => 'File Attached Successfully'
                    ]);
                }
                return redirect(url("admin/pdfs"))->with(["alert-type" => "success", "message" => "File Attached Successfully"]);
            }

            $request->merge([
                'finish_ids' => array_filter(explode(',', $request->input('finish_ids')))
            ]);
            // dd($request->all());

            $validator = Validator::make($request->all(), [
                "customer_id" => "required|integer|exists:customers,id",
                "product_type" => "required|integer|exists:file_types,id",
                "product_id" => "required|integer|exists:us_customer_order_img,id",
                "designer_name" => "required|integer|exists:users,id",
                "material" => "required|integer|exists:us_order_materials,id",
                "no_of_sku" => "required|integer",
                "finish_ids" => "required|array",
                "finish_ids.*" => "integer|exists:finishing_options,id",
            ]);

            if ($validator->fails()) {
                if ($isAjax) {
                    return response()->json([
                        'success' => false,
                        'message' => $validator->errors()->first()
                    ], 422);
                }
                return redirect()->back()->with(["alert-type" => "error", "message" => $validator->errors()->first()]);
            }

            $pdf = Pdf::where("serial", $serial)->first();
            if (checkUserRoles("sales") && @$pdf->design_status == 1) {
                if ($isAjax) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Please Reverse Design First'
                    ], 422);
                }
                return redirect()->back()->with(["alert-type" => "error", "message" => "Please Reverse Design First"]);
            }
            if (!$pdf) {
                $pdf = new Pdf();
            }

            $pdf->customer_id = $request->customer_id;
            $pdf->name = $request->name;
            $pdf->product_type = $request->product_type;
            $pdf->product = $request->product_id;
            $pdf->no_of_sku = $request->no_of_sku;
            $pdf->designer_name = $request->designer_name;
            $pdf->material_id = $request->material;
            $pdf->thickness_micron = $request->micro;
            $pdf->thickness_mill = $request->mil;
            $pdf->label_type = $request->label_type;
            $pdf->direction = $request->direction;
            $pdf->core_dia = $request->core_dia;
            $pdf->no_of_label_per_roll = $request->no_of_label_per_roll;
            $pdf->maximum_roll_dia = $request->maximum_roll_dia;
            $pdf->design_type = "Design_Manual";
            $pdf->user_id = $request->user_id;
            $pdf->cad_id = $request->cad_id;
            if ($cad) {
                $pdf->dimension = $cad->dimension;
            }
            $dimensions = json_decode($pdf->dimension);
            $dimNew = [];
            foreach ($dimensions as $dimension) {
                $dimNew[] = $dimension . '"';
            }
            $dims_text = implode(" × ", $dimNew);

            $pdf->size = $dims_text;
            $pdf->style = @$pdf->usCustomerOrderImg->img_name;
            $pdf->quantity = 0;
            $pdf->stock = @$pdf->material->product_name;


            $pdf->save();


            foreach ($request->finish_ids as $finish_id) {
                $record = PdfFinishingOption::firstOrNew([
                    "pdf_id" => $pdf->id,
                    "finishing_option_id" => $finish_id
                ]);
                $record->value = @$request->finish[trim($finish_id)];
                $record->save();
            }
            PdfFinishingOption::where("pdf_id", $pdf->id)->whereNotIn("finishing_option_id", $request->finish_ids)->delete();


            $pdf = Pdf::with("finishes")->find($pdf->id);
            $finishesVal = PdfFinishingOption::where("pdf_id", $pdf->id)->pluck("value", "finishing_option_id")->toArray();
            $finishIds = array_keys($finishesVal);
            $finishesVal = array_filter($finishesVal);
            $finishingAttributes = FinishingAttribute::pluck("save_column_name", "id")->toArray();
            $finishesGroupByAttributes = FinishingOption::whereIn("id", $finishIds)
                ->get()->groupBy('finishing_attribute');
            $finishingWithAttribute = [];
            foreach ($finishesGroupByAttributes as $attributeId => $finishes) {
                $finishesNames = $finishes->pluck('name', 'id')->toArray();
                $finalNames = [];
                foreach ($finishesNames as $finishId => $name) {
                    $val = "";
                    if (array_key_exists($finishId, $finishesVal)) {
                        $val = " | " . $finishesVal[$finishId];
                    }
                    $name .= $val;
                    $finalNames[] = $name;
                }
                $finishingWithAttribute[$finishingAttributes[$attributeId]] = implode(", ", $finalNames);
            }
            $glass = array_key_exists("glass", $finishingWithAttribute) ? $finishingWithAttribute["glass"] . ", " : "";
            $extraFinishes = array_key_exists("extra_finishes", $finishingWithAttribute) ? $finishingWithAttribute["extra_finishes"] . ", " : "";

            unset($finishingWithAttribute["glass"]);
            unset($finishingWithAttribute["extra_finishes"]);

            $pdf->printing = implode(", ", $finishingWithAttribute);
            $pdf->finishing = $glass . $extraFinishes;
            $pdf->save();

            if (!$serial && checkUserRoles("design-manager")) {
                $pdf->is_approve = 1;
                $pdf->rendering_status = 1;
                $pdf->design_status = 1;
                $pdf->save();
                sendDesignAssignedMessages($pdf);
            }


            DB::commit();
            if ($isAjax) {
                return response()->json([
                    'success' => true,
                    'message' => 'Design Manual Added Successfully'
                ]);
            }
            return redirect(url("admin/pdfs"))->with(["alert-type" => "success", "message" => "Design Manual Added Successfully"]);
        } catch (\Exception $e) {
            DB::rollback();
            if ($isAjax) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }
            return redirect()->back()->with(["alert-type" => "error", "message" => $e->getMessage()]);
        }
    }


    private function createManualDesignVersion($pdf_id)
    {
        $columns = Schema::getColumnListing('pending_designs');
        $columns = collect($columns)
            ->reject(function ($column) {
                return in_array($column, ["finishes", "pdf_id"]);
            })
            ->values()
            ->toArray();

        $data = DB::table("pdfs")->select($columns)->selectRaw("id as pdf_id")->where("id", $pdf_id)->first();
        $pending_design = new PendingDesign();
        foreach ($data as $column => $value) {
            if ($column != "id") {
                $pending_design->$column = $value;
            }
        }
        $finish_ids = DB::table("pdf_finishing_options")->where("pdf_id", $pdf_id)->pluck("finishing_option_id")->toJson();
        $pending_design->finishes = $finish_ids;
        $pending_design->save();
    }


    public function createAndEdit($serial = null, $readOnly = 0)
    {
        $pdf = Pdf::with("lastVersion")->where("serial", $serial)->first();
        if ($pdf && $readOnly == 0) {
            if (checkUserRoles("sales") && $pdf->design_status == 1) {
                return redirect()->back()->with(["alert-type" => "error", "message" => "Please Reverse Design First"]);
            }
        }
        if (checkUserRoles("sales")) {
            $customers = Customer::accessible()->get();
        } elseif (checkUserRoles("design-manager")) {
            $customers = Customer::where("id", 1283)->get();
        } else {
            $customers = Customer::get();
        }
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        $dieLineUsers = User::where(function ($q) {
            $q->whereHas("role", function ($q) {
                $q->where("name", "designer");
            })->orWhereHas("roles", function ($q) {
                $q->where("name", "developer");
            });
        })->pluck("name", "id")->toArray();
        $fileTypes = FileType::with("product", "materials")->get();

        if (checkUserRoles('Designer') && !checkUserRoles('design-manager')) {
            $readOnly = 1;
        }
        $addFile = true;
        if (checkUserRoles("design-manager")) {

            $sale_represents = User::where('id', 85)->get();
        } else {
            $sale_represents = User::whereHas('role', function ($q) {
                $q->where('name', 'sales');
            })->get();
        }
        return view('vendor.voyager.pending_design.create', compact('fileTypes', 'customers', 'dieLineUsers', 'pdf', 'readOnly', 'addFile', 'sale_represents'));
    }

    public function getProductFinishes(Request $request, $productId)
    {
        $disable = $request->disable == 1;
        $pdfId = $request->pdf_id;
        $pdf = Pdf::with("lastVersion")->find($pdfId);
        $product = UsCustomerOrderImg::withCount("options")->find($productId);
        $type = $product->type;
        if ($product->options->count() > 0) {
            $all_finishes = $product->options->pluck('id')->toArray();
        } else {
            $all_finishes = FinishingOption::where('file_type', $product->type)->pluck('id')->toArray();
        }
        $productFinishes = FinishingOption::with("children")
            ->where("pricing", 0)
            ->where('p_finish_id', null)
            ->wherein('id', $all_finishes)
            ->where("status_active", 1)
            ->orderBy('order_no')
            ->get()->groupBy('finishing_attribute');
        $orderBy = $type == 2 ? "folding_piriority" : "default_piriority";
        $attributeAlignment = FinishingAttribute::whereNotIn("name", ["dev", "old"])->orderBy($orderBy)->pluck('name', 'id')->toArray();
        $finishes = [];
        foreach ($attributeAlignment as $id => $name) {
            $attributeFinishes = $productFinishes->get($id, null);
            if ($attributeFinishes) {
                $finishes[$name] = $attributeFinishes;
            }
        }
        $attributeClasses = FinishingAttribute::whereIn("name", array_keys($finishes))->pluck('class_name', 'name')->toArray();
        $materials = UsOrderMaterial::where('active', 1)->where('type', $type)->orderBy('product_name')->pluck("product_name", "id")->toArray();
        $optionsSelectType = array_filter($product->options_select_type);
        $label_types = LabelType::all();
        $queryDirections = QueryDirection::get()->groupBy("tag");
        $customer = Customer::find($request->customer);
        if ($customer->id == 1283 && checkUserRoles("design-manager")) {
            $cads = DB::table("pdfs")->where("id", 22876)
                ->get();
        } else {
            $cads = DB::table("pdfs")
                ->select("id", "name", "cad_no", "dimension")
                ->where("customer_id", $customer->id)
                ->where("dieline_type", 1)
                ->where("product_type", $type)
                ->where("product", $productId)
                ->whereIn("send_to_dieline", [3, 4, 5, 6])
                ->get();
        }
        $lastVersion = @$pdf->lastVersion;
        return view('vendor.voyager.pending_design.finishes', compact('finishes', 'type', 'materials', 'optionsSelectType', 'product', 'attributeClasses', 'label_types', 'queryDirections', 'pdf', 'disable', 'cads', 'lastVersion'))->render();
    }

    public function proceedToDesign(Request $request, $serial)
    {
        $pdf = Pdf::where("serial", $serial)->first();
        if (!$pdf) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Design Not Found"]);
        }
        if (!checkUserRoles("admin", "sales")) {
            return redirect()->back()->with(["alert-type" => "error", "message" => "Access Denied for This Transaction"]);
        }
        $pdf->design_status = 1;
        $pdf->save();
        $user = User::find(31); // Tayyab

        if ($user) {
            $company_name = $pdf->customer ? $pdf->customer->company_name : "Unknown Company";
            $product = @$pdf->usCustomerOrderImg->img_name ?? "Unknown Product";
            $saleRep = $pdf->sale ? $pdf->sale->name : "Unknown Sale Representative";
            $message = "Artwork Pending for Assign\nRepresentative: $saleRep\nCompany Name: $company_name\nProduct: $product";
            zohoCliqSendTextMessage($user->email, $message);
        }
        return redirect(url("admin/pdfs"))->with(["alert-type" => "success", "message" => "Design Proceed Successfully"]);
    }
}
