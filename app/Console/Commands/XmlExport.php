<?php

namespace App\Console\Commands;

use App\PrintingDie;
use App\ProjectCalculation;
use App\XmlLayout;
use App\XmlPlacedObject;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class XmlExport extends Command
{

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:xmlexport';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description xmlexport';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        $projectCalculations = ProjectCalculation::where('status', 0)->limit(3)->get();

        foreach ($projectCalculations as $project) {
            $this->processProject($project);
        }
    }
    protected function processProject(ProjectCalculation $project)
    {
        $xmlLayouts = XmlLayout::where('project_id', $project->id)->where('id','asc')->first();
        if($xmlLayouts){
            $xmlLayoutIds = $xmlLayouts->pluck('id');
            XmlPlacedObject::whereIn('xml_layout_id', $xmlLayoutIds)->delete();
            XmlLayout::where('project_id', $project->id)->delete();
        }


        $dynamicurl=check_ip();
        $file = $project->xml_file_name;
        $directory = $dynamicurl."/uploader/OUTPUT/$file";
        $pdfLink = "$directory/$file.pdf";
        $pdtLink = "$directory/$file.pdt";
        $xmlLink = "$directory/$file.xml";

        $response = Http::timeout(2)->get($xmlLink);
        if (!$response->successful()) {
        }
        $xmlContent = $response->body();
        $layouts = $this->fetchLayouts($directory, $file);


        $project->xml_text = $xmlContent;
        $project->xml_link = $xmlLink;
        $project->pdf_link = $pdfLink;
        $project->pdt_link = $pdtLink;
        $project->layouts_png = json_encode($layouts);

        $detail=$project;
        $this->createLayout($detail);

        $project->status = 5;
        $project->save();


    }
    protected function fetchLayouts($directory, $file): array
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
        $layouts_Arr = $sku["Layouts"]["Layout"];
        if (array_key_exists("@attributes", $layouts_Arr)) {
            $layouts_Arr = [$layouts_Arr];
        }

        $sameLayoutCount = 1;
        foreach ($layouts_Arr as $key => $layout) {
            $filePath = uploadLayoutFile($layouts_img[$key]);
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
            if($key !== 0) {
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
            }else{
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



            $layout = XmlLayout::create($layout);
            $placedObjects = array_map(function ($item) use ($layout) {
                $item["xml_layout_id"] = $layout->id;
                return $item;
            }, $placedObjects);
            XmlPlacedObject::insert($placedObjects);
        }
    }



    /**
     * Process a single project.
     *
     * @param ProjectCalculation $project
     * @return void
     */

}
