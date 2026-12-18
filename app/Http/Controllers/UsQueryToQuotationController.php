<?php

namespace App\Http\Controllers;

use App\AdminSetting;
use App\CountrySource;
use App\DhlFuelSubcharge;
use App\FixCharge;
use App\Models\Customer;
use App\Models\UpsShipmentCost;
use App\Models\UsCustomerInvoice;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsCustomerQuotation;
use App\Models\UsQueryToQuotation;
use App\Models\UsQueryToQuotationDetails;
use App\Adapters\WhatsAppAdapter;
use App\Traits\order;
use App\UpsFuelSubcharge;
use App\UpsShipmentService;
use App\Services\Quotes\Quote2Builder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use App\Models\UsCustomerOrderLastest;
use App\UserUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;


class UsQueryToQuotationController extends Controller
{
    use order;

    public function index()
    {
//        $quotaions=UsQueryToQuotation::where('id','!=','22222222222')->delete();
//        $quotaions2=UsQueryToQuotationDetails::where('id','!=','22222222222')->delete();

        $quotaions = UsCustomerOrderLastest::orderBy('id', 'desc')->get();
//        dd($quotaions);
        return view('vendor.voyager.query-to-quotation.browse', compact('quotaions'));
    }

    public function show($id)
    {
        // if($id == 16518 && !checkUserRoles("developer")){
        //     return redirect('/admin/us-customer-order-latests')->with(["alert-type"=>"error","message"=>"Access Error"]);

        // }
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'customer')->with('usOrderImg')
            ->find($id);
        $this->weight_calculate($order_taking);
        foreach ($order_taking->order_Detail as $singleorderdetail) {
            if ($singleorderdetail->type == 1 || $singleorderdetail->type == 2 || $singleorderdetail->type == 3 || $singleorderdetail->type == 4) {
                $this->shipmentPriceOfCountry23($singleorderdetail, 1);
            }
        }
        $user = Auth::user();
        $user_id = $user->id;
        $childIds = [];
        // $viewFile = 'vendor.voyager.query-to-quotation.read';
        // if($user_id == 43 || $user_id == 15){
            $viewFile = 'vendor.voyager.query-to-quotation.read';
        if($order_taking->customer->company_id==2){
            $viewFile = 'vendor.voyager.query-to-quotation.read-for-colorwing';

        }
        if(@$_REQUEST['new_quote']==1) {
            $viewFile = 'vendor.voyager.query-to-quotation.read-for-colorwing';

        }

//        ddWithUserId(54,$order_taking->customer->company_id);



