<?php

namespace App\Traits;

use App\AdminSetting;
use App\Events\QueryStatusUpdateEvent;
use App\Machine;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Pdf;
use App\ProjectCalculation;
use App\XmlLayout;
use App\XmlMachine;
use App\XmlPlacedObject;
use App\XmlPlan;
use DOMDocument;
use Illuminate\Support\Facades\Http;
use SimpleXMLElement;
use App\XmlAlgorithm;

trait XmlOutputs
{


    function curl_post($queryid, $filename, $fail)
    {
        $dynamicurl = check_ip();
        $url = $dynamicurl . "/uploader/changefolder.php?queryid=$queryid&filename=$filename.XML&fail=$fail";
        \Log::info($url);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 1);
        $response = curl_exec($ch);
        if (curl_errno($ch)) {
            echo 'Error: ' . curl_error($ch);
        }
        curl_close($ch);

    }

    function curl_get($filename)
    {
        $dynamicurl = check_ip();
        $url = $dynamicurl . '/uploader/xmltemplate2.php?name=' . $filename;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch); // Close cURL resource to free up system resources
    }

    function outpucheck($project, $process)
    {
        $filename = $project->xml_file_name;
        $queryid = $project->query_id;
        \Log::info($queryid.' activeok start' );
        $this->activeok($queryid, $project, $process, $filename);
        \Log::info($queryid.' activeok end' );

        $defaultmachineid = 1;
        $smmachineid = 7;

        if ($project) {
            if ($project->status == 4) {
                return 404;
            }


            if ($project->status != 4) {
                $isMachine29Child = (int) $project->processing_type === 291;
                // Machine 29 starts T1, T2 and T3 together, so a finished T1 must not start them again.
                // Other machines still start T2/T3 only after T1.
                if (strpos($filename, 'T1') !== false && !$isMachine29Child && (int) $project->machine_id !== 29) {
                    \Log::info("T1");


                    if ($process == 1) {
                        $passcheck = ProjectCalculation::where('plan_method', $project->plan_method)->wherein('tier', [2, 3])->where('query_id', $project->query_id)->where('processing_type', '!=', 290)->get();
                        if (@$passcheck) {
                            foreach ($passcheck as $singlepasscheck) {
                                $singlepasscheck->active = 1;
                                $singlepasscheck->status = 0;
                                $singlepasscheck->save();
                                $queryid = $project->query_id;
                                $this->curl_get($singlepasscheck->xml_file_name);
                            }
                        }
                    } else {
                        $passcheck = ProjectCalculation::where('plan_method', $project->plan_method)->wherein('tier', [2, 3])->where('query_id', $project->query_id)->get();
                        if (@$passcheck) {
                            foreach ($passcheck as $singlepasscheck) {
                                $singlepasscheck->active = 0;
                                $singlepasscheck->status = 4;
                                $singlepasscheck->save();
                                $queryid = $project->query_id;
                            }
                        }
                    }
                }
                if ($process == 1) {
                    \Log::info($queryid.' processProject start' );
                    $this->processProject($project);
                    \Log::info($queryid.' processProject end' );
                    if ($isMachine29Child) {
                        $this->machine29CombineChildPlans($project);
                    }
                } else {
                    $project->status = 4;
                    $project->active = 0;
                    $project->save();
                }
            }


        }
        $this->advanceQueryWhenPlansSettled((int) $project->query_id);

    }

    /**
     * Move the query on only when every plan is complete.
     * A failed or still-running plan, including ColorWing, keeps it off Pending Manager.
     */
    public function advanceQueryWhenPlansSettled(int $queryId): void
    {
        \Log::info($queryId);

        if (queryPlansReadyForPendingManager($queryId)) {
            $logsnew = $queryId . " Job staus ok";
            \Log::info($logsnew);

            $uscustomerorderlatest = UsCustomerOrderLastest::find($queryId);
            if (!$uscustomerorderlatest || (int) $uscustomerorderlatest->status_order > 1) {
                return;
            }

            $check = AdminSetting::where('name', 'dieline_auto')->first();
            $designer0 = false;


            if (@$check->status == 1) {
                $projectall = ProjectCalculation::where('query_id', $queryId)->get();
                $checkok = 0;
                foreach ($projectall as $project) {
                    // Area check uses the other machines. ColorWing still has to be complete before this runs.
                    if ((int) $project->processing_type === 291 || (int) $project->machine_id === 29) {
                        continue;
                    }
                    foreach ($project->layouts as $singlelayout) {
                        foreach ($singlelayout->placedObjects as $placeobject) {
                            list($width, $height) = explode(' ', $singlelayout['CutSheetSize']);
                            $result = $width * $height;
                            $areacm = $result / 100;
                            $percentagesheet = $singlelayout->SheetUsage;
                            $percentagesheet = str_replace('%', '', $percentagesheet);
                            $percentagesheet_float = (float)$percentagesheet;
                            $sheetareafinal = ($areacm / 100) * $percentagesheet_float;
                            $sheetareasku = ($sheetareafinal / 100) * $placeobject->AreaUsage;
                            $sheetareasku = $sheetareasku / $placeobject->Ups;

                            $area = $placeobject->query_detail->area;
                            $range = 0.05 * $area;  // 5% of $sheetareasku
                            $lower_limit = $area - $range;  // 5% below $sheetareasku
                            $upper_limit = $area + $range;  // 5% above $sheetareasku

                            if ($sheetareasku >= $lower_limit && $sheetareasku <= $upper_limit) {

                            } else {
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
                }
            } else {
                $uscustomerorderlatest->status_order = 2;
                $uscustomerorderlatest->processing = 0;
                $uscustomerorderlatest->designer_id = $uscustomerorderlatest->last_designer_id;
                $designer0 = true;
            }
            \Log::info($uscustomerorderlatest);
            \Log::info($check);

            $uscustomerorderlatest->save();
            if ($designer0) {
                $uscustomerorderlatest->designer_id = 0;
                $uscustomerorderlatest->save();
            }
        }
        $passjob = ProjectCalculation::where('query_id', $queryId)->wherein('status', [3, 4])->count();
        $totaljob = ProjectCalculation::where('query_id', $queryId)->count();
        if ($totaljob > 0 && $totaljob == $passjob) {
            $uscustomerorderlatest = UsCustomerOrderLastest::find($queryId);
            if ($uscustomerorderlatest && (int) $uscustomerorderlatest->status_order <= 1) {
                $uscustomerorderlatest->status_order = 1;
                $uscustomerorderlatest->processing = 2;
                $uscustomerorderlatest->save();
                sendCliqNotificationToDesigner($uscustomerorderlatest->order_ref);
            }
        }
    }

    protected function processProject(ProjectCalculation $project)
    {
        // Retrieve and delete XmlLayout records associated with the project
        $xmlLayouts = XmlLayout::where('project_id', $project->id)->where('id', 'asc')->first();
        if ($xmlLayouts) {
            $xmlLayoutIds = $xmlLayouts->pluck('id');
            XmlPlacedObject::whereIn('xml_layout_id', $xmlLayoutIds)->delete();
            XmlLayout::where('project_id', $project->id)->delete();
        }


        $file = $project->xml_file_name;
        $dynamicurl = check_ip();
        $directory = $dynamicurl . "/uploader/OUTPUT/PROCESSING/$file";
        $pdfLink = "$directory/$file.pdf";
        $pdtLink = "$directory/$file.pdt";
        $xmlLink = "$directory/$file.xml";

        $response = Http::timeout(3)->get($xmlLink);
        if (!$response->successful()) {
        }


        $xmlContent = $response->body();
        $layouts = $this->fetchLayouts($directory, $file);
        $layoutsCf2 = $this->fetchLayoutsCf2($directory, $file);


        $project->xml_text = $xmlContent;
        $project->xml_link = $xmlLink;
        $project->pdf_link = $pdfLink;
        $project->pdt_link = $pdtLink;
        $project->layouts_png = json_encode($layouts);
        $project->layouts_dxf = json_encode($layoutsCf2);

        $detail = $project;
        $this->createLayout($detail);

        $project->status = 5;
        $project->finish_time = date('Y-m-d H:i:s');
        $project->save();

    }

    protected function fetchLayouts(string $directory, string $file): array
    {
        $layouts = [];
        $i = 1;

        while (true) {
            $formFile = sprintf('%s/%s_Form_%d.PNG', $directory, $file, $i);
            \Log::info($formFile);
            $response = Http::timeout(5)->get($formFile);

            if (!$response->successful()) {
                break;
            }

            $layouts[] = $formFile;
            $i++;
        }

        return $layouts;
    }

    protected function fetchLayoutsCf2(string $directory, string $file): array
    {
        $layouts = [];
        $i = 1;

        while (true) {
            $formFile = sprintf('%s/%s_Form_%d_Die.cf2', $directory, $file, $i);
            \Log::info($formFile);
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
        $layouts_Arr = $sku["Layouts"]["Layout"];
        if (array_key_exists("@attributes", $layouts_Arr)) {
            $layouts_Arr = [$layouts_Arr];
        }

        $sameLayoutCount = 1;
        foreach ($layouts_Arr as $key => $layout) {
            $filePath = uploadLayoutFile($layouts_img[$key]);
            $filePathlayout = uploadLayoutFile($layouts_dxf[$key]);
//            $filePath = null;
            $placedObjects_Arr = $layout["PlacedObject"];
            if (array_key_exists("@attributes", $placedObjects_Arr)) {
                $placedObjects_Arr = [$placedObjects_Arr];
            }
            $placedObjects = [];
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

            $layout = XmlLayout::create($layout);
//            dump(lay)
            $placedObjects = array_map(function ($item) use ($layout) {
                $item["xml_layout_id"] = $layout->id;
                return $item;
            }, $placedObjects);
            XmlPlacedObject::insert($placedObjects);
        }
//        dd($project_calculation);
    }

    public function activeok($queryid, $project, $process, $filename)
    {
        if ($project->status != 4) {
            if (strpos($filename, 'T1') !== false) {
                $lowestId = ProjectCalculation::where('query_id', $queryid)->min('id');
                \Log::info("lowestid");
                \Log::info($lowestId);
                \Log::info($project->id);

                if ($lowestId == $project->id) {
                    $projectall = ProjectCalculation::where('query_id', $queryid)->where('tier', 1)->pluck('machine_id')->toArray();
                    \Log::info($projectall);

                    array_push($projectall, $project->machine_id);
                    $algorithmcheck = XmlAlgorithm::whereNotin('default_machine', $projectall)->get();
                    if (@$algorithmcheck) {
                        foreach ($algorithmcheck as $singlealgo) {
                            if ($singlealgo->fail_choice != null) {
                                \Log::info("agree");

                                $failallid = explode(',', $singlealgo->fail_choice);
                                $data = ProjectCalculation::where('query_id', $queryid)->where('tier', 1)->where('status', 3)->wherein('machine_id', $failallid)->get();
                                if (@$data) {
                                    foreach ($data as $singlemachine) {
                                        $singlemachine->active = 1;
                                        $singlemachine->status = 0;
                                        $singlemachine->save();
                                        $this->curl_get($singlemachine->xml_file_name);
                                    }
                                }
                            }
                        }
                    }
                }
                \Log::info("passcheck");
                \Log::info($process);
                $algorithmcheck = XmlAlgorithm::where('default_machine', $project->machine_id)->first();
                \Log::info($algorithmcheck);
                if (@$algorithmcheck) {
                    if ($process == 1 && $algorithmcheck->pass_choice != null) {
                        $passallid = explode(',', $algorithmcheck->pass_choice);
                        $data = ProjectCalculation::where('query_id', $queryid)->wherein('machine_id', $passallid)->get();
                        if (@$data) {
                            foreach ($data as $singlemachine) {
                                $singlemachine->active = 1;
                                $singlemachine->status = 0;
                                $singlemachine->save();
                                $this->curl_get($singlemachine->xml_file_name);
                            }
                        }
                    } else {
                        if ($algorithmcheck->fail_choice != null) {
                            $failallid = explode(',', $algorithmcheck->fail_choice);
                            $data = ProjectCalculation::where('query_id', $queryid)->wherein('machine_id', $failallid)->get();
                            if (@$data) {
                                foreach ($data as $singlemachine) {
                                    $singlemachine->active = 1;
                                    $singlemachine->status = 0;
                                    $singlemachine->save();
                                    $this->curl_get($singlemachine->xml_file_name);
                                }
                            }
                        }
                    }
                } else {

                }
            }

        }
    }

    // Combined parent for this machine 29 per-project child (same query, plan_method, tier).
    protected function machine29ParentPlan(ProjectCalculation $child): ?ProjectCalculation
    {
        return ProjectCalculation::where('query_id', $child->query_id)
            ->where('plan_method', $child->plan_method)
            ->where('tier', $child->tier)
            ->where('processing_type', 290)
            ->first();
    }

    // When a per-project Imp child fails, mark the combined parent as failed too.
    protected function machine29FailParentPlan(ProjectCalculation $child): void
    {
        $parent = $this->machine29ParentPlan($child);
        if (!$parent) {
            return;
        }
        $parent->status = 4;
        $parent->active = 0;
        $parent->save();
        try {
            \Log::info('machine29 parent failed', [
                'parent' => $parent->xml_name,
                'child' => $child->xml_name,
            ]);
        } catch (\Throwable $e) {
        }
    }

    // When every per-project Imp child for a machine 29 plan is status 5, copy their layouts
    // into the combined parent plan and show that parent in the UI (active=1).
    protected function machine29CombineChildPlans(ProjectCalculation $child): void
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
        $parent = $this->machine29ParentPlan($child);
        if (!$parent) {
            return;
        }

        $oldLayouts = XmlLayout::where('project_id', $parent->id)->get();
        if ($oldLayouts->isNotEmpty()) {
            XmlPlacedObject::whereIn('xml_layout_id', $oldLayouts->pluck('id'))->delete();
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
        // Children keep their order_no names in the list; parent is the combined ColorWing plan.
        foreach ($siblings as $sibling) {
            $sibling->active = 1;
            $sibling->save();
        }

        try {
            \Log::info('machine29 combined plan', [
                'parent' => $parent->xml_name,
                'children' => $siblings->pluck('xml_name')->all(),
                'layouts' => $parent->layouts()->count(),
            ]);
        } catch (\Throwable $e) {
        }
    }


}

?>
