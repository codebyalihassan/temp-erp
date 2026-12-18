<?php

namespace App\Traits;

use App\AdminSetting;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\PrintingDie;
use App\ProjectCalculation;
use App\XmlLayout;
use App\XmlPlacedObject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

trait XmlOutputsDynamic
{
    function outpucheck($project, $process)
    {
        if (!$project) {
            return;
        }
        if ($project->status == 4) {
            return;
        }
        if ($process == 1) {
            $this->processProject($project);
        } else {
            $project->status = 4;
            $project->active = 0;
            $project->save();
        }

        if (queryPlansReadyForPendingManager((int) $project->query_id)) {
            $uscustomerorderlatest = UsCustomerOrderLastest::find($project->query_id);
            $check = AdminSetting::where('name', 'dieline_auto')->first();
            $designer0 = false;

            if (@$check->status == 1) {
                $projectAll = ProjectCalculation::where('query_id', $project->query_id)->get();
                $checkok = 0;
                foreach ($projectAll as $projectCalc) {
                    foreach ($projectCalc->layouts as $singlelayout) {
                        foreach ($singlelayout->placedObjects as $placeobject) {
                            list($width, $height) = explode(' ', $singlelayout['CutSheetSize']);
                            $result = $width * $height;
                            $areacm = $result / 100;
                            $percentagesheet = str_replace('%', '', $singlelayout->SheetUsage);
                            $percentagesheet_float = (float)$percentagesheet;
                            $sheetareafinal = ($areacm / 100) * $percentagesheet_float;
                            $sheetareasku = ($sheetareafinal / 100) * $placeobject->AreaUsage / $placeobject->Ups;

                            $area = $placeobject->query_detail->area;
                            $range = 0.05 * $area;
                            $lower_limit = $area - $range;
                            $upper_limit = $area + $range;

                            if ($sheetareasku < $lower_limit || $sheetareasku > $upper_limit) {
                                $checkok = 1;
                            }
                        }
                    }
                }
                if ($checkok == 0) {
                    $uscustomerorderlatest->status_order = 2;
                    $uscustomerorderlatest->processing = 0;
                    $uscustomerorderlatest->designer_id = $uscustomerorderlatest->last_designer_id;
                    $designer0 = true;
                } else {
                    $uscustomerorderlatest->processing = 3;
                    $message = "Query no : " . $uscustomerorderlatest->order_ref . "\nImages Pending for approval";
                    $userIds = dielineSuperVisorIds();
                    $message = tagUsersInClqMessage($userIds, $message);
                    zohoCliqSendTextMessageInChannel(env("DIE_LINE_QUERIES_CHANNEL_ID"), $message);
                }
            } else {
                $uscustomerorderlatest->status_order = 2;
                $uscustomerorderlatest->processing = 0;
                $uscustomerorderlatest->designer_id = $uscustomerorderlatest->last_designer_id;
                $designer0 = true;
            }

            $uscustomerorderlatest->save();
            if ($designer0) {
                $uscustomerorderlatest->designer_id = 0;
                $uscustomerorderlatest->save();
            }
        }
        $passjob = ProjectCalculation::where('query_id', $project->query_id)->whereIn('status', [3, 4])->count();
        $totaljob = ProjectCalculation::where('query_id', $project->query_id)->count();
        if ($totaljob > 0 && $totaljob == $passjob) {
            $uscustomerorderlatest = UsCustomerOrderLastest::find($project->query_id);
            $uscustomerorderlatest->status_order = 1;
            $uscustomerorderlatest->processing = 2;
            $uscustomerorderlatest->save();
            sendCliqNotificationToDesigner($uscustomerorderlatest->order_ref);
        }
    }

