<?php

namespace App\Traits;

use App\Machine;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\ProcessingVersion;
use App\ProjectCalculation;
use App\XmlLayout;
use App\XmlMachine;
use App\XmlAlgorithm;
use App\XmlPlacedObject;
use App\XmlPlan;
use DOMDocument;
use Illuminate\Support\Facades\Auth;
use SimpleXMLElement;

trait Xml2
{
//    function createXML($data, $components, $tier)
    function createXML2($id)
    {
        $query_number = $id;
        $xmlproject = ProjectCalculation::where('query_id', $id)->first();
        if ($xmlproject->created_at->diffInMinutes(now()) < 2) {
            return; // yahin se function exit
        }

        $this->deleteplan($query_number);
        $query = UsCustomerOrderLastest::find($id);

        $moldcheck=0;
        $detail = $query->order_Detail;

            $moldcheck = $this->checkMold($detail);
            if ($moldcheck == 1) {
                $query->status_order = 3;
                $query->save();
                return 1;
            }




        $this->group_wise($detail);
        $this->assign_machine($detail);


        $query = UsCustomerOrderLastest::find($id);

        $checkcount = $query->order_Detail->groupBy('machineused')->count();
        $checkcount2 = $query->order_Detail->groupBy('groupcheck')->count();
        if ($checkcount2 == 1 || $detail->count() > 2) {
            $xmlplan = [
                ['group' => 0, 'gang' => 1],
                ['group' => 1, 'gang' => 1]
            ];
        } else {
                $xmlplan = [
                    ['group' => 1, 'gang' => 1],
                ];
        }
        $count_color = 0;
        foreach ($query->order_Detail as $dt) {
            if ($dt->no_of_color > $count_color) {
                $count_color = $dt->no_of_color;
            }
        }

        $outputfolder = "C:\\xampp\\htdocs\\dynamic_xml\\Output\\" . $query->id;


        $machines = XmlMachine::where('file_type', 2)->where('status', 1)->orderBy('id', 'asc')->get()->groupBy('name');
        $uniqueColors = XmlMachine::where('file_type', 2)->where('status', 1)->distinct()->orderBy('color', 'asc')->pluck('color');
        foreach ($machines as $keymachine => $groupmachine) {
            $name = $groupmachine[0]->name;
            $uniqueColors = XmlMachine::where('file_type', 2)->where('status', 1)->where('name', $name)->distinct()->orderBy('color', 'asc')->pluck('color');
            $usedindex = $uniqueColors->first(function ($color) use ($count_color) {
                return $count_color >= 0 && $count_color <= $color;
            }, $uniqueColors->last());
            $machines[$keymachine] = XmlMachine::where('file_type', 2)->where('status', 1)->where('name', $name)->where('color', $usedindex)->first();
        }

        $timestamp = time(); // or use any other method to get a timestamp

        foreach ($xmlplan as $single_plan) {
            foreach ($machines as $machine) {
                $machine_name = $machine->name . "_" . $machine->color;
                if ($single_plan['group'] == 1) {
                    $machine_name = $machine_name . "_individual";
                } elseif ($single_plan['group'] == 0) {
                    $machine_name = $machine_name . "_gang";
                }


                if ($query->order_Detail->count() > 1 || $single_plan['group'] == 1) {
                    for ($tier = 1; $tier <= 3; $tier++) {
                        $tiername = "T" . $tier;
                        $xmlFileName = $id . "_" . $tiername . "_" . $machine_name;
                        $parameter['gang'] = $single_plan['gang'];
                        $parameter['group'] = $single_plan['group'];
                        $parameter['machine'] = $machine->machine_inflow_name;
                        $parameter['machine_name'] = $machine->name;
                        $parameter['die_cutting'] = $machine->die_cutting;
                        $parameter['die_making'] = $machine->die_making;
                        $parameter['material'] = $machine->material;
                        $parameter['xml_file_name'] = $xmlFileName . "_" . $timestamp;
                        $parameter['timezone'] =$timestamp;
                        $parameter['query_number'] = $query_number;
                        $check = 0;
                        foreach ($query->order_Detail as $detail) {
                            if (in_array($machine->name, json_decode($detail->machineused))) {
                                $check = 1;
                            } else {
                                $check = 0;
                                break;
                            }
                        }
                        if ($check == 1) {
                            $project_calculation = new ProjectCalculation();
                            $project_calculation->query_id = $id;
                            $project_calculation->xml_name = $xmlFileName;
                            $project_calculation->machine_id = $machine->id;
                            $project_calculation->tier = $tier;
                            $project_calculation->processing_type = 1;

                            $project_calculation->xml_file_name = $parameter['xml_file_name'];
                            $project_calculation->timezone =$parameter['timezone'];
                            $project_calculation->plan_method = $machine_name;
                            $mainprocess = XmlAlgorithm::where('default_machine', $machine->id)->first();
                            if (!$mainprocess) {
                                $project_calculation->status = 3;
                                $project_calculation->active = 0;
                            }

                            $project_calculation->save();
                            $this->create_xm_file($xmlFileName, $query, $tiername, $outputfolder, $parameter, $tier, $project_calculation);

                        }
                    }
                }
            }
        }
        $checkstatus3 = ProjectCalculation::where('status', 3)->where('query_id', $id)->count();
        $checkstatusall = ProjectCalculation::where('query_id', $id)->count();
        if ($checkstatusall == $checkstatus3) {
            $checkstatus = ProjectCalculation::where('status', 3)->where('tier', 1)->where('query_id', $id)->get();
            foreach ($checkstatus as $dt) {
                $dt->status = 0;
                $dt->active = 1;
                $dt->save();
                $this->curl_get2($dt);
            }
        }
        return "Succesfully Create File";
    }

