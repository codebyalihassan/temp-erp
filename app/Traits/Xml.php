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

trait Xml
{
    // Imp PushAndPopTimeOut (seconds) used by every plan in this trait. Change it only here.
    protected $pushAndPopTimeOut = 150;

//    function createXML($data, $components, $tier)
    function createXML($id)
    {
        $query_number = $id;
        $query = UsCustomerOrderLastest::find($id);
        if (!$query) {
            return;
        }
        // Folding carton already in Quote Created or Estimate: rebuild ColorWing only.
        // project_calculations is the only table written. Layouts, placed objects,
        // order details, and the query status stay as they are.
        $colorwingOnly = $this->foldingQuoteColorwingOnly($query);
        $xmlproject = ProjectCalculation::where('query_id', $id)
            ->when($colorwingOnly, function ($plan) {
                $plan->where('machine_id', '29');
            })
            ->first();
        if (@$xmlproject->created_at && $xmlproject->created_at->diffInMinutes(now()) < 2) {
            return; // yahin se function exit
        }

        if ($colorwingOnly) {
            ProjectCalculation::where('query_id', $id)->where('machine_id', '29')->delete();
        } else {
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
        }

        $detail = $query->order_Detail;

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
        // Developer role runs the full plan (gang + individual, every machine, T1–T3).
        // Set true only to test ColorWing (machine 29) T1 individual by itself.
        $developerSingleJob = false;
        $isDeveloperRun = $developerSingleJob && checkUserRoles('developer');
        if ($isDeveloperRun) {
            $xmlplan = [['group' => 1, 'gang' => 1]];
        }
        try {
            // Marker of the running code version: if this line is missing in laravel.log the server
            // still runs an older Xml.php (opcache or a queue worker that was not restarted).
            \Illuminate\Support\Facades\Log::info('createXML code v3', [
                'query' => $id,
                'developer_run' => $isDeveloperRun,
                'colorwing_only' => $colorwingOnly,
                'plans' => count($xmlplan),
                'user' => optional(Auth::user())->id,
            ]);
        } catch (\Throwable $e) {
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
                if ($isDeveloperRun && (int) $machine->id !== 29) {
                    continue;
                }
                if ($colorwingOnly && (int) $machine->id !== 29) {
                    continue;
                }
                // Machine 29 (ColorWing): individual plan only.
                if ((int) $machine->id === 29 && (int) $single_plan['group'] === 0) {
                    continue;
                }
                $machine_name = $machine->name . "_" . $machine->color;
                if ($single_plan['group'] == 1) {
                    $machine_name = $machine_name . "_individual";
                } elseif ($single_plan['group'] == 0) {
                    $machine_name = $machine_name . "_gang";
                }


                if ($query->order_Detail->count() > 1 || $single_plan['group'] == 1) {
                    // ColorWing (machine 29) uses T1–T3, same as the other machines.
                    // Developer-only test run stays T1.
                    $maxTier = $isDeveloperRun ? 1 : 3;
                    for ($tier = 1; $tier <= $maxTier; $tier++) {
                        $tiername = "T" . $tier;
                        $xmlFileName = $id . "_" . $tiername . "_" . $machine_name;
                        $parameter['gang'] = $single_plan['gang'];
                        $parameter['group'] = $single_plan['group'];
                        $parameter['machine'] = $machine->machine_inflow_name;
                        $parameter['machine_name'] = $machine->name;
                        $parameter['die_cutting'] = $machine->die_cutting;
                        $parameter['die_making'] = $machine->die_making;
                        $parameter['material'] = $machine->material;
                        $parameter['timezone'] = $timestamp;
                        $parameter['query_number'] = $query_number;
                        unset($parameter['m29_detail_id']);
                        $check = 0;
                        $machineDetails = [];
                        foreach ($query->order_Detail as $detail) {
                            // Plastic Mold is not processed on machine 29: leave it out of the
                            // machine 29 plan so the other projects of the query are still planned.
                            if ((int) $machine->id === 29 && $this->isPlasticMoldDetail($detail)) {
                                continue;
                            }
                            if (in_array($machine->name, json_decode($detail->machineused ?: '[]') ?: [])) {
                                $check = 1;
                                $machineDetails[] = $detail;
                            } else {
                                $check = 0;
                                break;
                            }
                        }
                        if ($check == 1 && $machineDetails !== []) {
                            // Machine 29: one Imp XML per order project, then combine their layouts
                            // into one parent plan when every child has finished (see XmlOutputs).
                            $splitMachine29 = ((int) $machine->id === 29 && count($machineDetails) > 1);
                            if ($splitMachine29) {
                                $parent = new ProjectCalculation();
                                $parent->query_id = $id;
                                $parent->xml_name = $xmlFileName;
                                $parent->machine_id = $machine->id;
                                $parent->tier = $tier;
                                $parent->xml_file_name = $xmlFileName . "_" . $timestamp;
                                $parent->timezone = $timestamp;
                                $parent->plan_method = $machine_name;
                                // 290 = combined parent waiting for per-project Imp children
                                $parent->processing_type = 290;
                                $parent->status = 3;
                                $parent->active = 0;
                                $parent->save();
                                foreach ($machineDetails as $detailRow) {
                                    // One Imp XML per project (33644 / 33645 / 33646) — not per SKU.
                                    $childName = $id . "_" . $tiername . "_" . $detailRow->order_no . "_D" . $detailRow->id . "_" . $machine_name;
                                    $childParameter = $parameter;
                                    $childParameter['m29_detail_id'] = (int) $detailRow->id;
                                    unset($childParameter['m29_sku_number']);
                                    $childParameter['xml_file_name'] = $childName . "_" . $timestamp;
                                    $child = new ProjectCalculation();
                                    $child->query_id = $id;
                                    $child->xml_name = $childName;
                                    $child->machine_id = $machine->id;
                                    $child->tier = $tier;
                                    $child->xml_file_name = $childParameter['xml_file_name'];
                                    $child->timezone = $timestamp;
                                    $child->plan_method = $machine_name;
                                    // 291 = Imp child; combined into parent 290 when all finish.
                                    $child->processing_type = 291;
                                    $mainprocess = XmlAlgorithm::where('default_machine', $machine->id)->first();
                                    if (!$mainprocess) {
                                        $child->status = 3;
                                        $child->active = 0;
                                    } else {
                                        // T1, T2 and T3 go to Imp together.
                                        $child->status = 0;
                                        $child->active = 1;
                                    }
                                    $child->save();
                                    $this->create_xm_file($childName, $query, $tiername, $outputfolder, $childParameter, $tier, $child);
                                }
                            } else {
                                $parameter['xml_file_name'] = $xmlFileName . "_" . $timestamp;
                                $project_calculation = new ProjectCalculation();
                                $project_calculation->query_id = $id;
                                $project_calculation->xml_name = $xmlFileName;
                                $project_calculation->machine_id = $machine->id;
                                $project_calculation->tier = $tier;
                                $project_calculation->xml_file_name = $parameter['xml_file_name'];
                                $project_calculation->timezone = $parameter['timezone'];
                                $project_calculation->plan_method = $machine_name;
                                $project_calculation->processing_type = 1;
                                $mainprocess = XmlAlgorithm::where('default_machine', $machine->id)->first();
                                if (!$mainprocess) {
                                    $project_calculation->status = 3;
                                    $project_calculation->active = 0;
                                } elseif ((int) $machine->id === 29) {
                                    // T1, T2 and T3 go to Imp together.
                                    $project_calculation->status = 0;
                                    $project_calculation->active = 1;
                                }

                                $project_calculation->save();
                                $this->create_xm_file($xmlFileName, $query, $tiername, $outputfolder, $parameter, $tier, $project_calculation);
                            }
                        }
                    }
                }
            }
        }
        if (!$colorwingOnly) {
            $checkstatus3 = ProjectCalculation::where('status', 3)->where('query_id', $id)->count();
            $checkstatusall = ProjectCalculation::where('query_id', $id)->count();
            if ($checkstatusall == $checkstatus3) {
                $checkstatus = ProjectCalculation::where('status', 3)->where('tier', 1)->where('query_id', $id)->get();
                foreach ($checkstatus as $dt) {
                    // Machine 29 combined parent (290) waits for its per-project children; do not send it.
                    if ((int) $dt->processing_type === 290) {
                        continue;
                    }
                    $dt->status = 0;
                    $dt->active = 1;
                    $dt->save();
                    $this->curl_get2($dt);
                }
            }
        }
        return "Succesfully Create File";
    }

    public function create_xm_file($name, $query, $tiername, $outputfolder, $parameter, $tier, $project_calculation)
    {
        $productxml = $this->createProduct($query, $tiername, $outputfolder, $parameter, $name, $tier, $project_calculation);
        // ddWithUserId(43,$productxml, auth()->user()->id);
        $xml = new SimpleXMLElement($productxml);
        $prettyXml = $xml->asXML();
        $xmlFilePath = $parameter['xml_file_name'];
        // $directoty = "xml/" . $parameter['query_number'] . "/";
            $directoty = storage_path("app/public/xml/" . $parameter['query_number'] . "/");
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
            if(auth()->user()->id==54){
                $url = $dynamicurl . '/dynamic_xml/create_file2.php?name='
                    . urlencode($parameter['xml_file_name'])
                    . '&timezone=' . urlencode($parameter['timezone']);
            }else{
                $url = $dynamicurl . '/dynamic_xml/create_file2.php?name='
                    . urlencode($parameter['xml_file_name'])
                    . '&timezone=' . urlencode($parameter['timezone']);
            }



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
        // Machine 29 per-project Imp XML: only the chosen order_Detail goes into this file.
        if (!empty($parameter['m29_detail_id'])) {
            $detail = $detail->where('id', (int) $parameter['m29_detail_id'])->values();
        }
        if ((int) $project_calculation->machine_id === 29) {
            $parameter['m29_turn'] = false;
            $parameter['m29_hang_tab'] = false;
            $parameter['m29_blister_double_tape'] = false;
            $parameter['m29_one'] = 'along';
            $parameter['m29_dies'] = [];
            $hasNormal = false;
            foreach ($detail as $row) {
                // Plastic Mold is never part of a machine 29 plan.
                if ($this->isPlasticMoldDetail($row)) {
                    continue;
                }
                [$across, $along] = $this->machine29Sides($row);
                $isHang = (int) ($row->image ?? 0) === 47;
                if ($isHang) {
                    $parameter['m29_hang_tab'] = true;
                    if ($this->machine29BlisterDoubleTape($row)) {
                        $parameter['m29_blister_double_tape'] = true;
                    }
                } else {
                    $hasNormal = true;
                }
                // Blister and display use the same strip: size it from the real DXF outline,
                // not the ERP die size. A wrong ERP size made the sheet too tall, so Imp stacked
                // 2 rows. With the DXF size the strip height is one die row.
                $dxfPath = $this->machine29ResolveDxf($row);
                $bounds = $this->machine29DxfBounds($dxfPath);
                if ($bounds !== null) {
                    $across = $bounds['across'];
                    $along = $bounds['along'];
                }
                if ($isHang) {
                    $parameter['m29_hang_across'] = $across;
                    $parameter['m29_hang_along'] = $along;
                    $parameter['m29_dxf_path'] = $dxfPath;
                    if ($bounds !== null) {
                        $parameter['m29_dxf_bounds'] = $bounds;
                    }
                }
                try {
                    \Illuminate\Support\Facades\Log::info('machine29 display die size', [
                        'xml' => $parameter['xml_file_name'] ?? null,
                        'detail_id' => $row->id ?? null,
                        'hang_tab' => $isHang,
                        'dxf_path' => $dxfPath,
                        'dxf_bounds' => $bounds,
                        'used_across' => $across,
                        'used_along' => $along,
                    ]);
                } catch (\Throwable $e) {
                }
                if ($across <= 0 || $along <= 0) {
                    continue;
                }
                // Include hang-tab dies too. A blister-only Imp XML must size cutoff/rolls from
                // these dies; skipping them left m29_dies empty and Imp returned ElementsNotFound.
                $parameter['m29_dies'][] = ['across' => $across, 'along' => $along];
            }
            // Per-project XMLs are never mixed: blister alone or display alone. A full mixed query
            // is planned as separate Imp jobs and combined after Imp responds.
            $parameter['m29_mixed'] = $hasNormal && $parameter['m29_hang_tab'];
            if ($parameter['m29_dies'] !== []) {
                $choice = $this->machine29OneStrip($parameter['m29_dies']);
                // Display rule for blister and display: die stays as drawn. Sheet height is the
                // longest DXF side + 10%. Grain Either (set on the component) may still turn it.
                $parameter['m29_turn'] = false;
                $parameter['m29_one'] = $choice['one'];
            }
            // Group names of the hang tab and of the normal carton projects (suffix _H / _N), so a
            // mixed query can add them to the plan in two steps. Same group rule as unBoundComponent.
            $parameter['m29_hang_groups'] = [];
            $parameter['m29_normal_groups'] = [];
            if ($parameter['m29_mixed']) {
                foreach ($detail as $row) {
                    if (!in_array($parameter['machine_name'], json_decode($row->machineused))) {
                        continue;
                    }
                    $isHang = (int) ($row->image ?? 0) === 47;
                    $groupName = $this->machine29GroupName($row, $parameter, $isHang);
                    $key = $isHang ? 'm29_hang_groups' : 'm29_normal_groups';
                    if (!in_array($groupName, $parameter[$key], true)) {
                        $parameter[$key][] = $groupName;
                    }
                }
            }
            if ($parameter['m29_hang_tab']) {
                $hang = $this->machine29HangChoice(
                    (float) ($parameter['m29_hang_across'] ?? 0),
                    (float) ($parameter['m29_hang_along'] ?? 0)
                );
                $parameter['m29_hang_turn'] = $hang['turn'];
                $parameter['m29_hang_webs'] = $hang['webs'];
                $parameter['m29_hang_height'] = $hang['height'];
                $parameter['m29_hang_placed_w'] = $hang['placed_w'];
                $parameter['m29_hang_placed_h'] = $hang['placed_h'];
            }
        }


        foreach ($detail as $single_detail) {
            // Machine 29: never put Plastic Mold in the Imp XML / plan.
            if ((int) ($project_calculation->machine_id ?? 0) === 29 && $this->isPlasticMoldDetail($single_detail)) {
                continue;
            }
            if (in_array($parameter['machine_name'], json_decode($single_detail->machineused ?: '[]') ?: [])) {
//dd($single_detail->sku_all);
                $sku_name = $single_detail->sku_all;
                $sku_number = 0;
                $sku_count = 0;
                foreach ($sku_name as $key => $single_sku) {
                    $parameter['single_sku'] = $single_sku->id;
                    $sku_count++;
                    $sku_number = $sku_number + 1;
                    // Blister per-SKU Imp XML: only this SKU index goes into the product.
                    if (!empty($parameter['m29_sku_number']) && (int) $parameter['m29_sku_number'] !== (int) $sku_number) {
                        continue;
                    }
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
                    // Machine 29 blister uses the same one-strip component as display: one job per SKU.
                    $unboundComponent = $this->unboundComponent(
                        $dom,
                        $single_detail,
                        $sku_number,
                        $tiername,
                        $parameter,
                        $unboundComponentnumber,
                        $tier,
                        $dxf_file,
                        $project_calculation,
                        "m1"
                    );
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
        $unplacedCount = $product->getElementsByTagName('UnboundComponent')->length;
        $flow = $this->flow($dom, $outputfolder, $parameter, $project_calculation, $unplacedCount);
        $product->appendChild($flow);
        $dom->appendChild($product);
        return $dom->saveXML();

    }


    // Two stage planning (hang tab first, then normal carton, in one plan) made Imp export a plan
    // with no layouts twice, so it stays OFF until Imp's own error message is known.
    // Return true to try it again. It also switches the _H / _N group suffix on.
    private function machine29TwoStageOn(): bool
    {
        return false;
    }

    // Group of a component. Individual files group by order, gang files by groupcheck.
    // Mixed machine 29 queries get a suffix: _H for the hang tab, _N for the normal carton.
    private function machine29GroupName($row, array $parameter, bool $isHang): string
    {
        $group = ((int) ($parameter['group'] ?? 0) === 1) ? $row->order_no : $row->groupcheck;
        return $group . ($isHang ? '_H' : '_N');
    }

    private function machine29Sides($row): array
    {
        $across = (float) ($row->die_width ?? 0);
        if ($across <= 0) {
            $across = (float) ($row->width ?? 0);
        }
        $along = (float) ($row->die_length ?? 0);
        if ($along <= 0) {
            $along = (float) ($row->lenght ?? 0);
        }
        return [$across, $along];
    }

    /**
     * Same DXF path Imp import uses (firebase vs local), plus common public/storage roots.
     */
    private function machine29ResolveDxf($row): ?string
    {
        $firebase = null;
        try {
            $firebase = \App\ProcessingVersion::where('active', 1)->value('type') === 'firebase';
        } catch (\Throwable $e) {
            $firebase = false;
        }
        $candidates = $firebase
            ? [$row->dfx_firebase_file ?? null, $row->dxf_file_path ?? null]
            : [$row->dxf_file_path ?? null, $row->dfx_firebase_file ?? null];
        foreach ($candidates as $p) {
            if (!is_string($p) || trim($p) === '') {
                continue;
            }
            $p = trim($p);
            if (preg_match('#^https?://#i', $p)) {
                return $p;
            }
            if (is_file($p)) {
                return $p;
            }
            foreach ([
                public_path($p),
                public_path(ltrim($p, '/\\')),
                storage_path('app/' . ltrim($p, '/\\')),
                storage_path('app/public/' . ltrim($p, '/\\')),
                base_path(ltrim($p, '/\\')),
            ] as $try) {
                if (is_string($try) && is_file($try)) {
                    return $try;
                }
            }
        }
        return null;
    }

    /**
     * DXF cut outline size (mm). v16 log: dxf_bounds=null kept ERP 105×265 → sheet 538×224
     * which still tiled Grid 1×2 into 5 along.
     *
     * @return array{across: float, along: float}|null
     */
    private function machine29DxfBounds(?string $dxfFile): ?array
    {
        if ($dxfFile === null || $dxfFile === '') {
            return null;
        }
        // Preferred: same dimension API used elsewhere in ERP for DXF size.
        if (preg_match('#^https?://#i', $dxfFile)) {
            try {
                $json = \Illuminate\Support\Facades\Http::timeout(15)
                    ->get('https://dxf-api2.vercel.app/api/dxf-dimensions', ['dxfFileUrl' => $dxfFile])
                    ->json();
                if (is_array($json) && !empty($json['width']) && !empty($json['length'])) {
                    $w = (float) $json['width'];
                    $h = (float) $json['length'];
                    if ($w > 1 && $h > 1) {
                        return ['across' => $w, 'along' => $h];
                    }
                }
            } catch (\Throwable $e) {
            }
        }
        $body = null;
        if (is_file($dxfFile)) {
            $body = @file_get_contents($dxfFile);
        } elseif (preg_match('#^https?://#i', $dxfFile)) {
            try {
                $body = \Illuminate\Support\Facades\Http::timeout(15)->get($dxfFile)->body();
            } catch (\Throwable $e) {
                $body = null;
            }
        }
        if (!is_string($body) || $body === '') {
            return null;
        }
        if (preg_match('/\$EXTMIN\s*[\r\n]+\s*10\s*[\r\n]+\s*([-+eE0-9.]+)\s*[\r\n]+\s*20\s*[\r\n]+\s*([-+eE0-9.]+)/', $body, $min)
            && preg_match('/\$EXTMAX\s*[\r\n]+\s*10\s*[\r\n]+\s*([-+eE0-9.]+)\s*[\r\n]+\s*20\s*[\r\n]+\s*([-+eE0-9.]+)/', $body, $max)) {
            $w = abs((float) $max[1] - (float) $min[1]);
            $h = abs((float) $max[2] - (float) $min[2]);
            if ($w > 1 && $h > 1) {
                return ['across' => $w, 'along' => $h];
            }
        }
        if (!preg_match_all('/\n\s*10\s*[\r\n]+\s*([-+eE0-9.]+)\s*[\r\n]+\s*20\s*[\r\n]+\s*([-+eE0-9.]+)/', "\n" . $body, $pts, PREG_SET_ORDER)) {
            return null;
        }
        $xs = [];
        $ys = [];
        foreach ($pts as $p) {
            $xs[] = (float) $p[1];
            $ys[] = (float) $p[2];
        }
        if ($xs === [] || $ys === []) {
            return null;
        }
        $w = max($xs) - min($xs);
        $h = max($ys) - min($ys);
        if ($w <= 1 || $h <= 1) {
            return null;
        }
        return ['across' => $w, 'along' => $h];
    }

    /**
     * One axis is 1-up. The other can repeat only while the sheet stays wider than it is tall.
     * A second row is blocked when the die's long side would push the height past the web.
     *
     * @param array<int, array{across: float, along: float}> $dies
     * @return array{turn: bool, one: string}
     */
    private function machine29OneStrip(array $dies): array
    {
        // Imp honors the roll Along limit but not an across limit, so the single strip is always along 1.
        // The die is turned so the strip height stays smaller than the web width.
        // The die goes with its long side along the reel. Then the cutoff cap (under 500 mm) holds
        // only one row, so along is 1. Several dies may sit across. Width stays above height.
        // If the long side is too long for the cap, fall back to the shorter row.
        $best = null;
        $fallback = null;
        foreach ([false, true] as $turn) {
            foreach ([500, 630, 710] as $web) {
                $row = $this->machine29Fit($dies, $turn, 'along', $web);
                if ($row === null) {
                    continue;
                }
                $height = (float) $row['height'];
                if ($fallback === null || $height < $fallback['height']) {
                    $fallback = ['turn' => $turn, 'height' => $height];
                }
                $extra = (int) min(70, max(30, floor($height / 2)));
                if ($height + $extra <= 499 && ($best === null || $height > $best['height'])) {
                    $best = ['turn' => $turn, 'height' => $height];
                }
                break;
            }
        }
        if ($best === null) {
            $best = $fallback;
        }
        if ($best === null) {
            return ['turn' => false, 'one' => 'along'];
        }
        return ['turn' => $best['turn'], 'one' => 'along'];
    }

    /**
     * Hang tab (product 47): along 1, across 2. Only webs where exactly 2 dies fit across are kept.
     *
     * @return array{turn: bool, webs: array<int, int>, height: float}
     */
    private function machine29SheetHeight(int $rowHeight, int $web): int
    {
        // Extra room for the press no-print strip (about 18 mm), marks and gripper.
        // It stays well below a second row, so along stays 1. Height stays under the width.
        $extra = (int) min(70, max(30, floor($rowHeight / 2)));
        return (int) min($rowHeight + $extra, $web - 1);
    }

    /**
     * Blister (product 47) with Double Tape (finish 46). That layout is 2 across and 4 ups.
     */
    private function machine29BlisterDoubleTape($row): bool
    {
        if ((int) ($row->image ?? 0) !== 47) {
            return false;
        }
        try {
            $finishes = $row->all_finishing;
        } catch (\Throwable $e) {
            return false;
        }
        foreach ($finishes ?? [] as $finish) {
            $id = (int) ($finish->finishing_id ?? 0);
            $name = (string) (optional($finish->finish_name)->name ?? '');
            if ($id === 46 || stripos($name, 'double tape') !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Machine 29 folding carton sheet catalog.
     * Every DXF gets three sheets: width 500, 630 and 710.
     * Display height = longest DXF side + 10%.
     * Blister height = shortest side, doubled, then + 10%. A 20 x 30 blister is 44.
     *   Straight tuck 193.65 x 178.164 -> 500 / 630 / 710 x 213.02
     *   Display box 570.59 x 305.966   -> 500 / 630 / 710 x 627.65
     *   Blister 20 x 30                 -> 500 / 630 / 710 x 44
     *
     * @param array<int, array{across: float, along: float}> $dies
     * @return array{cutoff: float, sheets: array<int, array{width: int, height: string}>}
     */
    private function machine29SheetCatalog(array $dies, bool $blister = false): array
    {
        // Widths are always 500, 630 and 710, same list for display and blister.
        // Display: longest side + 10%. Blister: shortest side x 2, then + 10%.
        // With several dies in one XML the biggest result decides.
        $cutoff = 0.0;
        foreach ($dies as $die) {
            $across = (float) $die['across'];
            $along = (float) $die['along'];
            if ($blister) {
                $short = min($across > 0 ? $across : $along, $along > 0 ? $along : $across);
                $cutoff = max($cutoff, $short * 2);
            } else {
                $cutoff = max($cutoff, $across, $along);
            }
        }
        $height = round($cutoff * 1.1, 2);
        if ($height <= 0) {
            return ['cutoff' => 0.0, 'sheets' => [['width' => 500, 'height' => '499'], ['width' => 630, 'height' => '629'], ['width' => 710, 'height' => '709']]];
        }
        $sheets = [];
        foreach ([500, 630, 710] as $web) {
            $sheets[] = ['width' => $web, 'height' => number_format($height, 2, '.', '')];
        }
        return ['cutoff' => $cutoff, 'sheets' => $sheets];
    }

    private function machine29HangChoice(float $across, float $along): array
    {
        $gap = 4.0;
        $best = null;
        foreach ([false, true] as $turn) {
            $placedW = $turn ? $along : $across;
            $placedH = $turn ? $across : $along;
            if ($placedW <= 0 || $placedH <= 0) {
                continue;
            }
            $exact = [];
            $atLeast = [];
            foreach ([500, 630, 710] as $web) {
                if ($placedH + $gap >= $web) {
                    continue;
                }
                $fit = (int) floor(($web + $gap) / ($placedW + $gap));
                if ($fit === 2) {
                    $exact[] = $web;
                } elseif ($fit > 2) {
                    $atLeast[] = $web;
                }
            }
            $webs = $exact !== [] ? $exact : $atLeast;
            if ($webs === []) {
                continue;
            }
            $score = ($exact !== [] ? 0 : 1) * 100000 + $placedH;
            if ($best === null || $score < $best['score']) {
                $best = [
                    'turn' => $turn,
                    'webs' => $webs,
                    'height' => $placedH + $gap,
                    'placed_w' => $placedW,
                    'placed_h' => $placedH,
                    'score' => $score,
                ];
            }
        }
        if ($best === null) {
            return [
                'turn' => false,
                'webs' => [710],
                'height' => max(0.0, $along) + $gap,
                'placed_w' => max(0.0, $across),
                'placed_h' => max(0.0, $along),
            ];
        }
        return [
            'turn' => $best['turn'],
            'webs' => $best['webs'],
            'height' => $best['height'],
            'placed_w' => $best['placed_w'],
            'placed_h' => $best['placed_h'],
        ];
    }

    /**
     * @param array<int, array{across: float, along: float}> $dies
     * @return array{fit: int, height: float}|null
     */
    private function machine29Fit(array $dies, bool $turn, string $oneUp, int $web): ?array
    {
        $gap = 4.0;
        $minFit = null;
        $height = 0.0;
        foreach ($dies as $die) {
            $placedW = $turn ? (float) $die['along'] : (float) $die['across'];
            $placedH = $turn ? (float) $die['across'] : (float) $die['along'];
            if ($placedW <= 0 || $placedH <= 0 || $placedW > $web) {
                return null;
            }
            if ($oneUp === 'along') {
                $rowH = $placedH + $gap;
                if ($rowH >= $web) {
                    return null;
                }
                $fit = (int) floor(($web + $gap) / ($placedW + $gap));
                $height = max($height, $rowH);
            } else {
                $step = $placedH + $gap;
                if ($step >= $web) {
                    return null;
                }
                $longStep = max($placedW, $placedH) + $gap;
                $fit = (int) floor(($web - 80) / $longStep);
                if ($fit < 1) {
                    $fit = 1;
                }
                $stackH = $fit * $step;
                if ($stackH >= $web) {
                    $fit = 1;
                    $stackH = $step;
                }
                $height = max($height, $stackH);
            }
            if ($fit < 1) {
                return null;
            }
            $minFit = $minFit === null ? $fit : min($minFit, $fit);
        }
        if ($minFit === null || $minFit < 1 || $height <= 0 || $height >= $web) {
            return null;
        }
        return ['fit' => $minFit, 'height' => $height];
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
        // Shared FileID (order_no + "key") for every machine, including machine 29 blister and display.
        // A unique FileID per SKU made display (33645, 2 SKUs) fail with "Some jobs were not placed".
        $unboundComponent->setAttribute("FileID", $product_unbound->order_no . "key");
        $unboundComponent->setAttribute("Name", $unboundComponentnumber);
//        dd($unboundComponentnumber);
        $sku_id = $parameter['single_sku'];
//        $unboundComponent->setAttribute("SectionLabel", $sku_id);
        $unboundComponent->setAttribute("DueDate", date('m-d-Y', strtotime($product_unbound->job_date)));
        // Same component grid as display. Machine 29 ups come from MaxUpsAlong and the sheet catalog.
        $unboundComponent->setAttribute("Columns", "148");
        $unboundComponent->setAttribute("Rows", "105");
        // Machine 29 (blister and display): no bleed, so no extra space is left around the die.
        $unboundComponent->setAttribute("Bleed", (int) ($project_calculation->machine_id ?? 0) === 29 ? "0 0 0 0" : "2 2 2 2");
        $unboundComponent->setAttribute("PageSequence", 1);
        $unboundComponent->setAttribute("Material", $parameter['material']);
        if($product_unbound->image==166){
            $unboundComponent->setAttribute("Copies", 1);
        }else{
            $unboundComponent->setAttribute("Copies", json_decode($product_unbound->$skukeynametier)[$sku_number_check]);
        }
        // Empty grain: Horizontal + short sheet previously gave Imp No Layouts / In-Process.
        // One-row is enforced by short Sheets + MaxUpsAlong, not grain lock.
        $unboundComponent->setAttribute('GrainDirection', '');
        // Machine 29 blister and display: grain is Either. Imp may turn the die 90 degrees,
        // so a 2-up row can be built from the short side (e.g. 301.9 x 2 = 603.8 fits 630 and 710,
        // not 500). The sheets stay vertical grain.
        // Double Tape blister: do not stand the die upright. Horizontal grain forces it flat so the
        // short side is along the cutoff and short×2 sheet height can hold 2 along × 2 across.
        if ((int) ($project_calculation->machine_id ?? 0) === 29
            && empty($parameter['m29_mixed'])) {
            $unboundComponent->setAttribute(
                'GrainDirection',
                !empty($parameter['m29_blister_double_tape']) ? 'Horizontal' : 'Either'
            );
        }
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
        if ($this->machine29TwoStageOn() && (int) ($project_calculation->machine_id ?? 0) === 29 && !empty($parameter['m29_mixed']) && $mold != 1) {
            $unboundComponent->setAttribute(
                'Group',
                $this->machine29GroupName($product_unbound, $parameter, (int) ($product_unbound->image ?? 0) === 47)
            );
        }
        if ($parameter['gang'] == 1) {
            // SKUs may gang with each other on every machine (machine 29 too).
            $unboundComponent->setAttribute('DoNotGang', "No");
        }
        /*        dd($unboundComponent);*/
        $importGeoFromDXF = $dom->createElement('ImportGeoFromDXF');
        $importGeoFromDXF->setAttribute('File', $dxf_file);
        $importGeoFromDXF->setAttribute('Unit', 'mm');
        // Same layer map as display (blister placed with these in a mixed XML). A hang-only
        // remap to the cut layer caused Imp "ElementsNotFound".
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

    function flow($dom, $outputfolder, $parameter, $project_calculation, $unplacedCount = 0)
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
        $autoPlanJobsAction->setAttribute('PushAndPopTimeOut', (string) $this->pushAndPopTimeOut);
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
        $m29Stage = null;
        // Machine 29 blister (hang tab, product 47) uses the same plan as display:
        // one strip (MaxUpsAlong 1), sheet height = longest DXF side + 10%.
        $m29Display = (int) ($project_calculation->machine_id ?? 0) === 29;
        $machines = $dom->createElement('Machines');
        $autoSettings->appendChild($machines);
        $presses = $dom->createElement('Presses');
        $machines->appendChild($presses);
        // Press / die cutting / die making names come from the xml_machines row (machine_inflow_name,
        // die_cutting, die_making) for every machine, blister included.
        $press = $dom->createElement('Press', $parameter['machine']);
        $presses->appendChild($press);
        $dieCutting = $dom->createElement('DieCutting');
        $machines->appendChild($dieCutting);
        $dieCutting->appendChild($dom->createElement('Mac', $parameter['die_cutting']));
        $dieMaking = $dom->createElement('DieMaking');
        $machines->appendChild($dieMaking);
        $dieMaking->appendChild($dom->createElement('Mac', $parameter['die_making']));
        $autoSettings->appendChild($dom->createElement('GridDefinitions'));

        if ($project_calculation->machine_id == 23 || $project_calculation->machine_id == 18 ) {

            $reelmaking = $dom->createElement('ReelSheeting');
            $machines->appendChild($reelmaking);

            $reelmaking->appendChild($dom->createElement('Mac', 'Reel Sheeting Machine'));

            // Sheets node
            $sheets = $dom->createElement('Sheets');

            $sheetData = [
//                ['Width' => 370, 'Height' => 520, 'IsVerticalGrain' => "true"],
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
        }elseif ($m29Display) {
            // Machine 29 blister and display: Irregular, MaxUpsAlong 1 (one strip),
            // sheets 500 / 630 / 710, height = longest DXF side + 10% (machine29SheetCatalog).
            $autoPlanJobsAction->setAttribute('AutoChooseAlgo', 'true');
            $autoPlanJobsAction->setAttribute('Algo', 'Irregular');
            $autoPlanJobsAction->setAttribute('FailIfSomeJobsAreNotPlaced', 'true');
            $autoPlanJobsAction->setAttribute('PushAndPopTimeOut', (string) $this->pushAndPopTimeOut);
            // Number of ups along the web for display jobs. 1 = a single strip.
            $m29DisplayAlong = 1;
            foreach ([
                'AllowPreTrimmingToFit' => 'false',
                'CommonlineWherePossible' => 'false',
                'BridgeGap' => '4',
                'GroupGap' => '0',
                'OneGroupPerStrip' => 'true',
                'Workstyles' => 'Simplex',
                'DoNotConsiderDerivedSheetSizes' => 'true',
                'OnlyStandardInterlocking' => 'true',
                'OnlyVerticalStacking' => 'false',
                'OnlyOneJobPerDie' => 'false',
                'OnlyOneJobPerColumn' => 'false',
                'OnlyOneColumnPerJob' => 'false',
                'AllowStepAndRepeatOfDie' => 'false',
                'NoJobOverruns' => 'false',
                'DisableAnySheetSize' => 'true',
                'IgnoreMill' => 'true',
                // Folding carton settings (verified): auto algo, pure nesting on, every job placed once.
                'IncludePureNesting' => 'true',
                'OnlyOneUpPerJob' => 'true',
                'ContinuousReel' => 'false',
                'EnsureLongGrain' => 'false',
                'EnsureShortGrain' => 'false',
                // Blister and display are one strip: 1 up along, any number across.
                'MaxUpsAlong' => (string) $m29DisplayAlong,
                'MaxUpsAcross' => '0',
                // No empty space around the layout: ignore press / no-print margins and gripper, dock the
                // jobs to one side, align the outer cut edges and trim the sheet to the layout.
                'DoNotConsiderPressMargins' => 'true',
                'IgnoreNoPrintMargins' => 'true',
                'IgnoreNoPrintStripsOfPress' => 'true',
                'GripperOverride' => '0',
                'DockItemsToLeft' => 'true',
                'OffsetJobsToAlignOuterCutEdges' => 'true',
                'AutoTrimSheet' => 'true',
                'AutoTrimmingMinLength' => '1',
            ] as $m29Name => $m29Value) {
                $autoSettings->setAttribute($m29Name, $m29Value);
            }
            // Sheet catalog: widths 500 / 630 / 710 for display and blister.
            // Display height = longest side + 10%. Blister height = shortest side x 2, then + 10%.
            // Rolls stay empty: Imp uses only the roll width from a Roll (not Height / MaxHeight /
            // Along), so a Roll cannot carry the cutoff. MaxCutoffOnWebPresses has no effect on
            // colorwing_web, so it is not set either.
            $m29Rolls = $dom->createElement('Rolls');
            $m29Sheets = $dom->createElement('Sheets');
            $m29BlisterSheet = !empty($parameter['m29_hang_tab']) && empty($parameter['m29_mixed']);
            $m29Catalog = $this->machine29SheetCatalog($parameter['m29_dies'] ?? [], $m29BlisterSheet);
            // Double Tape blister keeps the same sheets, and the layout stays 2 across x 2 along = 4 ups.
            $m29DoubleTape = !empty($parameter['m29_blister_double_tape']);
            if ($m29DoubleTape) {
                $autoSettings->setAttribute('MaxUpsAlong', '2');
                $autoSettings->setAttribute('MaxUpsAcross', '2');
                $autoSettings->setAttribute('MaxJobsPerLayout', '4');
                $autoSettings->setAttribute('OnlyOneUpPerJob', 'false');
                $autoSettings->setAttribute('AllowStepAndRepeatOfDie', 'true');
            }
            $m29SheetList = [];
            foreach ($m29Catalog['sheets'] as $m29SheetSize) {
                $m29Height = (string) $m29SheetSize['height'];
                $m29Sheet = $dom->createElement('SheetDef');
                $m29Sheet->setAttribute('Height', $m29Height);
                $m29Sheet->setAttribute('Width', (string) $m29SheetSize['width']);
                $m29Sheet->setAttribute('IsVertical', 'true');
                $m29Sheets->appendChild($m29Sheet);
                $m29SheetList[] = $m29SheetSize['width'] . 'x' . $m29Height;
            }
            // Safety: if a die could still fit two rows on the sheet height, the press no-print strip
            // (about 18 mm) and gripper take room from the sheet again, so a second row no longer fits.
            // AutoTrimSheet still trims the sheet to the layout.
            $m29TwoRowsFit = false;
            $m29SheetHeight = $m29Catalog['sheets'] !== [] ? (float) $m29Catalog['sheets'][0]['height'] : 0.0;
            foreach (($parameter['m29_dies'] ?? []) as $m29OneDie) {
                // Grain is vertical, the die stays as drawn: its row pitch is the along side + the gap.
                if (2.0 * ((float) $m29OneDie['along'] + 4.0) <= $m29SheetHeight) {
                    $m29TwoRowsFit = true;
                }
            }
            // Blister height is already the doubled short side. Do not pull the margins back in.
            if ($m29TwoRowsFit && !$m29BlisterSheet) {
                foreach ([
                    'DoNotConsiderPressMargins' => 'false',
                    'IgnoreNoPrintMargins' => 'false',
                    'IgnoreNoPrintStripsOfPress' => 'false',
                    'GripperOverride' => '-1',
                ] as $m29Name => $m29Value) {
                    $autoSettings->setAttribute($m29Name, $m29Value);
                }
            }
            // Each project has its own Imp XML (m29_detail_id), built from its own dies only, so its
            // SheetDef list comes from its own cutoff.
            $autoSettings->appendChild($m29Rolls);
            $autoSettings->appendChild($m29Sheets);
            try {
                \Illuminate\Support\Facades\Log::info('machine29 display fixed settings', [
                    'xml' => $parameter['xml_file_name'] ?? null,
                    'hang_tab' => !empty($parameter['m29_hang_tab']),
                    'blister_sheet' => $m29BlisterSheet,
                    'blister_double_tape' => $m29DoubleTape,
                    'two_rows_fit' => $m29TwoRowsFit,
                    'cutoff' => $m29Catalog['cutoff'],
                    'sheets' => $m29SheetList,
                    'unplacedCount' => $unplacedCount,
                ]);
            } catch (\Throwable $e) {
            }
        }elseif ((int) $project_calculation->machine_id === 29){
            // One axis is 1-up, the other may repeat. Width stays greater than height.
            // Hang tab (product 47) is the only job locked to along 1 and across 2.
            // Irregular uses the DXF outline. Standard interlocking is a 180° flip only.
            // Pure nesting stays off so Imp does not tilt the die to an odd angle.
            // Display: Irregular + material-friendly sheets. Blister overrides below so Imp
            // cannot pick a ~600 mm press reel and stack 4 rows (seen on 33644_1).
            $autoPlanJobsAction->setAttribute('Algo', 'Irregular');
            $autoSettings->setAttribute('AllowPreTrimmingToFit', 'true');
            $autoSettings->setAttribute('AutoTrimSheet', 'false');
            $autoSettings->setAttribute('DoNotConsiderDerivedSheetSizes', 'true');
            $autoSettings->setAttribute('DisableAnySheetSize', 'false');
            $autoSettings->setAttribute('IgnoreMill', 'true');
            $autoSettings->setAttribute('IncludePureNesting', 'true');
            $autoSettings->setAttribute('AllowStepAndRepeatOfDie', 'true');
            $autoSettings->setAttribute('OnlyStandardInterlocking', 'false');
            $autoSettings->setAttribute('CommonlineWherePossible', 'false');
            $autoSettings->setAttribute('BridgeGap', '4');
            $autoSettings->setAttribute('GroupGap', '0');
            $autoSettings->setAttribute('OnlyOneJobPerDie', 'false');
            $autoSettings->setAttribute('OnlyOneJobPerColumn', 'false');
            $autoSettings->setAttribute('OnlyOneColumnPerJob', 'false');
            $autoSettings->setAttribute('OnlyVerticalStacking', 'false');
            $autoSettings->setAttribute('OneGroupPerStrip', 'true');
            $autoSettings->setAttribute('EnsureLongGrain', 'false');
            $autoSettings->setAttribute('EnsureShortGrain', 'false');
            $autoSettings->setAttribute('ContinuousReel', 'false');
            $autoSettings->setAttribute('Workstyles', 'Simplex');
            $autoPlanJobsAction->setAttribute('PushAndPopTimeOut', (string) $this->pushAndPopTimeOut);
            $autoPlanJobsAction->setAttribute('FailIfSomeJobsAreNotPlaced', 'false');

            $hangTab = !empty($parameter['m29_hang_tab']);
            $mixed = !empty($parameter['m29_mixed']);
            $isBlisterXml = $hangTab && !$mixed;
            $blisterLimits = [];
            if ($isBlisterXml) {
                // MinCutoffOnWebPresses does NOT affect discrete-cutoff presses (Flow PDF).
                $autoPlanJobsAction->setAttribute('AutoChooseAlgo', 'false');
                $autoPlanJobsAction->setAttribute('Algo', 'Rectangular');
                $autoSettings->setAttribute('DisableAnySheetSize', 'false');
                $autoSettings->setAttribute('AllowPreTrimmingToFit', 'false');
                $autoSettings->setAttribute('AutoTrimSheet', 'true');
                $autoSettings->setAttribute('AutoTrimmingMinLength', '1');
                $autoSettings->setAttribute('IncludePureNesting', 'false');
                $autoSettings->setAttribute('AllowStepAndRepeatOfDie', 'false');
                $autoSettings->setAttribute('OnlyStandardInterlocking', 'false');
                $autoSettings->setAttribute('OnlyVerticalStacking', 'false');
                $autoSettings->setAttribute('OnlyOneUpPerJob', 'true');
                $autoSettings->setAttribute('MaxJobsPerLayout', (string) max(2, (int) $unplacedCount));
                $autoSettings->setAttribute('SameSizeSameGrid', 'true');
                $autoSettings->setAttribute('IgnoreNoPrintMargins', 'true');
                $autoSettings->setAttribute('IgnoreNoPrintStripsOfPress', 'true');
                $autoSettings->setAttribute('DoNotConsiderPressMargins', 'true');
                $autoSettings->setAttribute('GripperOverride', '0');
                $autoSettings->setAttribute('DockItemsToLeft', 'true');
                $autoSettings->setAttribute('OffsetJobsToAlignOuterCutEdges', 'true');
            } else {
                // Display (and mixed): across OR along must be 1-up; height always < width.
                $autoSettings->setAttribute('DisableAnySheetSize', 'true');
                $autoSettings->setAttribute('AllowPreTrimmingToFit', 'false');
                $autoSettings->setAttribute('AutoTrimSheet', 'true');
                $autoSettings->setAttribute('AllowStepAndRepeatOfDie', 'true');
                $autoSettings->setAttribute('MaxUpsAlong', '1');
                $autoSettings->setAttribute('MaxUpsAcross', '0');
            }

            $oneUp = $parameter['m29_one'] ?? 'along';
            $turn = !empty($parameter['m29_turn']);
            $gap = 4.0;
            $rollSizes = [];
            $hangStrip = (float) ($parameter['m29_hang_height'] ?? 0);
            $hangWebs = ($isBlisterXml || $mixed) ? ($parameter['m29_hang_webs'] ?? [630, 710]) : [];
            $normalRows = [];
            if (!$isBlisterXml || $mixed) {
                $dies = $parameter['m29_dies'] ?? [];
                foreach ([500, 630, 710] as $web) {
                    $row = $this->machine29Fit($dies, $turn, 'along', $web);
                    if ($row !== null) {
                        $normalRows[$web] = (float) $row['height'];
                    }
                }
            }
            if ($isBlisterXml) {
                // ONE Grid matrix (1×2). v16: dxf_bounds=null, ERP nest 105 → sheet 538×224
                // still held 5 Imp ups (Grid tiles matrices). 2×ERP height is wrong when DXF
                // missing — on 33644 one ERP short side ≈ 2 Imp pitches.
                $placedW = (float) ($parameter['m29_hang_placed_w'] ?? 0);
                $placedH = (float) ($parameter['m29_hang_placed_h'] ?? 0);
                if ($placedW <= 0 || $placedH <= 0) {
                    $a = (float) ($parameter['m29_hang_across'] ?? 0);
                    $b = (float) ($parameter['m29_hang_along'] ?? 0);
                    $turnHang = !empty($parameter['m29_hang_turn']);
                    $placedW = $turnHang ? $b : $a;
                    $placedH = $turnHang ? $a : $b;
                }
                $nestH = min($placedW, $placedH);
                $nestW = max($placedW, $placedH);
                $oneRowRaw = $nestH + $gap;
                $fromDxf = !empty($parameter['m29_dxf_bounds']);
                if ($fromDxf) {
                    $twoRowH = (int) ceil($oneRowRaw * 2.0 + 6.0);
                    $threeRowCap = (int) floor($nestH * 3.0 + $gap * 2.0) - 1;
                    if ($threeRowCap > 0) {
                        $twoRowH = min($twoRowH, $threeRowCap);
                    }
                } else {
                    // No DXF: do NOT use 2×ERP (that became 5-along). One ERP short side ≈ 2 ups.
                    $twoRowH = (int) ceil($oneRowRaw + 6.0);
                    $parameter['m29_sheet_fallback'] = 'erp_one_short_as_two_ups';
                }
                $contentW = (int) ceil(($nestW + $gap) * 2.0);
                if ($contentW < 100) {
                    $contentW = 500;
                }
                if ($twoRowH >= $contentW) {
                    $contentW = $twoRowH + 1;
                }
                $rollSizes[] = ['Width' => $contentW, 'Height' => max(1, $twoRowH), 'Along' => 2];
                $parameter['m29_one_row_raw'] = $oneRowRaw;
                $parameter['m29_short_side'] = $nestH;
                $parameter['m29_long_side'] = $nestW;
                $parameter['m29_content_w'] = $contentW;
            } elseif ($mixed) {
                // Hang tab project and normal project in one query. Each project is its own group,
                // so each gets its own strip. Use webs that suit both; if none, offer both sets.
                $common = array_values(array_intersect($hangWebs, array_keys($normalRows)));
                $webs = $common !== [] ? $common : array_values(array_unique(array_merge($hangWebs, array_keys($normalRows))));
                sort($webs);
                foreach ($webs as $web) {
                    $heights = [];
                    if (isset($normalRows[$web])) {
                        $heights[] = (int) ceil($normalRows[$web]);
                    }
                    if (in_array($web, $hangWebs, true) && $hangStrip > 0) {
                        $heights[] = (int) ceil($hangStrip);
                    }
                    foreach (array_unique($heights) as $height) {
                        $rollSizes[] = ['Width' => $web, 'Height' => $height, 'Along' => 1];
                    }
                }
                $autoSettings->setAttribute('MaxUpsAlong', '1');
                $autoSettings->setAttribute('MaxUpsAcross', '0');
            } else {
                // Display: one strip (along=1), width > height on every offered sheet.
                foreach ($normalRows as $web => $height) {
                    $h = (int) ceil($height);
                    if ($h >= (int) $web) {
                        $h = (int) $web - 1;
                    }
                    $rollSizes[] = ['Width' => (int) $web, 'Height' => max(1, $h), 'Along' => 1];
                }
                $autoSettings->setAttribute('MaxUpsAlong', '1');
                $autoSettings->setAttribute('MaxUpsAcross', '0');
            }
            if ($rollSizes === []) {
                $fallbackH = $isBlisterXml
                    ? (int) ceil(max((float) ($parameter['m29_one_row_raw'] ?? $hangStrip), 1.0))
                    : 400;
                $rollSizes[] = ['Width' => 710, 'Height' => $fallbackH, 'Along' => 1];
                if (!$isBlisterXml) {
                    $autoSettings->setAttribute('MaxUpsAlong', '1');
                    $autoSettings->setAttribute('MaxUpsAcross', '0');
                }
            }
            if ($isBlisterXml) {
                // Sheet height for 2-row grid only. No invented min-height (not in Flow PDF).
                $oneRow = (float) ($parameter['m29_one_row_raw'] ?? $hangStrip);
                $cutoff = (int) ceil(max($oneRow * 2.0 + 8.0, 1.0));
                $contentW = (int) ($parameter['m29_content_w'] ?? 630);
                if ($contentW > 1) {
                    $cutoff = min($cutoff, $contentW - 1);
                }
            } else {
                // Display: strip height from machine29Fit (along=1). Height always < width.
                $rowHeight = 0.0;
                foreach ($rollSizes as $size) {
                    $rowHeight = max($rowHeight, (float) $size['Height']);
                }
                if ($rowHeight <= 4.0) {
                    foreach (($parameter['m29_dies'] ?? []) as $die) {
                        $rowHeight = max($rowHeight, min((float) $die['across'], (float) $die['along']) + $gap);
                    }
                }
                if ($mixed && $rowHeight <= 4.0) {
                    $rowHeight = max((float) $hangStrip, 1.0);
                }
                if ($rowHeight <= 4.0) {
                    $rowHeight = 400.0;
                }
                $cutoff = (int) ceil($rowHeight);
            }
            // Flow PDF: Min/MaxCutoffOnWebPresses do NOT affect presses with discreet cutoffs
            // (ColorWing). Do not set MinCutoff — there is no documented "minimum height" check.
            // MaxCutoff kept only as a soft hint; ups are locked by Grid + Sheets.
            $autoSettings->setAttribute('MaxCutoffOnWebPresses', (string) max(1, $cutoff));
            if ($this->machine29TwoStageOn() && $hangTab && $mixed && !empty($parameter['m29_hang_groups']) && !empty($parameter['m29_normal_groups'])) {
                $m29Stage = [
                    'hang_cutoff' => max(1, $this->machine29SheetHeight((int) ceil($hangStrip), 500)),
                    'normal_cutoff' => $cutoff,
                    'hang_limits' => $blisterLimits,
                    'hang_groups' => implode(',', $parameter['m29_hang_groups']),
                    'normal_groups' => implode(',', $parameter['m29_normal_groups']),
                ];
            }
            $rolls = $dom->createElement('Rolls');
            $sheets = $dom->createElement('Sheets');
            $sheetList = [];
            foreach ($rollSizes as $size) {
                $w = (int) $size['Width'];
                $rawH = (int) ceil(max((float) $size['Height'], 1.0));
                if ($isBlisterXml) {
                    $h = min($cutoff, $rawH, $w - 1);
                } else {
                    $h = min($rawH, $cutoff, $w - 1);
                    if (!$mixed) {
                        // Press colorwing_web cutoff is 406 mm at least. A smaller strip (a small die)
                        // is not a valid sheet. Along stays 1 (MaxUpsAlong), height stays under width.
                        $h = max($h, min(406, $w - 1));
                    }
                }
                $h = max(1, $h);
                $sheet = $dom->createElement('Sheet');
                $sheet->setAttribute('Width', (string) $w);
                $sheet->setAttribute('Height', (string) $h);
                $sheet->setAttribute('IsVerticalGrain', 'false');
                $sheets->appendChild($sheet);
                $sheetList[] = $w . 'x' . $h;
            }
            $autoSettings->appendChild($rolls);
            $autoSettings->appendChild($sheets);

            try {
                \Illuminate\Support\Facades\Log::info('machine29 xml rules v18', [
                    'cutoff' => $cutoff,
                    'xml' => $parameter['xml_file_name'] ?? null,
                    'blister' => $isBlisterXml,
                    'AutoChooseAlgo' => $autoPlanJobsAction->getAttribute('AutoChooseAlgo'),
                    'algo' => $autoPlanJobsAction->getAttribute('Algo'),
                    'OnlyOneUpPerJob' => $autoSettings->getAttribute('OnlyOneUpPerJob'),
                    'MaxJobsPerLayout' => $autoSettings->getAttribute('MaxJobsPerLayout'),
                    'unplacedCount' => $unplacedCount,
                    'dxf_path' => $parameter['m29_dxf_path'] ?? null,
                    'dxf_bounds' => $parameter['m29_dxf_bounds'] ?? null,
                    'sheet_fallback' => $parameter['m29_sheet_fallback'] ?? null,
                    'nest_h' => $parameter['m29_short_side'] ?? null,
                    'nest_w' => $parameter['m29_long_side'] ?? null,
                    'content_w' => $parameter['m29_content_w'] ?? null,
                    'sheets' => $sheetList,
                ]);
            } catch (\Throwable $e) {
            }
        }

        // ColorWing (machine 29, press cw-digital): only the sheets we list.
        // Derived sizes and any press stock stay off.
        if ((int) ($project_calculation->machine_id ?? 0) === 29) {
            $autoSettings->setAttribute('DoNotConsiderDerivedSheetSizes', 'true');
            $autoSettings->setAttribute('DisableAnySheetSize', 'true');
        }

        $autoPlanJobsAction->appendChild($autoSettings);
        if ($m29Stage !== null) {
            // Machine 29, hang tab and normal carton in one query, still ONE plan ("Plan 1").
            // Imp's AddComponentsToPlanAction can add components of chosen groups, and with
            // MustCreatePlan=false it adds to the plan of the same name. So:
            //   1) hang tab groups into Plan 1, plan them with the hang tab cutoff (one row, 2 across),
            //   2) normal carton groups into the same Plan 1, plan the still unplaced jobs with the
            //      normal carton cutoff (irregular nesting).
            // The groups are split by a suffix on the Group attribute (_H / _N), see unBoundComponent.
            $pipe->removeChild($addComponentsToPlanAction);

            $hangAdd = $dom->createElement('AddComponentsToPlanAction');
            $hangAdd->setAttribute('PlanNameTemplate', 'Plan 1');
            $hangAdd->setAttribute('MustCreatePlan', 'true');
            $hangAdd->setAttribute('AddAllComponents', 'false');
            $hangAdd->setAttribute('AddAllComponentsOfGroup', 'true');
            $hangAdd->setAttribute('GroupNames', $m29Stage['hang_groups']);

            $hangAction = $autoPlanJobsAction->cloneNode(true);
            foreach ($hangAction->getElementsByTagName('AutoSettings') as $hangSettings) {
                $hangSettings->setAttribute('MaxCutoffOnWebPresses', (string) $m29Stage['hang_cutoff']);
                foreach ($m29Stage['hang_limits'] as $limitName => $limitValue) {
                    $hangSettings->setAttribute($limitName, $limitValue);
                }
            }

            $normalAdd = $dom->createElement('AddComponentsToPlanAction');
            $normalAdd->setAttribute('PlanNameTemplate', 'Plan 1');
            $normalAdd->setAttribute('MustCreatePlan', 'false');
            $normalAdd->setAttribute('AddAllComponents', 'false');
            $normalAdd->setAttribute('AddAllComponentsOfGroup', 'true');
            $normalAdd->setAttribute('GroupNames', $m29Stage['normal_groups']);

            $pipe->appendChild($hangAdd);
            $pipe->appendChild($hangAction);
            $pipe->appendChild($normalAdd);
            $pipe->appendChild($autoPlanJobsAction);
            try {
                \Illuminate\Support\Facades\Log::info('machine29 two stage plan', [
                    'xml' => $parameter['xml_file_name'] ?? null,
                    'hang_groups' => $m29Stage['hang_groups'],
                    'normal_groups' => $m29Stage['normal_groups'],
                    'hang_cutoff' => $m29Stage['hang_cutoff'],
                    'normal_cutoff' => $m29Stage['normal_cutoff'],
                ]);
            } catch (\Throwable $e) {
            }
        } else {
            $pipe->appendChild($autoPlanJobsAction);
        }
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
                // Plastic Mold is never processed on machine 29 (ColorWing).
                if ($machine->id == 29 && $this->isPlasticMoldDetail($dt)) {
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

    /**
     * Folding carton sitting in Quote Created (4) or Estimate (5).
     * A rerun replaces ColorWing rows in project_calculations and leaves every other table.
     */
    private function foldingQuoteColorwingOnly($query): bool
    {
        if (!in_array((int) ($query->status_order ?? 0), [4, 5], true)) {
            return false;
        }
        $first = $query->order_Detail->first();

        return $first && (int) $first->type === 1;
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
            if ($this->isPlasticMoldDetail($detail)) {
            }else{
                $moldcheck = 0;
                break;
            }

        }

        return $moldcheck;
    }

    /**
     * Plastic Mold must never go on machine 29 (ColorWing) processing or plan.
     */
    private function isPlasticMoldDetail($detail): bool
    {
        return function_exists('isPlasticMoldDetail')
            ? \isPlasticMoldDetail($detail)
            : ((int) ($detail->image ?? 0) === 166);
    }

}

if (!function_exists(__NAMESPACE__ . '\\curl_get2')) {
    function curl_get2($dt)
    {
        $dynamicurl = check_ip();
        $dynamicurl = check_ip();
        if(auth()->user()->id==54){
            $url = $dynamicurl . '/dynamic_xml/create_file2.php?name='
                . urlencode($parameter['xml_file_name'])
                . '&timezone=' . urlencode($parameter['timezone']);
        }else{
            $url = $dynamicurl . '/dynamic_xml/create_file2.php?name='
                . urlencode($parameter['xml_file_name'])
                . '&timezone=' . urlencode($parameter['timezone']);
        }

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
