<?php

namespace App\Http\Controllers;

use App\AdminSetting;
use App\Models\UsCustomerOrderLastest;
use App\PrintingDie;
use App\ProjectCalculation;
use App\XmlLayout;
use App\XmlPlacedObject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class XmlDynamicDataController extends Controller
{
    public function getDataByQuery(Request $request)
    {
        $request->validate([
            'query_id' => 'required|integer',
            'data' => 'required|array|min:1',
            'data.*.name' => 'required|string',
            'data.*.xml_content' => 'required|string',
            'data.*.images' => 'required|array|min:1',
            'data.*.images.*' => 'required|url',
            'data.*.pdf_link' => 'nullable|url',
            'data.*.pdt_link' => 'nullable|url',
        ]);

        $queryId = (int) $request->input('query_id');
        $items = $request->input('data');

        $processed = [];
        $failed = [];

        try {
            foreach ($items as $item) {
                $name = $item['name'];

                try {
                    $project = ProjectCalculation::with('quote')
                        ->where('query_id', $queryId)
                        ->where('xml_file_name', $name)
                        ->first();

                    if (!$project) {
                        $failed[] = [
                            'name' => $name,
                            'error' => 'Project not found for given query_id and name',
                        ];
                        continue;
                    }

                    $this->processProjectPayload(
                        $project,
                        $item['xml_content'],
                        $item['images'],
                        $item['pdf_link'] ?? null,
                        $item['pdt_link'] ?? null
                    );

                    $this->updateQueryStatus($project);

                    $project = ProjectCalculation::where('query_id', $queryId)
                        ->where('xml_file_name', $name)
                        ->first();

                    if ($project) {
                        $project->out_xml_fail_count += 1;
                        $project->post = 1;
                        $project->save();
                        $processed[] = $name;
                    }
                } catch (\Exception $e) {
                    $failed[] = [
                        'name' => $name,
                        'error' => $e->getMessage(),
                    ];
                    Log::info(
                        'XML OUTPUT DYNAMIC ERROR FOR QUERY_ID: ' . $queryId
                        . ' FILE NAME: ' . $name
                        . ' ERROR: ' . $e->getMessage()
                    );
                }
            }

            if (empty($processed) && !empty($failed)) {
                return response()->json([
                    'status' => false,
                    'message' => 'No projects processed',
                    'query_id' => $queryId,
                    'processed' => $processed,
                    'failed' => $failed,
                ], 404);
            }

            return response()->json([
                'status' => true,
                'message' => 'Data processed successfully',
                'query_id' => $queryId,
                'total' => count($items),
                'processed' => $processed,
                'failed' => $failed,
            ]);
        } catch (\Exception $e) {
            Log::info(
                'XML OUTPUT DYNAMIC ERROR FOR QUERY_ID: ' . $queryId
                . ' ERROR: ' . $e->getMessage()
            );

            return response()->json([
                'status' => false,
                'message' => 'Processing failed',
            ], 500);
        }
    }

    protected function processProjectPayload(
        ProjectCalculation $project,
        string $xmlContent,
        array $images,
        ?string $pdfLink = null,
        ?string $pdtLink = null
    ): void {
        if ($project->status == 4) {
            return;
        }

        $xmlLayoutIds = XmlLayout::where('project_id', $project->id)->pluck('id');
        if ($xmlLayoutIds->isNotEmpty()) {
            XmlPlacedObject::whereIn('xml_layout_id', $xmlLayoutIds)->delete();
            XmlLayout::where('project_id', $project->id)->delete();
        }

        if (trim($xmlContent) === '') {
            return;
        }

        $project->xml_text = $xmlContent;
        $project->xml_link = null;
        $project->pdf_link = $pdfLink;
        $project->pdt_link = $pdtLink;
        $project->layouts_png = json_encode(array_values($images));
        $project->layouts_dxf = json_encode([]);

        $this->createLayout($project);

        $project->status = 5;
        $project->finish_time = date('Y-m-d H:i:s');
        // Keep machine-29 parent/child types (290/291).
        if (!in_array((int) $project->processing_type, [290, 291], true)) {
            $project->processing_type = 1;
        }
        $project->save();
    }

    protected function updateQueryStatus(ProjectCalculation $project): void
    {
        $queryId = $project->query_id;

        if (queryPlansReadyForPendingManager($queryId)) {
            $uscustomerorderlatest = UsCustomerOrderLastest::find($queryId);
            $check = AdminSetting::where('name', 'dieline_auto')->first();
            $designer0 = false;

            if (@$check->status == 1) {
                $projectAll = ProjectCalculation::where('query_id', $queryId)->get();
                $checkok = 0;
                foreach ($projectAll as $projectCalc) {
                    foreach ($projectCalc->layouts as $singlelayout) {
                        foreach ($singlelayout->placedObjects as $placeobject) {
                            list($width, $height) = explode(' ', $singlelayout['CutSheetSize']);
                            $result = $width * $height;
                            $areacm = $result / 100;
                            $percentagesheet = str_replace('%', '', $singlelayout->SheetUsage);
                            $percentagesheet_float = (float) $percentagesheet;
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

        $passjob = ProjectCalculation::where('query_id', $queryId)->whereIn('status', [3, 4])->count();
        $totaljob = ProjectCalculation::where('query_id', $queryId)->count();
        if ($totaljob > 0 && $totaljob == $passjob) {
            $uscustomerorderlatest = UsCustomerOrderLastest::find($queryId);
            $uscustomerorderlatest->status_order = 1;
            $uscustomerorderlatest->processing = 2;
            $uscustomerorderlatest->save();
            sendCliqNotificationToDesigner($uscustomerorderlatest->order_ref);
        }
    }

    protected function createLayout(ProjectCalculation $projectCalculation): void
    {
        $sku = json_decode(json_encode(simplexml_load_string($projectCalculation->xml_text)), true);
        $layouts_img = json_decode($projectCalculation->layouts_png);
        $layouts_dxf = json_decode($projectCalculation->layouts_dxf);
        if (empty($sku['Layouts']['Layout'])) {
            throw new \RuntimeException('Imp output has no Layout (empty plan / No Layouts)');
        }
        $layouts_Arr = $sku['Layouts']['Layout'];
        if (array_key_exists('@attributes', $layouts_Arr)) {
            $layouts_Arr = [$layouts_Arr];
        }

        $xmlRoot = @simplexml_load_string($projectCalculation->xml_text);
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
            $placedObjects_Arr = $layout['PlacedObject'];
            if (array_key_exists('@attributes', $placedObjects_Arr)) {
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
                $attributes = $object['@attributes'];
                $columns = ['ProductID', 'ComponentName', 'Ups', 'AreaUsage', 'RequiredCopies', 'ProducedCopies'];
                $object = selectedColumnsFromSingleArr($attributes, $columns);
                $productID = explode('_', $object['ProductID']);
                $object['ProductID'] = $productID[0];
                $object['tier'] = str_replace('T', '', $productID[1]);
                $componentName = explode('_', $object['ComponentName']);
                $object['order_no'] = $componentName[0];
                $object['sku_id'] = $componentName[1];
                if (isset($colorsByIndex[$poColorIdx]) && $colorsByIndex[$poColorIdx] !== null) {
                    $object['plan_color'] = $colorsByIndex[$poColorIdx];
                }
                $poColorIdx++;
                $placedObjects[] = $object;
            }

            $columns = ['CutSheetSize', 'Copies', 'CuttingLength', 'CreasingLength', 'WastageCopies', 'SheetUsage', 'PerforationLength', 'TotalStationsCount', 'query_id', 'tier', 'Workstyle'];
            $attributes = $layout['@attributes'];
            $attributes['query_id'] = $projectCalculation->query_id;
            $attributes['tier'] = $projectCalculation->tier;
            $layout = selectedColumnsFromSingleArr($attributes, $columns);
            $layout['plan_id'] = $projectCalculation->plan_id;
            $layout['project_id'] = $projectCalculation->id;
            $layout['image'] = $filePath;
            $layout['layout'] = $filePathlayout;

            if ($key !== 0) {
                $sameLayout = XmlLayout::where('CuttingLength', $layout['CuttingLength'])
                    ->where('CreasingLength', $layout['CreasingLength'])
                    ->where('PerforationLength', $layout['PerforationLength'])
                    ->where('TotalStationsCount', $layout['TotalStationsCount'])
                    ->where('query_id', $layout['query_id'])
                    ->where('plan_id', $layout['plan_id'])
                    ->where('project_id', $layout['project_id'])
                    ->first();
                if ($sameLayout) {
                    $layout['same_die'] = @$sameLayout['same_die'];
                } else {
                    $layout['same_die'] = $layout['project_id'] . '_' . $sameLayoutCount;
                    $sameLayoutCount++;
                }
            } else {
                $layout['same_die'] = $layout['project_id'] . '_' . $sameLayoutCount;
                $sameLayoutCount++;
            }

            $printingDie = PrintingDie::where('CuttingLength', $layout['CuttingLength'])
                ->where('CreasingLength', $layout['CreasingLength'])
                ->where('PerforationLength', $layout['PerforationLength'])
                ->where('TotalStationsCount', $layout['TotalStationsCount'])
                ->first();
            $status = $printingDie ? $printingDie->status : 0;
            $serialNo = $printingDie ? $printingDie->serialNo : generateUniqueSerialForPdf();
            $newPrintingDie = new PrintingDie();
            $newPrintingDie->CuttingLength = $layout['CuttingLength'];
            $newPrintingDie->CreasingLength = $layout['CreasingLength'];
            $newPrintingDie->PerforationLength = $layout['PerforationLength'];
            $newPrintingDie->TotalStationsCount = $layout['TotalStationsCount'];
            $newPrintingDie->serialNo = $serialNo;
            $newPrintingDie->status = $status;
            $newPrintingDie->save();

            $layoutData = $layout;
            $xmlLayout = new XmlLayout();
            $xmlLayout->fill($layoutData);
            $xmlLayout->save();

            $placedObjects = array_map(function ($item) use ($xmlLayout) {
                $item['xml_layout_id'] = $xmlLayout->id;
                return $item;
            }, $placedObjects);
            XmlPlacedObject::insert($placedObjects);
        }
    }
    public function getQueryPlan($id)
    {
        $queryPlan = ProjectCalculation::where("query_id", $id)->count();
        return response()->json([
            'count' => $queryPlan,
        ], 200);
    }
}