    public function create_xm_file($name, $query, $tiername, $outputfolder, $parameter, $tier, $project_calculation)
    {
        $productxml = $this->createProduct($query, $tiername, $outputfolder, $parameter, $name, $tier, $project_calculation);
        $xml = new SimpleXMLElement($productxml);
        $prettyXml = $xml->asXML();
        $xmlFilePath = $parameter['xml_file_name'];
        $directoty = "xml/" . $parameter['query_number'] . "/";
        if (!is_dir($directoty)) {
            // Create directory
            if (mkdir($directoty, 0755, true)) {
                echo "Directory created successfully.";
            } else {
                echo "Failed to create directory.";
            }
        }


        file_put_contents($directoty . $xmlFilePath, $prettyXml);
        if ($project_calculation->status == 0) {
            $dynamicurl = check_ip();

            $url = $dynamicurl . '/dynamic_xml/create_file.php?name='
                . urlencode($parameter['xml_file_name'])
                . '&timezone=' . urlencode($parameter['timezone']);

            $ch = curl_init($url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);   // response receive karega
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);     // 10 sec connection wait
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);            // 60 sec total wait
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_HEADER, false);

            $response = curl_exec($ch);

            if ($response === false) {
                $error = curl_error($ch);
                curl_close($ch);
                dd('cURL Error: ' . $error);
            }

            curl_close($ch);


        }
        return 1;
    }

    public function createProduct($query, $tiername, $outputfolder, $parameter, $name, $tier, $project_calculation)
    {
        $extract_xml = explode('.', $name);
        $name = $extract_xml[0];
        $dom = new DOMDocument('1.0', 'utf-8');
        $product = $dom->createElement('Product');
        $product->setAttribute('Version', 1);
        $product->setAttribute('Copies', 0);
        $product->setAttribute('DueDate', date('m-d-Y', strtotime($query->created_at)));
        $product->setAttribute('ID', $parameter['xml_file_name']);
        $product->setAttribute('ProductType', "Folding CARTON");
        $product->setAttribute('CustomerID', "11111111");
        $product->setAttribute('CustomerName', "Test Product");

        $detail = $query->order_Detail;


//        dd($detail);


        foreach ($detail as $single_detail) {
            if (in_array($parameter['machine_name'], json_decode($single_detail->machineused))) {
//dd($single_detail->sku_all);
                $sku_name = $single_detail->sku_all;
                $sku_number = 0;
                $sku_count = 0;
                foreach ($sku_name as $key => $single_sku) {
                    $parameter['single_sku'] = $single_sku->id;
                    $sku_count++;
                    $sku_number = $sku_number + 1;
//                $parameter['sku_count']=$sku_count;
                    $unboundComponentnumber = $single_sku->ComponentName;
//                dd($single_detail,$single_detail->ComponentName);
                    $check=ProcessingVersion::where('active',1)->first();
                    if($check->type=="firebase"){
                       $dxf_file=$single_detail->dfx_firebase_file;
                    }else{
                        $dxf_file = $single_detail->dxf_file_path;
                    }


//                    if($single_detail->image!=166){
                        $unboundComponent = $this->unBoundComponent($dom, $single_detail, $sku_number, $tiername, $parameter, $unboundComponentnumber, $tier, $dxf_file, $project_calculation,"m1");

                          $product->appendChild($unboundComponent);
                      


//                    }
                    if ($single_detail->dxf_file_path_2 != null) {
                        $unboundComponentnumber = $single_sku->ComponentName . "_2";
//                dd($single_detail,$single_detail->ComponentName);
                        $check=ProcessingVersion::where('active',1)->first();
                        if($check->type=="firebase"){
                            $dxf_file=$single_detail->dfx_firebase_file_2;
                        }else{
                            $dxf_file = $single_detail->dxf_file_path_2;
                        }

                        $unboundComponent = $this->unBoundComponent($dom, $single_detail, $sku_number, $tiername, $parameter, $unboundComponentnumber, $tier, $dxf_file, $project_calculation);
                        $product->appendChild($unboundComponent);

                    }
                    if ($single_detail->dxf_file_path_3 != null) {
                        $unboundComponentnumber = $single_sku->ComponentName . "_3";
//                dd($single_detail,$single_detail->ComponentName);
                        $check=ProcessingVersion::where('active',1)->first();
                        if($check->type=="firebase"){
                            $dxf_file=$single_detail->dfx_firebase_file_3;
                        }else{
                            $dxf_file = $single_detail->dxf_file_path_3;
                        }
                        $unboundComponent = $this->unBoundComponent($dom, $single_detail, $sku_number, $tiername, $parameter, $unboundComponentnumber, $tier, $dxf_file, $project_calculation);

                        $product->appendChild($unboundComponent);

                    }
                }
            }
        }
        $flow = $this->flow($dom, $outputfolder, $parameter, $project_calculation);
        $product->appendChild($flow);
        $dom->appendChild($product);
        return $dom->saveXML();

    }


    public function unBoundComponent($dom, $product_unbound, $sku_number, $tiername, $parameter, $unboundComponentnumber, $tier, $dxf_file, $project_calculation,$mold=null)
    {
//        dd($product_unbound);
        $sku_number_check = $sku_number - 1;
        $modified_string = str_replace('T', '', $tiername);
//        dd($tier);


        $skukeynametier = "sku_qty" . $tier;
        $data = json_decode($product_unbound->$skukeynametier);
        if (@$data[$sku_number_check]) {

        } else {
            dd($skukeynametier, $tier, $sku_number, $product_unbound);
        }

//        dd($skukeynametier,$product_unbound);
        $unboundComponent = $dom->createElement('UnboundComponent');
        $unboundComponent->setAttribute("FileID", $product_unbound->order_no . "key");
        $unboundComponent->setAttribute("Name", $unboundComponentnumber);
//        dd($unboundComponentnumber);
        $sku_id = $parameter['single_sku'];
//        $unboundComponent->setAttribute("SectionLabel", $sku_id);
        $unboundComponent->setAttribute("DueDate", date('m-d-Y', strtotime($product_unbound->job_date)));
        $unboundComponent->setAttribute("Columns", "148");
        $unboundComponent->setAttribute("Rows", "105");
        $unboundComponent->setAttribute("Bleed", "2 2 2 2");
        $unboundComponent->setAttribute("PageSequence", 1);
        $unboundComponent->setAttribute("Material", $parameter['material']);
        if($product_unbound->image==166){
            $unboundComponent->setAttribute("Copies", 1);
        }else{
            $unboundComponent->setAttribute("Copies", json_decode($product_unbound->$skukeynametier)[$sku_number_check]);
        }
        $unboundComponent->setAttribute("GrainDirection", "");
        $unboundComponent->setAttribute("FrontColors", $product_unbound->xml_front_color);

        if($mold==1){
            $unboundComponent->setAttribute('Group', $product_unbound->order_no);

        }
        elseif ($parameter['group'] == 1) {
//            dd('ass');
//            $unboundComponent->setAttribute('Group', $product_unbound->group);

            $unboundComponent->setAttribute('Group', $product_unbound->order_no);
        } else {
//            dd('as', $product_unbound->group);
            $unboundComponent->setAttribute('Group', $product_unbound->groupcheck);
        }
//        dd($parameter);
//        if($parameter['group']==0){
//            $unboundComponent->setAttribute('Group', $product_unbound->group);
//        }
        if ($parameter['gang'] == 1) {
            $unboundComponent->setAttribute('DoNotGang', "No");
        }
        /*        dd($unboundComponent);*/
        $importGeoFromDXF = $dom->createElement('ImportGeoFromDXF');
        $importGeoFromDXF->setAttribute('File', $dxf_file);
        $importGeoFromDXF->setAttribute('Unit', 'mm');
        if ($product_unbound->process_auto == 1) {
            $importGeoFromDXF->setAttribute('Cut', '0_CO1');
            $importGeoFromDXF->setAttribute('Crease', '0_CO2');
            $importGeoFromDXF->setAttribute('Perforation', '0_CO3');
            $importGeoFromDXF->setAttribute('ContentOutline', 'Design_CO0');
        } else {
            $importGeoFromDXF->setAttribute('Cut', 'Design_CO1');
            $importGeoFromDXF->setAttribute('Crease', 'Design_CO2');
            $importGeoFromDXF->setAttribute('Perforation', 'Design_CO3');
            $importGeoFromDXF->setAttribute('ContentOutline', 'Design_CO0');
        }


        $unboundComponent->appendChild($importGeoFromDXF);
        return $unboundComponent;
    }

    function flow($dom, $outputfolder, $parameter, $project_calculation)
    {
        $flow = $dom->createElement('Flow');
        $flow->setAttribute('Name', 'PK_Planning');
        $flow->setAttribute('InFolder', "");
        $flow->setAttribute('OutFolder', "");
        $flow->setAttribute('AutoStart', "true");
        $flow->setAttribute('AllowAutoPurge', "false");
        $flow->setAttribute('AutoStart', "true");
        $pipe = $dom->createElement('Pipe');
        $importPPXMLAction = $dom->createElement('ImportPPXMLAction');
        $importPPXMLAction->setAttribute('RunEmbeddedFlow', 'false');
        $pipe->appendChild($importPPXMLAction);
        $addComponentsToPlanAction = $dom->createElement('AddComponentsToPlanAction');
        $addComponentsToPlanAction->setAttribute('PlanNameTemplate', 'Plan {id}');
        $addComponentsToPlanAction->setAttribute('MustCreatePlan', 'true');
        $addComponentsToPlanAction->setAttribute('AddAllComponents', 'true');
        $pipe->appendChild($addComponentsToPlanAction);

        $autoPlanJobsAction = $dom->createElement('AutoPlanJobsAction');
        $autoPlanJobsAction->setAttribute('DoAllPlans', 'true');
        $autoPlanJobsAction->setAttribute('PlanAllJobs', 'true');
        $autoPlanJobsAction->setAttribute('FailIfSomeJobsAreNotPlaced', 'true');
        $autoPlanJobsAction->setAttribute('PushAndPop', 'true');
            $autoPlanJobsAction->setAttribute('PushAndPopTimeOut', '60');
       $autoPlanJobsAction->setAttribute('Algo', 'Irregular');

        $autoSettings = $dom->createElement('AutoSettings');
        $autoSettings->setAttribute('AddMarks', 'true');
        $autoSettings->setAttribute('AllowMultipassPrinting', 'true');
        $autoSettings->setAttribute('AllowPreTrimmingToFit', 'true');
        $autoSettings->setAttribute('ApplyStandardsAutomatically', 'true');
        $autoSettings->setAttribute('BridgeGap', '4');
        $autoSettings->setAttribute('CommonlineWherePossible', 'true');
        $autoSettings->setAttribute('CreateNewCombinationsOfColorsAndCoatings', 'true');
        $autoSettings->setAttribute('EnsureLongGrain', 'false');
        $autoSettings->setAttribute('EnsureShortGrain', 'false');
        $autoSettings->setAttribute('GripperOverride', '-1');
        $autoSettings->setAttribute('GroupGap', '0');
        $autoSettings->setAttribute('IsolateGroups', 'false');
        $autoSettings->setAttribute('OneGroupPerStrip', 'false');
        $autoSettings->setAttribute('IsolateGroups_AcrossLayouts', 'true');
        $autoSettings->setAttribute('Workstyles', 'SheetWise,WorkTurn,WorkTumble,Simplex');
        $autoSettings->setAttribute('DoNotConsiderPressMargins', 'false');
        $autoSettings->setAttribute('IgnoreNoPrintMargins', 'false');
        $autoSettings->setAttribute('IgnoreNoPrintStripsOfPress', 'true');
        $autoSettings->setAttribute('DoNotConsiderDerivedSheetSizes', 'true');
        $autoSettings->setAttribute('EnsureInlineCoating', 'false');
        $autoSettings->setAttribute('OnlyVerticalStacking', 'false');
        $autoSettings->setAttribute('OnlyStandardInterlocking', 'false');
        $autoSettings->setAttribute('OnlyOneJobPerColumn', 'false');
        $autoSettings->setAttribute('OnlyOneJobPerDie', 'false');
        $autoSettings->setAttribute('NoJobOverruns', 'false');
        $autoSettings->setAttribute('AllowStepAndRepeatOfDie', 'false');
        $autoSettings->setAttribute('IgnoreGuillotineCost', 'false');
        $autoSettings->setAttribute('AutoTrimSheet', 'false');
        $autoSettings->setAttribute('AutoTrimmingMinLength', '5');
        $autoSettings->setAttribute('DisableAnySheetSize', 'true');
        $autoSettings->setAttribute('IgnoreMill', 'true');
        $autoSettings->setAttribute('DockItemsToLeft', 'false');
        $autoSettings->setAttribute('DockItemsToRight', 'false');
        $autoSettings->setAttribute('EnsureStockSufficiency', 'false');
        $autoSettings->setAttribute('RetainHorizontalAlignmentFromComponent', 'false');
        $autoSettings->setAttribute('OffsetJobsToAlignOuterCutEdges', 'false');
        $autoSettings->setAttribute('IncludePureNesting', 'true');
        $autoSettings->setAttribute('ContinuousReel', 'false');
        $autoSettings->setAttribute('OnlyOneColumnPerJob', 'false');
        $autoSettings->setAttribute('DontSplitJobsBetweenZones', 'false');
        $autoSettings->setAttribute('GangingRigour', '4');

        $machines = $dom->createElement('Machines');
        $autoSettings->appendChild($machines);
        $presses = $dom->createElement('Presses');
        $machines->appendChild($presses);
        $press = $dom->createElement('Press', $parameter['machine']);
        $presses->appendChild($press);
        $dieCutting = $dom->createElement('DieCutting');
        $machines->appendChild($dieCutting);
        $dieCutting->appendChild($dom->createElement('Mac', $parameter['die_cutting']));
        $dieMaking = $dom->createElement('DieMaking');
        $machines->appendChild($dieMaking);
        $dieMaking->appendChild($dom->createElement('Mac', $parameter['die_making']));
        $autoSettings->appendChild($dom->createElement('GridDefinitions'));

        if ($project_calculation->machine_id == 23 || $project_calculation->machine_id == 18) {

            $reelmaking = $dom->createElement('ReelSheeting');
            $machines->appendChild($reelmaking);

            $reelmaking->appendChild($dom->createElement('Mac', 'Reel Sheeting Machine'));

            // Sheets node
            $sheets = $dom->createElement('Sheets');

            $sheetData = [
                ['Width' => 370, 'Height' => 520, 'IsVerticalGrain' => "true"],
                ['Width' => 600, 'Height' => 750, 'IsVerticalGrain' => "true"],
                ['Width' => 720, 'Height' => 1020, 'IsVerticalGrain' => "true"],
            ];

            foreach ($sheetData as $data) {
                $sheet = $dom->createElement('Sheet');
                $sheet->setAttribute('Width', $data['Width']);
                $sheet->setAttribute('Height', $data['Height']);
                $sheet->setAttribute('IsVerticalGrain', $data['IsVerticalGrain']);
                $sheets->appendChild($sheet);
            }

            $autoSettings->appendChild($sheets); // Append once only

            // Rolls node
            $rolls = $dom->createElement('Rolls');
            $autoSettings->appendChild($rolls);
        }


        $autoPlanJobsAction->appendChild($autoSettings);
        $pipe->appendChild($autoPlanJobsAction);
        $exportPNGAction = $dom->createElement('ExportPNGAction');
        $exportPNGAction->setAttribute('RootFolder', $outputfolder);
        $exportPNGAction->setAttribute('SubFolderExp', '<<Product.ID>>');
        $exportPNGAction->setAttribute('FileNameExp', '<<Product.ID>>_Form_<<Layout number>>');
        $pipe->appendChild($exportPNGAction);

        $exportPlanXMLAction = $dom->createElement('ExportPlanXMLAction');
        $exportPlanXMLAction->setAttribute('ForFirstPlan', 'true');
        $exportPlanXMLAction->setAttribute('ForPlanWithName', 'false');
        $exportPlanXMLAction->setAttribute('PlanNameExp', '');

        $outFileNameSettings = $dom->createElement('OutFileNameSettings');
        $outFileNameSettings->setAttribute('FileNameTemplate', '{id}');
        $outFileNameSettings->setAttribute('SpecialOutputFolder', $outputfolder);
        $outFileNameSettings->setAttribute('SaveToSpecialOutputFolder', 'true');
        $outFileNameSettings->setAttribute('CreateSubDirectory', 'true');

        $exportPlanXMLAction->appendChild($outFileNameSettings);
        $pipe->appendChild($exportPlanXMLAction);

//        $savePlanReportAction = $dom->createElement('SavePlanReportAction');
//        $savePlanReportAction->setAttribute('FirstPlan', 'true');
//        $savePlanReportAction->setAttribute('PlanWithName', 'false');
//        $savePlanReportAction->setAttribute('PlanNameExp', '');
//        $savePlanReportAction->setAttribute('ReportStyleName', '');
//        $savePlanReportAction->setAttribute('PageWidth', '210');
//        $savePlanReportAction->setAttribute('PageHeight', '297');
//        $savePlanReportAction->setAttribute('HorizontalMargins', '5');
//        $savePlanReportAction->setAttribute('VerticalMargins', '5');
//        $savePlanReportAction->setAttribute('AsXPS', 'false');

//        $outFileNameSettings = $dom->createElement('OutFileNameSettings');
//        $outFileNameSettings->setAttribute('FileNameTemplate', '{id}');
//        $outFileNameSettings->setAttribute('SpecialOutputFolder', $outputfolder);
//        $outFileNameSettings->setAttribute('SaveToSpecialOutputFolder', 'true');
//        $outFileNameSettings->setAttribute('CreateSubDirectory', 'true');

//        $savePlanReportAction->appendChild($outFileNameSettings);
//        $pipe->appendChild($savePlanReportAction);
//        $saveProductAction = $dom->createElement('SaveProductAction');
//        $saveProductAction->setAttribute('CopyPDF', 'true');
//        $saveProductAction->setAttribute('DeletePDFAtOriginalLocation', 'false');

        /*   $exportDieAction = $dom->createElement('ExportDieAction');
           $pipe->appendChild($exportDieAction);

           // Set the attributes for the 'ExportDieAction' element
           $exportDieAction->setAttribute('SettingName', '');
           $exportDieAction->setAttribute('RootFolder', $outputfolder);
           $exportDieAction->setAttribute('SubFolderExp', '<<Product.ID>>');
           $exportDieAction->setAttribute('FileNameExp', '<<Product.ID>>_Form_<<Layout number>>_Die');
           $exportDieAction->setAttribute('SkipRectangularLayouts', 'true');
           $exportDieAction->setAttribute('MatchPlanName', '.*');
           $exportDieAction->setAttribute('Format', 'CF2');*/

//        $outFileNameSettings = $dom->createElement('OutFileNameSettings');
//        $outFileNameSettings->setAttribute('FileNameTemplate', '{id}');
//        $outFileNameSettings->setAttribute('SpecialOutputFolder', $outputfolder);
//        $outFileNameSettings->setAttribute('SaveToSpecialOutputFolder', 'true');
//        $outFileNameSettings->setAttribute('CreateSubDirectory', 'true');

//        $saveProductAction->appendChild($outFileNameSettings);
//        $pipe->appendChild($saveProductAction);

        $flow->appendChild($pipe);
        return $flow;
    }


    public function check($query_id, $detailid)
    {
        $gang = 0;
        $query_detail = UsCustomerOrderLatestDetails::where('us_customer_order_id', $query_id)->where('id', '!=', $detailid)->get();
        foreach ($query_detail as $dt) {
            $check = UsCustomerOrderLatestDetails::where('id', $detailid)->first();
            if ($check->board_id == $dt->board_id) {
                $gang = 1;
            } else {
                return 0;
            }
            $array1 = $check->all_finishing->pluck('finishing_id')->toArray();
            $array2 = $dt->all_finishing->pluck('finishing_id')->toArray();
            sort($array1);
            sort($array2);
            if ($array1 === $array2) {
                $gang = 1;
            } else {
                return 0;
            }
        }

        return $gang;
    }


    public function group_wise($detail)
    {
        $groupname = "G";
        $detail2 = $detail;
        $x = 1;
        $newarrayforgroup = [];
        foreach ($detail as $key => $dt) {
            if ($key == 0) {
                $dt->groupcheck = "G" . $x;
                $x++;
                array_push($newarrayforgroup, $dt);

            } else {
                $dublicate = 0;
                foreach ($newarrayforgroup as $newarraykey => $check) {
                    if ($check->board_id == $dt->board_id) {
                        $gang1 = 1;
                    } else {
                        $gang1 = 0;
                    }

                    $finishes = [25, 27, 99];

                    $dtSelected    = $dt->all_finishing->whereIn('finishing_id', $finishes)->first();
                    $checkSelected = $check->all_finishing->whereIn('finishing_id', $finishes)->first();

                    $gang4 = (
                        (!$dtSelected && !$checkSelected) ||
                        ($dtSelected && $checkSelected && $dtSelected->finishing_id === $checkSelected->finishing_id)
                    ) ? 1 : 0;//                    $array1 = $check->all_finishing->pluck('finishing_id')->toArray();
//                    $array2 = $dt->all_finishing->pluck('finishing_id')->toArray();
//                    sort($array1);
//                    sort($array2);
////                dd($array1,$array2);
//                    if ($array1 === $array2) {
//                        $gang2 = 1;
////                    dd($gang2);
//                    } else {
//                        $gang2 = 0;
//                    }
                    if ($check->no_of_color == $dt->no_of_color) {
                        $gang3 = 1;
                    } else {
                        $gang3 = 0;
                    }


                    if ($gang1 == 1 && $gang3 == 1 && $gang4==1) {
                        $newarraykey += 1;
                        $dublicate = $newarraykey;
//                    dd($dublicate);
                        break;
                    } else {

                    }
                }
                if ($dublicate == 0) {
                    $dt->groupcheck = "G" . $x;
                    $x++;
                    array_push($newarrayforgroup, $dt);
                } else {
                    $dt->groupcheck = $newarrayforgroup[$newarraykey - 1]->groupcheck;
                    array_push($newarrayforgroup, $dt);

                }
            }
        }
//ddWithUserId(54,$detail);

    }

    public function removeValueFromArray($array, $value)
    {
        while (($key = array_search($value, $array)) !== false) {
            unset($array[$key]);
        }
        return array_values($array); // Reindex the array
    }

    public function assign_machine($detail)
    {
        foreach ($detail as $dt) {
            $machineused = [];
            $x = 0;
            $usedfinish = $dt->all_finishing->pluck('finishing_id')->toArray();
            $usedfinish = $this->removeValueFromArray($usedfinish, 102);
            $usedfinish = $this->removeValueFromArray($usedfinish, 103);
            $usedfinish = $this->removeValueFromArray($usedfinish, 104);
            $usedfinish = $this->removeValueFromArray($usedfinish, 105);

            $usedboard = $dt->board_id;
            $machines = XmlMachine::where('file_type', 2)->where('status', 1)->get();
            foreach ($machines as $machine) {
                $finish = $machine->location->location_wise_finishing->pluck('finishing_id')->toArray();
                $all_in_machine = true;
                foreach ($usedfinish as $value) {
                    if (!in_array($value, $finish)) {
                        // if ($dt->id == 11034) {
                            // ddWithUserId(43, "here", $finish, $value);
                        // }
                        $all_in_machine = false;
                        break;
                    }
                }
                $checkboard = $machine->location->location_wise_material->where('material_id', $usedboard)->first();

                if (!$checkboard) {
                    $all_in_machine = false;
                }

                if (in_array('22', $usedfinish)) {

                    if ($machine->max_color >= $dt->no_of_color) {

                    } else {
                        $all_in_machine = false;
                    }

                }

                if (in_array('23', $usedfinish)) {
                    if ($machine->max_color >= $dt->no_of_color) {

                    } else {
                        $all_in_machine = false;
                    }
                }
//dd($dt->die_length, $dt->die_width,$machine->length,$machine->width);
                if ($dt->die_length <= $machine->length && $dt->die_width <= $machine->width) {

                } elseif ($dt->die_width <= $machine->length && $dt->die_length <= $machine->width) {

                } else {
                    $all_in_machine = false;
                }

                if ($machine->id == 23 && in_array(28, $usedfinish)) {
                    $all_in_machine = false;
                }
                if ($machine->id == 18 && !in_array(28, $usedfinish)) {
                    $all_in_machine = false;
                }


                if ($all_in_machine) {

                    $machineused[$x] = $machine->name;
                    $x++;
                }


            }
            $dt->machineused = json_encode($machineused);
            $dt->save();
        }


    }

    public function deleteplan($id)
    {
        $xmlproject = ProjectCalculation::where('query_id', $id)->delete();
        $xmlproject = XmlPlacedObject::where('ProductID', $id)->delete();
        $xmlproject = XmlLayout::where('query_id', $id)->delete();
    }
    public function checkMold($details)
    {
        $moldcheck = 1;

        foreach ($details as $detail) {
            if ($detail->image == 166) {
            }else{
                $moldcheck = 0;
                break;
            }

        }

        return $moldcheck;
    }


}

if (!function_exists(__NAMESPACE__ . '\\curl_get2')) {
    function curl_get2($dt)
    {
        $dynamicurl = check_ip();
        $dynamicurl = check_ip();

        $url = $dynamicurl . '/dynamic_xml/create_file.php?name='
            . urlencode($dt->xml_file_name)
            . '&timezone=' . urlencode($dt->timezone);

        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);   // response receive karega
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);     // 10 sec connection wait
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);            // 60 sec total wait
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HEADER, false);

        $response = curl_exec($ch);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            dd('cURL Error: ' . $error);
        }

        curl_close($ch);
    }
}


?>
