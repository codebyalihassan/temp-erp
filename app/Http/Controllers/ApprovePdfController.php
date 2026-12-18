<?php

namespace App\Http\Controllers;

use App\LogsPdf;
use App\Models\FileType;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\Pdf;
use App\Traits\ChatMessage;
use App\Traits\GenerateEncodedToken;
use App\Traits\Whatsapp;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class ApprovePdfController extends Controller
{
    use Whatsapp;
    use GenerateEncodedToken;

    public function pdf(Request $request, $serial = null)
    {
        $ipAddress = $request->ip();
        $data = Pdf::with("invoice_detail")->withCount('revision')->where("serial", $serial)->first();
        if (!$data) {
            $str = substr($request->id, 3);
            $id = substr($str, 0, -3);
            $data = Pdf::withCount('revision')->find($id);
        }
        if ($request->dev == 1) {
            //            $pdf = Pdf::latest()->first();
            //            dd($pdf);
            $query_detail = json_decode($data->invoice_detail->json);
            $image_id = $query_detail->image;
            $image = UsCustomerOrderImg::with("options")->find($image_id);
            dd($query_detail, $image);
            $fileTypes = FileType::find($type);
            dd($query_detail, $fileTypes);
            return view('test.spec_sheet', compact('data', 'ipAddress'));
        }
        if (!$data) {
            abort(404);
        }
        return view('test.spec_sheet_old', compact('data', 'ipAddress'));
    }

    public function downloadPDF($serial)
    {
        $data = Pdf::where("serial", $serial)->first();
        if (!$data) {
            return redirect()->back()->with(["message" => "Record Not Found", "status" => "error"]);
        }
        $pdfUrl = $data->file;

        $fileName = $data->name ?? "Untitled";
        $fileName = preg_replace("/[^a-zA-Z0-9]/", " ", $fileName);
        $fileName = preg_replace('/\s+/', ' ', $fileName);
        $fileName .= ".pdf";

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0', // Firebase needs this
            ])->withOptions([
                'verify' => false,       // fix SSL issues on shared hosting
                'allow_redirects' => true,
            ])->get($pdfUrl);

            if (!$response->successful()) {
                throw new \Exception("Error downloading file: HTTP " . $response->status());
            }

            return response($response->body(), 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
        } catch (\Exception $e) {
            return back()->with([
                'status' => 'error',
                'message' => "Failed to download PDF. Error: " . $e->getMessage()
            ]);
        }
    }


    public function approve_pdf(Request $request, $serial = null)
    {
        //        return redirect("admin/pdfs");
        if (strpos($_SERVER['HTTP_USER_AGENT'], 'iPhone') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'iOS') !== false) {
            $menuhide = 0;
        } else if (strpos($_SERVER['HTTP_USER_AGENT'], 'Android') !== false) {
            $menuhide = 0;
        } else {
            $menuhide = 1;
        }

        $ipAddress = $request->ip();
        $data = Pdf::with('usCustomerOrder')->withCount('revision')->where("serial", $serial)->first();
        if (!$data) {
            $str = substr($request->id, 3);
            $pdf_id = substr($str, 0, -3);
            $data = Pdf::with('usCustomerOrder')->withCount('revision')->find($pdf_id);
        }
        $server1 = setting('admin.artwork_server_1');
        $server2 = setting('admin.artwork_server_2');


        return view('test.spec_sheet1', compact('data', 'ipAddress', 'menuhide', 'server1', 'server2'));
    }

    public function attachment()
    {
        return view('test.viewr_api_attachment');
    }

    public function change_status(Request $request, $serial)
    {
        return response(['message' => 'Access Denied', 'status' => 'error']);
        $user = Auth::user();
        $data = Pdf::where("serial", $serial)->first();


        if (!$data) {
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
            if (@$data->invoice_type == 1) {
                $data->ap_status = 2;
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

    public function approveArtwork($id)
    {
        $pdf = Pdf::where("serial", $id)->first();
        if (!$pdf) {
            $str = substr($id, 3);
            $id = substr($str, 0, -3);
            $pdf = Pdf::find($id);
        }
        $pdf->ap_status = 1;
        $pdf->save();
        return true;
    }

    public function getFile(Request $request)
    {
        $link = $request->link;
        $link = str_replace("http://imp.biztekapps.us/", "", $link);
        $link = str_replace("http://imp1.biztekapps.us/", "", $link);
        $link = str_replace("http://imp3.biztekapps.us/", "", $link);
        $sName = $request->sName;
        $url = "http://upload.print247.us/test.html?link=$link&sName=$sName";
        // dd($url);
        return redirect($url);
    }

    /**
     * Generate a fresh token and redirect to approve-pdf URL
     * This allows links to work even after PDF is downloaded
     */
    public function generatePdfToken(Request $request)
    {
        $token = $request->token;
        $id = $this->decodeLongSafeToken($token);

        $pdf = Pdf::find($id);
        if (!$pdf) {
            abort(404, 'PDF not found');
        }
        $token = $this->generateToken($pdf->serial);
        return redirect("https://approve.print247.us/approve-pdf/{$pdf->serial}?token={$token}");
    }
}