    protected function processProject(ProjectCalculation $project)
    {
        $xmlLayoutIds = XmlLayout::where('project_id', $project->id)->pluck('id');
        if ($xmlLayoutIds->isNotEmpty()) {
            XmlPlacedObject::whereIn('xml_layout_id', $xmlLayoutIds)->delete();
            XmlLayout::where('project_id', $project->id)->delete();
        }

        $file = $project->xml_file_name;
        $query_id = $project->query_id;
        $dynamicurl = check_ip();
        $directory = $dynamicurl . "/dynamic_xml/OUTPUT/$query_id/$file";
        //        $directory = $dynamicurl . "/dynamic_xml/OUTPUT1/$query_id/$file";
        $pdfLink = "$directory/$file.pdf";
        $pdtLink = "$directory/$file.pdt";
        $xmlLink = "$directory/$file.xml";

        $response = Http::timeout(3)->get($xmlLink);
        if (!$response->successful()) {
            return;
        }

        $xmlContent = $response->body();

        $layouts = $this->fetchLayouts($directory, $file);
        $layoutsCf2 = [];

        $project->xml_text = $xmlContent;
        $project->xml_link = $xmlLink;
        $project->pdf_link = $pdfLink;
        $project->pdt_link = $pdtLink;
        $project->layouts_png = json_encode($layouts);
        $project->layouts_dxf = json_encode($layoutsCf2);

        $detail = $project;
        try {
            $this->createLayout($detail);
        } catch (\Throwable $e) {
            $project->status = 4;
            $project->active = 0;
            $project->save();
            if ((int) $project->processing_type === 291) {
                $parent = ProjectCalculation::where('query_id', $project->query_id)
                    ->where('plan_method', $project->plan_method)
                    ->where('tier', $project->tier)
                    ->where('processing_type', 290)
                    ->first();
                if ($parent) {
                    $parent->status = 4;
                    $parent->active = 0;
                    $parent->save();
                }
            }
            throw $e;
        }

        $project->status = 5;
        $project->finish_time = date('Y-m-d H:i:s');
        // Keep machine-29 parent/child types (290/291). Overwriting to 1 broke combine.
        if (!in_array((int) $project->processing_type, [290, 291], true)) {
            $project->processing_type = 1;
        }
        $project->save();

        if ((int) $project->processing_type === 291) {
            $this->machine29CombineChildPlansDynamic($project);
        }
    }

    protected function fetchLayouts(string $directory, string $file): array
    {
        $layouts = [];
        $i = 1;

        while (true) {
            $formFile = sprintf('%s/%s_Form_%d.PNG', $directory, $file, $i);
            $response = Http::timeout(5)->get($formFile);

            if (!$response->successful()) {
                break;
            }

            $layouts[] = $formFile;
            $i++;
        }

        return $layouts;
    }