        // }
        if(checkUserRoles('sale-head')){
            $childIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
        }
        if (checkUserRoles('admin','supervisor','quote_view') || (in_array($user_id,[$order_taking->sale_representative_id, $order_taking->customer->sale_representative]) || in_array($order_taking->sale_representative_id,$childIds))) {
            if(checkUserRoles('sales')){
                if($order_taking->status_order==4 || $order_taking->status_order==5 ){
                    return view($viewFile, compact('order_taking'));
                }else{
                    return redirect('/admin/us-customer-order-latests')->with(["alert-type"=>"error","message"=>"Access Error"]);
                }
            }else{
                return view($viewFile, compact('order_taking'));

            }
        } else {
            return redirect('/admin/us-customer-order-latests')->with(["alert-type"=>"error","message"=>"Access Error"]);
        }


//        dd($order_taking);
    }

    /**
     * Load the order for Quote 2 and enforce the same access rules as the classic quote.
     * Returns the order, or a redirect response when the user is not allowed to see it.
     */
    private function loadQuote2Order($id)
    {
        $order_taking = UsCustomerOrderLastest::with([
            'order_Detail.all_finishing.finish_name.attribute',
            'order_Detail.material',
            'order_Detail.usOrderdelImg',
            'customer.company',
            'usOrderImg',
            'sale_represent',
        ])->find($id);
        if (!$order_taking) {
            abort(404);
        }
        $this->weight_calculate($order_taking);
        $user = Auth::user();
        $user_id = $user->id;
        $childIds = [];
        if (checkUserRoles('sale-head')) {
            $childIds = UserUser::where('parent_id', $user->id)->pluck('child_id')->toArray();
        }
        $allowed = checkUserRoles('admin', 'supervisor', 'quote_view')
            || in_array($user_id, [$order_taking->sale_representative_id, optional($order_taking->customer)->sale_representative])
            || in_array($order_taking->sale_representative_id, $childIds);
        if (!$allowed) {
            return redirect('/admin/us-customer-order-latests')->with(['alert-type' => 'error', 'message' => 'Access Error']);
        }
        if (checkUserRoles('sales') && !in_array((int) $order_taking->status_order, [4, 5], true)) {
            return redirect('/admin/us-customer-order-latests')->with(['alert-type' => 'error', 'message' => 'Access Error']);
        }

        return $order_taking;
    }

    /**
     * @param string|null $layout mylar|folding|rigid|label; null = pick from each item's product category
     */
    public function showQuote2(Request $request, $id, $layout = null)
    {
        $order_taking = $this->loadQuote2Order($id);
        if (!$order_taking instanceof UsCustomerOrderLastest) {
            return $order_taking;
        }

        $quote = (new Quote2Builder())->build($order_taking, $layout, $request->query('variant'), $request->query('ship'));

        return view('vendor.voyager.query-to-quotation.quote2', compact('order_taking', 'quote'));
    }

    public function downloadQuote2(Request $request, $id)
    {
        $order_taking = $this->loadQuote2Order($id);
        if (!$order_taking instanceof UsCustomerOrderLastest) {
            return $order_taking;
        }

        $quote = (new Quote2Builder())->build($order_taking, $request->query('layout'), $request->query('variant'), $request->query('ship'));

        $forPdf = true;
        $pdf = Pdf::loadView('vendor.voyager.query-to-quotation.quote2', compact('order_taking', 'quote', 'forPdf'))
            ->setPaper('letter', 'portrait');
        $pdf->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        $name = 'Packaging-Quote-'.preg_replace('/[^A-Za-z0-9\-]+/', '-', (string) $order_taking->order_ref).'.pdf';

        return $pdf->download($name);
    }

    public function showwithoutadmin($id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'customer')->with('usOrderImg')
            ->find($id);
        $this->weight_calculate($order_taking);
        foreach ($order_taking->order_Detail as $singleorderdetail) {
            if ($singleorderdetail->type == 1 || $singleorderdetail->type == 2 || $singleorderdetail->type == 3 || $singleorderdetail->type == 4) {
                $this->shipmentPriceOfCountry23($singleorderdetail, 1);
            }
        }

                    return view('vendor.voyager.query-to-quotation.read', compact('order_taking'));

