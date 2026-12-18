<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerOrderLatestDetails;
use App\Pdf;
use App\LogsPdf;
use App\Traits\ChatMessage;
use App\Traits\Notification;
use App\Traits\Whatsapp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use DateTime;

class TestingController extends Controller
{
    use Notification;
    use Whatsapp;

    public function test_pdf(Request $request,$serial = null)
    {
        return $this->embedPpdf($request,$serial);
    }


    public function approve_pdf(Request $request,$serial = null)
    {
        if (strpos($_SERVER['HTTP_USER_AGENT'], 'iPhone') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'iOS') !== false) {
            $menuhide = 0;
        } else if (strpos($_SERVER['HTTP_USER_AGENT'], 'Android') !== false) {
            $menuhide = 0;
        } else {
            $menuhide = 1;
        }

        $ipAddress = $request->ip();
        $data = Pdf::with('usCustomerOrder')->withCount('revision')->where("serial",$serial)->first();
        if(!$data){
            $str = substr($request->id, 3);
            $pdf_id = substr($str, 0, -3);
            $data = Pdf::with('usCustomerOrder')->withCount('revision')->find($pdf_id);
        }

        return view('test.spec_sheet1', compact('data', 'ipAddress', 'menuhide'));
    }

//    public function approve_pdf2(Request $request, $serial = null)
//    {
//        $data = Pdf::withCount('revision')->where("serial",$serial)->first();
//        if(!$data){
//            $str = substr($request->id, 3);
//            $id = substr($str, 0, -3);
//            $data = Pdf::withCount('revision')->find($id);
//        }
//        return view('test.spec_sheet2', compact('data'));
//    }

    public function attachment()
    {
        return view('test.viewr_api_attachment');
    }


    public function approveArtwork($id)
    {
        $pdf = Pdf::where("serial",$id)->first();
        if(!$pdf){
            $str = substr($id, 3);
            $id = substr($str, 0, -3);
            $pdf = Pdf::find($id);
        }
        $pdf->ap_status = 1;
        $pdf->save();
        return true;
    }


    // public function test_pdf(Request $request,$serial = null)
    // {
    //     $ipAddress = $request->ip();
    //     $data = Pdf::withCount('revision')->where("serial",$serial)->first();
    //     if(!$data){
    //         $str = substr($request->id, 3);
    //         $id = substr($str, 0, -3);
    //         $data = Pdf::withCount('revision')->find($id);
    //     }
    //     return view('test.spec_sheet', compact('data', 'ipAddress'));
    // }


    public function downloadPDF($serial)
    {
        $data = Pdf::where("serial",$serial)->first();
        if(!$data){
            return redirect()->back()->with(["message"=>"Record Not Found","status"=>"error"]);
        }
        $pdfUrl = $data->file;
        $pdfContent = Http::get($pdfUrl)->body();
        $fileName = 'Untitled.pdf';
        if(isset($data->name))
        {
            $fileName = @$data->name.'.pdf';
        }

        $pdfPath = storage_path('app/public/' . $fileName);
        file_put_contents($pdfPath, $pdfContent);

        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];
        return response()->download($pdfPath, $fileName, $headers);

    }


    // public function approve_pdf(Request $request,$serial = null)
    // {
    //     if (strpos($_SERVER['HTTP_USER_AGENT'], 'iPhone') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'iOS') !== false) {
    //         $menuhide = 0;
    //     } else if (strpos($_SERVER['HTTP_USER_AGENT'], 'Android') !== false) {
    //         $menuhide = 0;
    //     } else {
    //         $menuhide = 1;
    //     }

    //     $ipAddress = $request->ip();
    //     $data = Pdf::with('usCustomerOrder')->withCount('revision')->where("serial",$serial)->first();
    //     if(!$data){
    //         $str = substr($request->id, 3);
    //         $pdf_id = substr($str, 0, -3);
    //         $data = Pdf::with('usCustomerOrder')->withCount('revision')->find($pdf_id);
    //     }

    //     return view('test.spec_sheet1', compact('data', 'ipAddress', 'menuhide'));
    // }

    // public function approve_pdf2(Request $request, $serial = null)
    // {
    //     $data = Pdf::withCount('revision')->where("serial",$serial)->first();
    //     if(!$data){
    //         $str = substr($request->id, 3);
    //         $id = substr($str, 0, -3);
    //         $data = Pdf::withCount('revision')->find($id);
    //     }
    //     return view('test.spec_sheet2', compact('data'));
    // }

    // public function attachment()
    // {
    //     return view('test.viewr_api_attachment');
    // }

    public function change_status(Request $request, $serial)
    {
        $user = Auth::user();
        $data = Pdf::where("serial",$serial)->first();


        if(!$data){
            return response(['message' => 'Pdf Not Found', 'status' => 'error']);
        }

        if ($request->status == 'revision') {
            $log = new LogsPdf();
            $log->pdf_id = $data->id;
            $log->user_id = $user ? $user->id : null;
            $log->user_type = $user ? $user->role->name : 'Guest';
            $log->status = "revision";
            $log->description = $request->revision;
            $log->save();
            $count = LogsPdf::where('pdf_id', $serial)->where('status', 'revision')->count();
            $data->status = 3;
            $data->save();
            return response(['message' => 'Revision added successfully', 'status' => 'success', 'count' => $count]);
        } elseif ($request->status == 'approve') {
            $log = new LogsPdf();
            $log->pdf_id = $data->id;
            $log->user_id = $user ? $user->id : null;
            $log->user_type = $user ? $user->role->name : 'Guest';
            $log->status = "approve";
            $log->save();
            $data->status = 1;
            if(@$data->invoice_type==1)
            {
                $data->ap_status=2;
                $data->qc_approve = 1;
            }
            $data->end_date = new DateTime();
            $data->save();
            $chat_message = new ChatMessage();
            $chat_message->boldHeader('Share & Approve Alert');
            $chat_message->bold('Print247.us LLC ');
            $chat_message->nline();
            $chat_message->dotline();
            $chat_message->bold('Pdf No. : ' . $data->id);
            $chat_message->nline();
            $chat_message->bold('Job Name. : ' . $data->name);
            $chat_message->nline();
            $chat_message->bold('Customer Name. : ' . $data->customer->company_name);
            $chat_message->nline();
            $chat_message->bold('Rep Name. : ' . $data->sale->name);
            $chat_message->nline();
            $chat_message->bold('Share & Approve is Approved');

            $chat_message->nline();

            $post = array(
                'groupId' => '120363142166215689',

                "text" => $chat_message->pre,
                'token' => 'ddd7547c6c757ad9882375e0fdc7e2b8',
                'instance' => 'print247'
            );
            $response = $this->sendTextGroup($post);


            return response(['message' => 'Approved successfully', 'status' => 'success']);
        } else {
            return response(['message' => 'Something went wrong', 'status' => 'error']);
        }
    }

    public function createShareAndApprove(Request $request, $serial = null)
    {
        $ipAddress = $request->ip();
        $data = Pdf::withCount('revision')->where("serial",$serial)->first();
        if(!$data){
            $str = substr($request->id, 3);
            $id = substr($str, 0, -3);
            $data = Pdf::withCount('revision')->find($id);
        }
        return view('test.spec_sheet', compact('data', 'ipAddress'));
    }

    // public function approveArtwork($id)
    // {
    //     $pdf = Pdf::where("serial",$id)->first();
    //     if(!$pdf){
    //         $str = substr($id, 3);
    //         $id = substr($str, 0, -3);
    //         $pdf = Pdf::find($id);
    //     }
    //     $pdf->ap_status = 1;
    //     $pdf->save();
    //     return true;
    // }

    protected function ipCountry($ip)
    {
        try {
            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => 'https://dqr.biztekapps.us/ipcheck.php?ip=' . $ip,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
            ));

            $response = curl_exec($curl);

            curl_close($curl);
            return $response;
        } catch (Exception $e) {
            return "Error occurred: " . $e->getMessage();
        }
    }
    public function  ai()
    {
        $id=$_REQUEST['id'];
        $check=UsCustomerOrderLatestDetails::where('image',$id)->get()->pluck('dimension','area');
        $dataset=[];
        $all_datasets = [];  // Initialize an array to store multiple datasets

        foreach ($check as $area => $dt) {
            // Decode the JSON string safely
            $dimension = json_decode($dt, true); // true ensures it's decoded as an associative array

            // Check if the decoding was successful and the array is valid
            if (is_array($dimension) && count($dimension) === 3) {
                $dataset = [
                    'l' => @$dimension[0],
                    'w' => @$dimension[1],
                    'h' => @$dimension[2],
                    'value' => @$area,
                ];

                // Add the current dataset to the all_datasets array
                $all_datasets[] = $dataset;
            }
        }


        dd($all_datasets);






    }

}