    public function createLayout($project_calculation)
    {
        $sku = json_decode(json_encode(simplexml_load_string($project_calculation->xml_text)), true);
        $layouts_img = json_decode($project_calculation->layouts_png);
        $layouts_dxf = json_decode($project_calculation->layouts_dxf);
        // Imp "No Layouts" / empty plan: Layouts exists but Layout key is missing.
        if (empty($sku['Layouts']['Layout'])) {
            throw new \RuntimeException('Imp output has no Layout (empty plan / No Layouts)');
        }
        $layouts_Arr = $sku["Layouts"]["Layout"];
        if (array_key_exists("@attributes", $layouts_Arr)) {
            $layouts_Arr = [$layouts_Arr];
        }

        $xmlRoot = @simplexml_load_string($project_calculation->xml_text);
        $layoutXmlEls = [];
        if ($xmlRoot && isset($xmlRoot->Layouts->Layout)) {
            foreach ($xmlRoot->Layouts->Layout as $le) {
                $layoutXmlEls[] = $le;
            }
        }

        $sameLayoutCount = 1;
        $layouts_dxf = $layouts_dxf ?? [];
        foreach ($layouts_Arr as $key => $layout) {
            $filePath = uploadLayoutFile($layouts_img[$key]);
            $filePathlayout = isset($layouts_dxf[$key]) ? uploadLayoutFile($layouts_dxf[$key]) : null;
            $placedObjects_Arr = $layout["PlacedObject"];
            if (array_key_exists("@attributes", $placedObjects_Arr)) {
                $placedObjects_Arr = [$placedObjects_Arr];
            }

            $colorsByIndex = [];
            $cutSheet = $layout['@attributes']['CutSheetSize'] ?? '';
            if ($cutSheet !== '' && isset($layoutXmlEls[$key])) {
                $imgResp = Http::timeout(20)->get($layouts_img[$key]);
                if ($imgResp->successful()) {
                    $colorsByIndex = layout_plan_fill_colors_from_sources(
                        $layoutXmlEls[$key],
                        $imgResp->body(),
                        $cutSheet
                    );
                }
            }

            $placedObjects = [];
            $poColorIdx = 0;
            foreach ($placedObjects_Arr as $object) {
                $attributes = $object["@attributes"];
                $columns = ["ProductID", "ComponentName", "Ups", "AreaUsage", "RequiredCopies", "ProducedCopies"];
                $object = selectedColumnsFromSingleArr($attributes, $columns);
                $productID = explode("_", $object["ProductID"]);
                $object["ProductID"] = $productID[0];
                $object["tier"] = str_replace('T', '', $productID[1]);
                $componentName = explode("_", $object["ComponentName"]);
                $object["order_no"] = $componentName[0];
                $object["sku_id"] = $componentName[1];
                if (isset($colorsByIndex[$poColorIdx]) && $colorsByIndex[$poColorIdx] !== null) {
                    $object['plan_color'] = $colorsByIndex[$poColorIdx];
                }
                $poColorIdx++;
                $placedObjects[] = $object;
            }

            $columns = ["CutSheetSize", "Copies", "CuttingLength", "CreasingLength", "WastageCopies", "SheetUsage", 'PerforationLength', 'TotalStationsCount', "query_id", "tier", "Workstyle"];
            $attributes = $layout["@attributes"];
            $attributes["query_id"] = $project_calculation->query_id;
            $attributes["tier"] = $project_calculation->tier;
            $layout = selectedColumnsFromSingleArr($attributes, $columns);
            $layout['plan_id'] = $project_calculation->plan_id;
            $layout['project_id'] = $project_calculation->id;
            $layout["image"] = $filePath;
            $layout["layout"] = $filePathlayout;
            if ($key !== 0) {
                $sameLayout = XmlLayout::where("CuttingLength", $layout["CuttingLength"])
                    ->where("CreasingLength", $layout["CreasingLength"])
                    ->where("PerforationLength", $layout["PerforationLength"])
                    ->where("TotalStationsCount", $layout["TotalStationsCount"])
                    ->where("query_id", $layout["query_id"])
                    ->where("plan_id", $layout["plan_id"])
                    ->where("project_id", $layout["project_id"])
                    ->first();
                if ($sameLayout) {
                    $layout["same_die"] = @$sameLayout["same_die"];
                } else {
                    $layout["same_die"] = $layout["project_id"] . "_" . $sameLayoutCount;
                    $sameLayoutCount++;
                }
            } else {
                $layout["same_die"] = $layout["project_id"] . "_" . $sameLayoutCount;
                $sameLayoutCount++;
            }
            $printingDie = PrintingDie::where("CuttingLength", $layout["CuttingLength"])
                ->where("CreasingLength", $layout["CreasingLength"])
                ->where("PerforationLength", $layout["PerforationLength"])
                ->where("TotalStationsCount", $layout["TotalStationsCount"])
                ->first();
            $status = $printingDie ? $printingDie->status : 0;
            $serialNo = $printingDie ? $printingDie->serialNo : generateUniqueSerialForPdf();
            $newPrintingDie = new PrintingDie();
            $newPrintingDie->CuttingLength = $layout["CuttingLength"];
            $newPrintingDie->CreasingLength = $layout["CreasingLength"];
            $newPrintingDie->PerforationLength = $layout["PerforationLength"];
            $newPrintingDie->TotalStationsCount = $layout["TotalStationsCount"];
            $newPrintingDie->serialNo = $serialNo;
            $newPrintingDie->status = $status;
            $newPrintingDie->save();
            $layout1 = $layout;

            $layout = new XmlLayout();
            $layout->fill($layout1);
            $layout->save();

            $placedObjects = array_map(function ($item) use ($layout) {
                $item["xml_layout_id"] = $layout->id;
                return $item;
            }, $placedObjects);
            XmlPlacedObject::insert($placedObjects);
        }
    }

