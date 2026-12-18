<?php

namespace App\Traits;

use App\AdminSetting;
use App\Events\QueryStatusUpdateEvent;
use App\Models\UsCustomerOrderLastest;
use App\PrintingDie;
use App\ProjectCalculation;
use App\XmlAlgorithm;
use App\XmlLayout;
use App\XmlPlacedObject;
use Illuminate\Support\Facades\Http;

trait XmlOutputs2
{


    function curl_post($queryid, $filename, $fail)
    {
        $dynamicurl=check_ip();
        $url = $dynamicurl."/uploader/changefolder.php?queryid=$queryid&filename=$filename.XML&fail=$fail";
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
    return 1;
    $dynamicurl=check_ip();
    $url = $dynamicurl.'/uploader/xmltemplate2.php?name='.$filename;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch); // Close cURL resource to free up system resources
}

    function outpucheck($project,$process)
    {
        $filename = $project->xml_file_name;
        $queryid = $project->query_id;
        $this->activeok($queryid,$project,$process,$filename);



        $defaultmachineid = 1;
        $smmachineid = 7;

        if ($project) {
            if ($project->status == 4) {
                return 404;
            }


            if ($project->status != 4) {
                if (strpos($filename, 'T1') !== false) {
                    \Log::info("T1");



                    if($process==1) {
                        $passcheck = ProjectCalculation::where('plan_method', $project->plan_method)->wherein('tier',[2,3])->where('query_id', $project->query_id)->get();
                        if (@$passcheck) {
                            foreach ($passcheck as $singlepasscheck) {
                                $singlepasscheck->active = 1;
                                $singlepasscheck->status = 0;
                                $singlepasscheck->save();
                                $queryid = $project->query_id;
                                    $this->curl_get($singlepasscheck->xml_file_name);
                            }
                        }
                    }else{
                        $passcheck = ProjectCalculation::where('plan_method', $project->plan_method)->wherein('tier',[2,3])->where('query_id', $project->query_id)->get();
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
                if($process==1) {
                    $this->processProject($project);
                }else{
                    $project->status=4;
                    $project->active=0;
                    $project->save();
                }
            }


        }
        \Log::info($project->query_id);

        if (queryPlansReadyForPendingManager((int) $project->query_id)) {
            $logsnew=$project->query_id." Job staus ok";
            \Log::info($logsnew);

            $uscustomerorderlatest = UsCustomerOrderLastest::find($project->query_id);

            $check=AdminSetting::where('name','dieline_auto')->first();





            if(@$check->status==1){
                $projectall=ProjectCalculation::where('query_id', $project->query_id)->get();
                $checkok=0;
                foreach ($projectall as $project){
                    foreach ($project->layouts as $singlelayout){
                        foreach ($singlelayout->placedObjects as $placeobject){
                            list($width, $height) = explode(' ', $singlelayout['CutSheetSize']);
                            $result = $width * $height;
                            $areacm=$result/100;
                            $percentagesheet = $singlelayout->SheetUsage;
                            $percentagesheet = str_replace('%', '', $percentagesheet);
                            $percentagesheet_float = (float)$percentagesheet;
                            $sheetareafinal=($areacm/100)*$percentagesheet_float;
                            $sheetareasku=($sheetareafinal/100)*$placeobject->AreaUsage;
                            $sheetareasku=$sheetareasku/$placeobject->Ups;
                            $area = $placeobject->query_detail->area;
                            $range = 0.05 * $area;  // 5% of $sheetareasku
                            $lower_limit = $area - $range;  // 5% below $sheetareasku
                            $upper_limit = $area + $range;  // 5% above $sheetareasku

                            if ($sheetareasku >= $lower_limit && $sheetareasku <= $upper_limit) {

                            }else{
                                $checkok=1;
                            }
                        }
                    }
                }
                if($checkok==0){
                    $uscustomerorderlatest->status_order = 2;
                    $uscustomerorderlatest->processing = 0;
                }else{
                    $uscustomerorderlatest->processing = 3;
                }
            }else{
                $uscustomerorderlatest->status_order = 2;
                $uscustomerorderlatest->processing = 0;
            }
            \Log::info($uscustomerorderlatest);
            \Log::info($check);

            $uscustomerorderlatest->save();
            event(new QueryStatusUpdateEvent(['message' => 'Query Updated', 'q_id' => $project->query_id]));
        }
        $passjob= ProjectCalculation::where('query_id', $project->query_id)->wherein('status', [3,4])->count();
        $totaljob = ProjectCalculation::where('query_id', $project->query_id)->count();
        if ($totaljob > 0 && $totaljob == $passjob) {
            $uscustomerorderlatest = UsCustomerOrderLastest::find($project->query_id);
            $uscustomerorderlatest->status_order = 1;
            $uscustomerorderlatest->processing = 2;
            $uscustomerorderlatest->save();
            event(new QueryStatusUpdateEvent(['message' => 'Query Updated', 'q_id' => $project->query_id]));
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
        $directory = "https://erp.print247.us/OUTPUT/$file";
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
            $formFile = sprintf('%s/%s_Form_%d.png', $directory, $file, $i);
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

//        while (true) {
//            $formFile = sprintf('%s/%s_Form_%d_Die.cf2', $directory, $file, $i);
//            \Log::info($formFile);
//            $response = Http::timeout(5)->get($formFile);
//
//            if (!$response->successful()) {
//                break;
//            }
//
//            $layouts[] = $formFile;
//            $i++;
//        }

        return $layouts;
    }

    function createLayout($project_calculation)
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
            if ($layouts_dxf) {
                $filePathlayout = uploadLayoutFile($layouts_dxf[$key]);

            }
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
            $layout["layout"] = @$filePathlayout;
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


//            dump(lay)
            $placedObjects = array_map(function ($item) use ($layout) {
                $item["xml_layout_id"] = $layout->id;
                return $item;
            }, $placedObjects);
            XmlPlacedObject::insert($placedObjects);
        }
//        dd($project_calculation);
    }
    public function activeok($queryid,$project,$process,$filename)
    {
if ($project->status != 4) {
    if (strpos($filename, 'T1') !== false) {
        $lowestId = ProjectCalculation::where('query_id', $queryid)->min('id');
        \Log::info("lowestid");
        \Log::info($lowestId);
        \Log::info($project->id);

        if ($lowestId == $project->id) {
            $projectall = ProjectCalculation::where('query_id', $queryid)->where('tier',1)->pluck('machine_id')->toArray();
            \Log::info($projectall);

            array_push($projectall,$project->machine_id);
            $algorithmcheck = XmlAlgorithm::whereNotin('default_machine', $projectall)->get();
            if (@$algorithmcheck) {
                foreach ($algorithmcheck as $singlealgo) {
                    if ($singlealgo->fail_choice != null) {
                        \Log::info("agree");

                        $failallid = explode(',', $singlealgo->fail_choice);
                        $data = ProjectCalculation::where('query_id', $queryid)->where('tier',1)->where('status',3)->wherein('machine_id', $failallid)->get();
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
        }else{

        }
    }

    }
    }




}

?>
