<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
//use App\Services\GoogleSheetService;

class SheetController extends Controller
{
protected $googleSheetService;

//public function __construct(GoogleSheetService $googleSheetService)
//{
//$this->googleSheetService = $googleSheetService;
//}
//
//public function readData()
//{
//$spreadsheetId = '1uuAeMJExWDhcHWOZ_4dKiBcTKv5jW9gQBRetJb3y27Q';
//$spreadsheetId = '1zzBsLD9rCByKHkCyYdD5hRZRovtxX-OrJSVoR2tL2iU';
//$range = 'Sheet1'; // Adjust range as per your sheet
//$data = $this->googleSheetService->readSheet($spreadsheetId, $range);
//
//// Process the data (e.g., store it in a Laravel table)
//foreach ($data as $row) {
//// Assuming you have a model to store the data
//// Example: Model::create(['column1' => $row[0], 'column2' => $row[1], ...]);
//}
//
//return response()->json($data);
//}

}

