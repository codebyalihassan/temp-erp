<?php

namespace App\Http\Controllers;

use App\ColorwingPouchLabourTime;
use App\PrintingLabourTime;
use App\SlitingLabourTime;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class GoogleSheetConnectorController extends Controller
{
    protected static $MYLAR_LABOUR_TIME_SHEET_ID = "1VgrDm6UW7F-OaL8FqY1NY1CSEVk8Z3Epu_8tXSVacn8";
    protected static $MYLAR_POUCH_LABOUR_TIME_RANGE = "Pouch Labor Time";
    protected static $MYLAR_PRINTING_LABOUR_TIME_RANGE = "Printing labour time";
    protected static $MYLAR_SLITTING_LABOUR_TIME_RANGE = "Sliting labor";

    public function fetch(Request $request, $sheetId, $range = 0)
    {

        \Log::info("hammad google sheet connector webhook calls");
        if ($sheetId == static::$MYLAR_LABOUR_TIME_SHEET_ID) {
            $this->syncMylarLabourTime($request, $range);
        }
    }

    public function syncMylarLabourTime($request, $range)
    {
//        dd($range);
        if ($range == static::$MYLAR_POUCH_LABOUR_TIME_RANGE) {
            $this->syncMylarPouchLabourTime($request);
        } elseif ($range == static::$MYLAR_PRINTING_LABOUR_TIME_RANGE) {

            $this->syncMylarPrintingLabourTime($request);
        } elseif ($range == static::$MYLAR_SLITTING_LABOUR_TIME_RANGE) {

            $this->syncMylarSlittingLabourTime($request);
        }

    }

    public function syncMylarPouchLabourTime($request)
    {
        $sheetId = static::$MYLAR_LABOUR_TIME_SHEET_ID;
        $range = static::$MYLAR_POUCH_LABOUR_TIME_RANGE;
        $response = Http::get("https://google-sheet-connector.vercel.app/api/sheets/$sheetId?range=$range");
        $response = $response->json();
        $response = $response["tableData"];
        \Log::info($response);
        foreach ($response as $record) {
            $trimRecord = [];
            foreach ($record as $key => $value) {
                $trimRecord[trim($key)] = trim($value);
            }
            if (array_key_exists("Mylor Bag type", $trimRecord) && $trimRecord["Mylor Bag type"] != "") {
                $dbRecord = ColorwingPouchLabourTime::where("mylor_bag_type", $trimRecord["Mylor Bag type"])->first();
                if (!$dbRecord) {
                    $dbRecord = new ColorwingPouchLabourTime();
                }
                $dbRecord->mylor_bag_type = $trimRecord["Mylor Bag type"];
                $dbRecord->multiplyer = $trimRecord["Multiplyer"];
                $dbRecord->time_consumes = $trimRecord["Time Consuption (min)"];
                $dbRecord->speed_reduction = $trimRecord["Speed Reduction"];
                $dbRecord->save();
            }

        }

    }

    public function syncMylarPrintingLabourTime($request)
    {
        $sheetId = static::$MYLAR_LABOUR_TIME_SHEET_ID;
        $range = static::$MYLAR_PRINTING_LABOUR_TIME_RANGE;
        $response = Http::get("https://google-sheet-connector.vercel.app/api/sheets/$sheetId?range=$range");
        $response = $response->json();
        $response = $response["tableData"];
        \Log::info($response);
        foreach ($response as $record) {
            $trimRecord = [];
            foreach ($record as $key => $value) {
                $trimRecord[trim($key)] = trim($value);
            }
            if (array_key_exists("Finishing", $trimRecord) && $trimRecord["Finishing"] != "") {
                $dbRecord = PrintingLabourTime::where("finishing", $trimRecord["Finishing"])->first();
                if (!$dbRecord) {
                    $dbRecord = new PrintingLabourTime();
                }
                $dbRecord->finishing = $trimRecord["Finishing"];
                $dbRecord->multiplyer = $trimRecord["Multiplyer"];
                $dbRecord->make_ready_time = $trimRecord["Make Ready Time (min)"];
                $dbRecord->reduction_time = $trimRecord["Reduction time"];
                $dbRecord->save();
            }

        }

    }

    public function syncMylarSlittingLabourTime($request)
    {
        $sheetId = static::$MYLAR_LABOUR_TIME_SHEET_ID;
        $range = static::$MYLAR_SLITTING_LABOUR_TIME_RANGE;
        $response = Http::get("https://google-sheet-connector.vercel.app/api/sheets/$sheetId?range=$range");
        $response = $response->json();
        $response = $response["tableData"];
        \Log::info($response);
        foreach ($response as $record) {
            $trimRecord = [];
            foreach ($record as $key => $value) {
                $trimRecord[trim($key)] = trim($value);
            }
            if (array_key_exists("Finishing", $trimRecord) && $trimRecord["Finishing"] != "") {
                $dbRecord = SlitingLabourTime::where("finishing", $trimRecord["Finishing"])->first();
                if (!$dbRecord) {
                    $dbRecord = new SlitingLabourTime();
                }
                $dbRecord->finishing = $trimRecord["Finishing"];
                $dbRecord->multiplyer = $trimRecord["Multiplyer"];
                $dbRecord->make_ready_time = $trimRecord["Make Ready Time (min)"];
                $dbRecord->reduction_time = $trimRecord["Reduction time"];
                $dbRecord->save();
            }

        }

    }

    public function updateMylarPrintingLabourTime()
    {

        return DB::table('colorwing_pouch_labour_times')
            ->select("id")
            ->get()
            ->map(function ($item) {
                $itemArray = (array)$item;
                $otherData = json_decode($itemArray['other_data'] ?? '[]', true) ?? [];
                return array_merge(Arr::except($itemArray, ['other_data']), $otherData);
            })
            ->toArray();


    }

    public function updateMylarLabourTime($gId = 0)
    {
        $response = Http::get("https://google-sheet-connector.vercel.app/api/sheets/1OstY3XUaGDKBXnmOzzVkYM6NWcDBGUkIxY9HWaLRSBI");
        $response = $response->json();
        $data = [];
        foreach ($response as $record) {
            $trimRecord = [];
            foreach ($record as $key => $value) {
                $trimRecord[trim($key)] = trim($value);
            }
            $data[] = $trimRecord;
//            dd($record);
        }
        dd($gId, $request->all(), $data);
    }
}
