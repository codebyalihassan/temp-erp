<?php

namespace App\Http\Controllers;

use App\ExhibitionDetail;
use Illuminate\Http\Request;
use League\Csv\Reader;

class CsvController extends Controller
{
    public function index()
    {

            return view('vendor.voyager.csv.create');

    }
public function store(Request $request)
{
//    $request->validate([
//        'csv_file' => 'required|mimes:csv,txt',
//    ]);
//dd($request);
    // Get the uploaded CSV file
    $file = $request->file('csv_file');
//    dd($file);
    $csv = Reader::createFromPath($file->getPathname(), 'r');
    foreach ($csv as $row) {


        $check = ExhibitionDetail::where('email', $row[26])->first();

        if (@$check) {

        } else {
            $check = ExhibitionDetail::where('phone_number', $row[25])->first();
            if($check){


            }else {

                $exhibition = new ExhibitionDetail();
                $exhibition->name = $row[15] . " " . $row[16];
                $exhibition->p_id = 32;
                $exhibition->email = $row[26];
                $exhibition->phone_number = $row[25];
                $exhibition->business_address = $row[19];
                $exhibition->company_name = $row[18];
                $exhibition->f_name = $row[15];
                $exhibition->l_name = $row[16];
                $exhibition->json_data = json_encode($row);
                $exhibition->save();

            }

        }


    }
}

    //
}