    // Live Imp callback uses this trait — combine per-project children into parent 290.
    protected function machine29CombineChildPlansDynamic(ProjectCalculation $child): void
    {
        $siblings = ProjectCalculation::where('query_id', $child->query_id)
            ->where('processing_type', 291)
            ->where('plan_method', $child->plan_method)
            ->where('tier', $child->tier)
            ->get();
        if ($siblings->isEmpty()) {
            return;
        }
        foreach ($siblings as $sibling) {
            if ((int) $sibling->status !== 5) {
                return;
            }
        }
        $parent = ProjectCalculation::where('query_id', $child->query_id)
            ->where('plan_method', $child->plan_method)
            ->where('tier', $child->tier)
            ->where('processing_type', 290)
            ->first();
        if (!$parent || (int) $parent->status === 5) {
            return;
        }

        $oldLayoutIds = XmlLayout::where('project_id', $parent->id)->pluck('id');
        if ($oldLayoutIds->isNotEmpty()) {
            XmlPlacedObject::whereIn('xml_layout_id', $oldLayoutIds)->delete();
            XmlLayout::where('project_id', $parent->id)->delete();
        }

        $mergedPng = [];
        $mergedDxf = [];
        foreach ($siblings as $sibling) {
            $sibling->load('layouts.placedObjects');
            foreach (json_decode($sibling->layouts_png, true) ?: [] as $png) {
                $mergedPng[] = $png;
            }
            foreach (json_decode($sibling->layouts_dxf, true) ?: [] as $dxf) {
                $mergedDxf[] = $dxf;
            }
            foreach ($sibling->layouts as $singlelayout) {
                $layout = new XmlLayout();
                $layout->query_id = $singlelayout->query_id;
                $layout->tier = $singlelayout->tier;
                $layout->CutSheetSize = $singlelayout->CutSheetSize;
                $layout->Copies = $singlelayout->Copies;
                $layout->CuttingLength = $singlelayout->CuttingLength;
                $layout->CreasingLength = $singlelayout->CreasingLength;
                $layout->SheetUsage = $singlelayout->SheetUsage;
                $layout->WastageCopies = $singlelayout->WastageCopies;
                $layout->project_id = $parent->id;
                // Raw DB path: the accessor returns a proxied URL, which must not be stored.
                $layout->image = $singlelayout->getRawOriginal('image');
                $layout->Workstyle = $singlelayout->Workstyle;
                $layout->PerforationLength = $singlelayout->PerforationLength;
                $layout->TotalStationsCount = $singlelayout->TotalStationsCount;
                $layout->same_die = $singlelayout->same_die;
                $layout->layout = $singlelayout->layout;
                $layout->copy_from = $singlelayout->id;
                $layout->save();
                foreach ($singlelayout->placedObjects as $singlePlaceObject) {
                    $placeobject = new XmlPlacedObject();
                    $placeobject->xml_layout_id = $layout->id;
                    $placeobject->ProductID = $singlePlaceObject->ProductID;
                    $placeobject->tier = $singlePlaceObject->tier;
                    $placeobject->ComponentName = $singlePlaceObject->ComponentName;
                    $placeobject->Ups = $singlePlaceObject->Ups;
                    $placeobject->AreaUsage = $singlePlaceObject->AreaUsage;
                    $placeobject->RequiredCopies = $singlePlaceObject->RequiredCopies;
                    $placeobject->ProducedCopies = $singlePlaceObject->ProducedCopies;
                    $placeobject->order_no = $singlePlaceObject->order_no;
                    $placeobject->sku_id = $singlePlaceObject->sku_id;
                    $placeobject->save();
                }
            }
        }

        $parent->layouts_png = json_encode($mergedPng);
        $parent->layouts_dxf = json_encode($mergedDxf);
        $parent->status = 5;
        $parent->active = 1;
        $parent->finish_time = date('Y-m-d H:i:s');
        $parent->save();
        foreach ($siblings as $sibling) {
            $sibling->active = 0;
            $sibling->save();
        }
        try {
            \Log::info('machine29 combined plan (dynamic)', [
                'parent' => $parent->xml_name,
                'children' => $siblings->pluck('xml_name')->all(),
            ]);
        } catch (\Throwable $e) {
        }
    }
}