//        dd($order_taking);
    }

    /**
     * Developer-only: email quote via Account Mail API.
     * See public/ACCOUNT_MAIL_API.md — POST /api/send-account-mail
     * target=self|sale_agent
     */
    public function shareQuoteEmail(Request $request, $id)
    {
        if (!checkUserRoles('developer', 'it_department')) {
            return response()->json(['status' => false, 'message' => 'Access denied.'], 403);
        }

        $orderTaking = UsCustomerOrderLastest::with(['customer', 'sale_represent'])->find($id);
        if (!$orderTaking) {
            return response()->json(['status' => false, 'message' => 'Quote not found.'], 404);
        }

        $target = $request->input('target', 'self');
        $body = trim((string) $request->input('body', ''));
        if ($body === '') {
            return response()->json(['status' => false, 'message' => 'Quote text is empty.'], 422);
        }

        $authUser = Auth::user();
        $toEmail = null;
        $toName = null;

        if ($target === 'sale_agent') {
            if (checkUserRoles('sales')) {
                return response()->json(['status' => false, 'message' => 'Sale agent email is not available for sales users.'], 403);
            }
            $saleAgent = $orderTaking->sale_represent;
            $toEmail = optional($saleAgent)->email;
            $toName = optional($saleAgent)->name ?: 'Sale Agent';
            if (!$toEmail) {
                return response()->json(['status' => false, 'message' => 'Sale agent email is not set.'], 422);
            }
        } else {
            $toEmail = optional($authUser)->email;
            $toName = optional($authUser)->name ?: 'User';
            if (!$toEmail) {
                return response()->json(['status' => false, 'message' => 'Your email is not set.'], 422);
            }
        }

        $ccEmails = $this->normalizeShareEmailList($request->input('cc'));
        $bccEmails = $this->normalizeShareEmailList($request->input('bcc'));

        $invalid = array_merge(
            $this->invalidShareEmails($ccEmails),
            $this->invalidShareEmails($bccEmails)
        );
        if (!empty($invalid)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid email address(es): ' . implode(', ', $invalid),
            ], 422);
        }

        // Do not CC/BCC the same address as To.
        $ccEmails = array_values(array_filter($ccEmails, function ($email) use ($toEmail) {
            return strcasecmp($email, $toEmail) !== 0;
        }));
        $bccEmails = array_values(array_filter($bccEmails, function ($email) use ($toEmail, $ccEmails) {
            if (strcasecmp($email, $toEmail) === 0) {
                return false;
            }
            foreach ($ccEmails as $cc) {
                if (strcasecmp($email, $cc) === 0) {
                    return false;
                }
            }
            return true;
        }));

        $subject = 'Print247 Formal Quotation — ' . ($orderTaking->order_ref ?: ('#' . $orderTaking->id));
        $plainText = preg_replace('/\*([^*\n]+)\*/', '$1', $body);
        $htmlBody = e($body);
        $htmlBody = preg_replace('/\*([^*\n]+)\*/', '<strong>$1</strong>', $htmlBody);
        $htmlBody = nl2br($htmlBody);
        $htmlBody = '<div style="font-family:Georgia,\'Times New Roman\',serif;font-size:14px;line-height:1.6;color:#111827;">'
            . $htmlBody
            . '</div>';

        $payload = [
            'to' => $toEmail,
            'subject' => $subject,
            'text' => $plainText,
            'html' => $htmlBody,
        ];

        if (!empty($ccEmails)) {
            $payload['cc'] = $ccEmails;
        }
        if (!empty($bccEmails)) {
            $payload['bcc'] = $bccEmails;
        }

        if ($authUser && $authUser->email && strcasecmp($authUser->email, $toEmail) !== 0) {
            $payload['replyTo'] = $authUser->email;
        }

        $apiResult = $this->sendQuoteViaAccountMailApi($payload);
        if ($apiResult['ok']) {
            $from = data_get($apiResult, 'data.from', 'configured account mailbox');
            $parts = ['Email sent to ' . $toName . ' (' . $toEmail . ') from ' . $from];
            if (!empty($ccEmails)) {
                $parts[] = 'CC: ' . implode(', ', $ccEmails);
            }
            if (!empty($bccEmails)) {
                $parts[] = 'BCC: ' . implode(', ', $bccEmails);
            }
            return response()->json([
                'status' => true,
                'channel' => 'account_mail_api',
                'message' => implode(' · ', $parts),
                'api' => $apiResult['data'] ?? null,
            ]);
        }

        return response()->json([
            'status' => false,
            'message' => 'Could not send email. Account Mail API: ' . ($apiResult['message'] ?? 'failed'),
        ], 500);
    }

    /**
     * @param  mixed  $raw
     * @return array<int,string>
     */
    protected function normalizeShareEmailList($raw): array
    {
        if (is_array($raw)) {
            $parts = $raw;
        } else {
            $parts = preg_split('/[,;\n]+/', (string) $raw) ?: [];
        }

        $emails = [];
        foreach ($parts as $part) {
            $email = strtolower(trim((string) $part));
            if ($email === '') {
                continue;
            }
            $emails[$email] = $email;
        }

        return array_values($emails);
    }

    /**
     * @param  array<int,string>  $emails
     * @return array<int,string>
     */
    protected function invalidShareEmails(array $emails): array
    {
        $invalid = [];
        foreach ($emails as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $invalid[] = $email;
            }
        }
        return $invalid;
    }

    /**
     * Developer-only: send quote text via project WhatsAppAdapter (wabiz).
     * target=self|sale_agent
     */
    public function shareQuoteWhatsapp(Request $request, $id)
    {
        if (!checkUserRoles('developer', 'it_department')) {
            return response()->json(['status' => false, 'message' => 'Access denied.'], 403);
        }

        $orderTaking = UsCustomerOrderLastest::with(['sale_represent'])->find($id);
        if (!$orderTaking) {
            return response()->json(['status' => false, 'message' => 'Quote not found.'], 404);
        }

        $target = $request->input('target', 'self');
        $body = trim((string) $request->input('body', ''));
        if ($body === '') {
            return response()->json(['status' => false, 'message' => 'Quote text is empty.'], 422);
        }

        $authUser = Auth::user();
        $toNumber = '';
        $toName = '';

        if ($target === 'sale_agent') {
            if (checkUserRoles('sales')) {
                return response()->json(['status' => false, 'message' => 'Sale agent WhatsApp is not available for sales users.'], 403);
            }
            $saleAgent = $orderTaking->sale_represent;
            $toNumber = preg_replace('/\D+/', '', (string) optional($saleAgent)->whatsapp);
            $toName = optional($saleAgent)->name ?: 'Sale Agent';
            if ($toNumber === '') {
                return response()->json(['status' => false, 'message' => 'Sale agent WhatsApp number is not set.'], 422);
            }
        } else {
            $toNumber = preg_replace('/\D+/', '', (string) optional($authUser)->whatsapp);
            $toName = optional($authUser)->name ?: 'User';
            if ($toNumber === '') {
                return response()->json(['status' => false, 'message' => 'Your WhatsApp number is not set.'], 422);
            }
        }

        try {
            $whatsapp = app(WhatsAppAdapter::class);
            if (!$whatsapp->isProviderConfigured()) {
                return response()->json([
                    'status' => false,
                    'message' => 'WhatsApp is not configured on the server.',
                ], 503);
            }

            $result = $whatsapp->sendTextToChat($toNumber, $body, 'quote-share');
            if (!empty($result['ok'])) {
                return response()->json([
                    'status' => true,
                    'channel' => 'whatsapp',
                    'message' => 'WhatsApp message sent to ' . $toName . ' (' . $toNumber . ')',
                ]);
            }

            return response()->json([
                'status' => false,
                'message' => $result['message'] ?? 'Failed to send WhatsApp message.',
            ], 500);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'WhatsApp send failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Call Account Mail API: POST /api/send-account-mail
     * @param  array<string,mixed>  $payload
     * @return array{ok:bool,message:string,data?:mixed}
     */
    protected function sendQuoteViaAccountMailApi(array $payload): array
    {
        $baseUrl = rtrim((string) config(
            'services.account_mail.base_url',
            'https://zoho-chat-node-t3qv.vercel.app'
        ), '/');
        $timeout = (int) config('services.account_mail.timeout', 60);
        $endpoint = $baseUrl . '/api/send-account-mail';

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->asJson()
                ->post($endpoint, $payload);

            $data = $response->json();
            if (!is_array($data)) {
                $data = ['raw' => $response->body()];
            }
            if ($response->successful() && !empty($data['success'])) {
                return [
                    'ok' => true,
                    'message' => (string) ($data['message'] ?? 'Email sent successfully'),
                    'data' => $data['data'] ?? $data,
                ];
            }

            $error = (string) ($data['error'] ?? $data['message'] ?? ('HTTP ' . $response->status()));
            return [
                'ok' => false,
                'message' => $error,
                'data' => $data,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

//    public function download_pdf($id)
//    {
//        $pdf = PDF::loadFile("https://erp.print247.us/admin/us-query-to-quotation/$id");
//        return $pdf->download("quotation_$id.pdf");
//    }
//    public function download_pdf($id)
//    {
//        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'customer')->with('usOrderImg')
//            ->find($id);
//        $this->weight_calculate($order_taking);
//        foreach ($order_taking->order_Detail as $singleorderdetail) {
//            if ($singleorderdetail->type == 1 || $singleorderdetail->type == 2 || $singleorderdetail->type == 3 || $singleorderdetail->type == 4) {
//                $this->shipmentPriceOfCountry23($singleorderdetail, 1);
//            }
//        }
//
//        $html=view('vendor.voyager.query-to-quotation.read', compact('order_taking'))->render();
//
//        $html = view('vendor.voyager.query-to-quotation.read', compact('order_taking'))->render();
//
//        // Load DomPDF
//        $dompdf = new \Dompdf\Dompdf();
//
//        // Load HTML content
//        $dompdf->loadHtml($html);
//
//        // Set paper size and orientation
//        $dompdf->setPaper('A4', 'portrait');
//
//        // Render the HTML as PDF
//        $dompdf->render();
//
//        // Output the generated PDF
//        return $dompdf->stream('document-'.$id.'.pdf', [
//            'Attachment' => true
//        ]);
//    }

    public function show1($id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'customer')->with('usOrderImg')
            ->find($id);
        $detail=UsCustomerOrderLatestDetails::find(@$_REQUEST['detailid']);
        $order_taking->order_Detail = collect([$detail]);

        $this->weight_calculate($order_taking);
        foreach ($order_taking->order_Detail as $singleorderdetail) {
            if ($singleorderdetail->type == 1 || $singleorderdetail->type == 2 || $singleorderdetail->type == 3 || $singleorderdetail->type == 4) {
                $this->shipmentPriceOfCountry23($singleorderdetail, 1);
            }
        }

                    return view('vendor.voyager.query-to-quotation.read', compact('order_taking'));


//        dd($order_taking);
    }
    function makeBoldText($orimessage)
    {
        $styles = array('*' => 'b', '_' => 'i', '~' => 'strike');

        return preg_replace_callback('/(?<!\w)([*~_])(.+?)\1(?!\w)/',
            function ($m) use ($styles) {
                return '<' . $styles[$m[1]] . '>' . $m[2] . '</' . $styles[$m[1]] . '>';
            },
            $orimessage);

    }

    public function download_pdf($id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'customer')->with('usOrderImg')
            ->find($id);

        if (!$order_taking) {
            return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Order not found']);
        }

        $this->weight_calculate($order_taking);
        foreach ($order_taking->order_Detail as $singleorderdetail) {
            if ($singleorderdetail->type == 1 || $singleorderdetail->type == 2 || $singleorderdetail->type == 3 || $singleorderdetail->type == 4) {
                $this->shipmentPriceOfCountry23($singleorderdetail, 1);
            }
        }
        return redirect('/admin/us-customer-order-latests/' . $id . '/quote');
    }

    public function save_as_pdf($id)
    {
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'customer')->with('usOrderImg')
            ->find($id);

        if (!$order_taking) {
            return redirect()->back()->with(['alert-type' => 'error', 'message' => 'Order not found']);
        }

        $this->weight_calculate($order_taking);
        foreach ($order_taking->order_Detail as $singleorderdetail) {
            if ($singleorderdetail->type == 1 || $singleorderdetail->type == 2 || $singleorderdetail->type == 3 || $singleorderdetail->type == 4) {
                $this->shipmentPriceOfCountry23($singleorderdetail, 1);
            }
        }

        return view('vendor.voyager.query-to-quotation.save-as-pdf', compact('order_taking'));
    }

    public function shipmentPriceOfCountry23($order_detail, $country_id)
    {
        $countries = ["pak", "china", "usa"];
        $country = CountrySource::find($country_id);
        $countryName = strtolower($country->name);

        $selectedCountry = array_filter($countries, function ($country) use ($countryName) {
            return strpos($countryName, $country) !== false;
        });
        $selectedCountry = array_values($selectedCountry);
        $country = $selectedCountry[0];
        $weight = $order_detail->wps;
        foreach ($weight as $key => $value) {
            $qty = $order_detail->qty[$key];
            $newShipment = [];
            $shipmentRate = UpsShipmentService::where("status", "active")->get();
            foreach ($shipmentRate as $rate) {
                $value_new = $rate->unit == "lb" ? $value * 2.20462 : (int)$value;
                $value_new = (int)$value_new;
                $value_new = $value_new + 1;
                $shipmentCost = $rate->shipmentCosts->where("from", "<=", $value_new)->where("to", ">=", $value_new)->first();
                if (!$shipmentCost) {

                    $shipmentCost = $rate->shipmentCosts->where("from", $value_new)->where("to", $value_new)->first();
                }
                $countryRate = @$shipmentCost[$country . "_total"];

                if ($rate->id == 9) {
                    if (@$value_new > 70) {
                        $countryRate *= $value_new;
                        $countryRate = $countryRate * 2;
//                        dd($value_new,$countryRate);
                    }
                    $date = date('Y-m-d');

                    $fuelSubCharge = DhlFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first("rate") ?? DhlFuelSubcharge::latest()->first("rate");
                    $rate_fuel = $fuelSubCharge->rate;
//                    dd($rate);
                    $total = $countryRate + (($countryRate / 100) * $rate_fuel);
//                    dd($total);
                    $newShipment[$rate->id] = $total;
                } elseif ($rate->id == 2) {

                    $countryRate *= $value_new;
//                    dd($rate);
                    $newShipment[$rate->id] = $countryRate;


                } else {
                    if (@$shipmentCost->from >= 151) {
                        $countryRate *= $value_new;
                    }
                    $countryRate /= $qty;
                    $date = date('Y-m-d');
                    $fuelSubCharge = UpsFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first("rate") ?? UpsFuelSubcharge::latest()->first("rate");
                    $rate_fuel = $fuelSubCharge->rate;
                    $fix_rate_misc = FixCharge::where('key_name', 'misc_charge')->first();
                    $countryRate = rate_fuel($countryRate, $fix_rate_misc, $rate_fuel) * $qty;

                    $newShipment[$rate->id] = $countryRate;
                }
            }
            $sku = $key + 1;
            $order_detail["shipment_rate$sku"] = $newShipment;
        }
    }


}
