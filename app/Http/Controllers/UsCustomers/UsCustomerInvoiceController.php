<?php

namespace App\Http\Controllers\UsCustomers;

use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\Teststripe;
use App\Models\UsCustomerInvoice;
use App\Models\UsCustomerInvoiceDetail;
use App\Models\UsCustomerQuotation;
use App\Models\WhatsappApiMessage;
use App\Models\WhatsappGroup;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Mail;
use phpDocumentor\Descriptor\Interfaces\VisibilityInterface;
use phpDocumentor\Descriptor\Tag\ReturnDescriptor;
use SoapClient;
use SoapHeader;

class UsCustomerInvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    use Whatsapp;

public function soapcall()
{

    //Configuration
    $access = "4DC2BD21899B2415";
    $userid = "haroon_print247";
    $passwd = "Biztek!print247";
    $wsdl = "wsdl/Track.wsdl";
    $operation = "ProcessTrack";
    $endpointurl = 'https://onlinetools.ups.com/webservices/Track';
    $outputFileName = "XOLTResults.txt";
    $result = "Result.txt";

    function processTrack()
    {
        //create soap request
        $req['RequestOption'] = '15';
        $tref['CustomerContext'] = 'Add description here';
        $req['TransactionReference'] = $tref;
        $request['Request'] = $req;
        $request['InquiryNumber'] = '1Z428AE88802152614';
        $request['TrackingOption'] = '01';

        echo "Request.......\n";
//	print_r($request);
        echo "\n\n";
        return $request;
    }

    try
    {

        $mode = array
        (
            'soap_version' => 'SOAP_1_1',  // use soap 1.1 client
            'trace' => 1
        );

        // initialize soap client
        $client = new SoapClient($wsdl , $mode);

        //set endpoint url
        $client->__setLocation($endpointurl);


        //create soap header
        $usernameToken['Username'] = $userid;
        $usernameToken['Password'] = $passwd;
        $serviceAccessLicense['AccessLicenseNumber'] = $access;
        $upss['UsernameToken'] = $usernameToken;
        $upss['ServiceAccessToken'] = $serviceAccessLicense;

        $header = new SoapHeader('http://www.ups.com/XMLSchema/XOLTWS/UPSS/v1.0','UPSSecurity',$upss);
        $client->__setSoapHeaders($header);


        //get response
        $resp = $client->__soapCall($operation ,array(processTrack()));


        dd($resp);

        //get status
//    echo "Response Status: " . $resp->Response->ResponseStatus->Description ."\n";
//    echo "Response Status: " .$client->__getLastResponse() ."\n";



        //save soap request and response to file
        $fw = fopen($outputFileName , 'w');
//    fwrite($fw , "Request: \n" . $client->__getLastRequest() . "\n");
        fwrite($fw , $client->__getLastResponse());
        fclose($fw);




    }
    catch(Exception $ex)
    {
        print_r ($ex);
    }

}

    public function us_customer_pkr_invoices(){
//
//        $data=file_get_contents("XOLTResult.txt");
//
//        $this->soapcall();
//
//        dd($data);
//        $data1 = explode(">",$data);
//
//        dd($data1);
//
//        exit();



        $invoices=UsCustomerInvoice::orderBy('id','desc')->where('inv_type','invoice')->get();
        $dollar_current_price=$this->dollar_current_price();
        $total_pkr=[];
        foreach ($invoices as $invoice){
//            dd($invoice);
            $total_pkr[]= $invoice->dollar_rate * $invoice->total;

        }
        $total_pkr=array_sum($total_pkr);

        return view('vendor.voyager.us-customer-invoice.browse_pkr',compact('invoices','dollar_current_price','total_pkr'));
    }


    public function test (Request $request)
    {
        $state= Teststripe::find(18);
        $state->state = "before function start hello";
        $state->save();

      //  return $request->data['object']['amount_total'];
        $state= Teststripe::find(18);
        $state->state = "before function start";
        $state->save();

        //$data=$this->webhookCall->payload['data']['object'];

        $payment_link=$request->data['object']['payment_link'];
        $invoice=UsCustomerInvoice::where('link_id',$payment_link)->first();
//        $customer_id=$data['metadata']['customer_id'];
        $stripe_charged_fee=$request->data['object']['metadata']['stripe_charged_fee'];
        $amount=($request->data['object']['amount_total'])/100;
        $amount=$amount-$stripe_charged_fee;
        $data=json_encode($request->all());
        $test=new Teststripe();
        $test->state=$data;
        $test->save();


        $state= Teststripe::find(18);
        $state->state = "save web hook response";
        $state->save();

        try {
            if ($invoice->attach_proof) {
                $img = $invoice->attach_proof;
            } else {
                $img = 'no_image.jpg';
            }
//dd($request);
            $max=PaymentTransaction::max('xid');

            $state= Teststripe::find(18);
            $state->state = "payment object create";
            $state->save();
            $payment_transaction=new PaymentTransaction();
            $payment_transaction->proof=$img;
            $payment_transaction->xid=$max+1;
            $payment_transaction->transaction_type="payment_in";
            $payment_transaction->amount=$amount;
            $payment_transaction->reference_id=$invoice->customer_id;
            $payment_transaction->reference_type="customer";

            $payment_transaction->reference_number=$payment_link;
            $payment_transaction->account_id=2;
            $payment_transaction->invoice_no=$invoice->id;
            $payment_transaction->payment_gateway='stripe';
            //  $time=date('H:i:s');




               $combinedDT = date('Y-m-d H:i:s');
              $payment_transaction->date=$combinedDT;

            $payment_transaction->save();


            $state= Teststripe::find(18);
            $state->state = "payment object save";
            $state->save();
        }
        catch (\Exception $e)
        {



            $state= Teststripe::find(18);
            $state->state = $e;
            $state->save();
        }
    }

    public function index()
    {
//        $data=file_get_contents('https://www.forex.pk/open-rates.php');
//
//        str_replace('<td align="center">USD-DD</td>',$data);
//        dd($data);
        $invoices=UsCustomerInvoice::orderBy('id','desc')->where('inv_type','invoice')->get();
        $negative_invoices=UsCustomerInvoice::with('invoice_detail')->wherehas('invoice_detail',function ($query){
            $query->where('unit_price','<',0);
        })->orderBy('id','desc')->where('inv_type','invoice')->get();
//        UsCustomerInvoiceDetail::where('unit_price','',)
//        dd($negative_invoices);

        return view('vendor.voyager.us-customer-invoice.browse',compact('invoices'));
    }
    function makeBoldText($orimessage) {
        $styles = array ( '*' => 'b', '_' => 'i', '~' => 'strike');

        return preg_replace_callback('/(?<!\w)([*~_])(.+?)\1(?!\w)/',
            function($m) use($styles) {
                return '<'. $styles[$m[1]]. '>'. $m[2]. '</'. $styles[$m[1]]. '>';
            },
            $orimessage);

    }

    public function total_invoice(){
        $invoices=UsCustomerInvoice::orderBy('id','desc')->where('inv_type','invoice')->get()->groupBy('customer_id');
        $arr=[];
        foreach ($invoices as $invoice){
            foreach ($invoice as $inv){
                $inv->change_total=(int) $inv->total;
            }

        }
        foreach ($invoices as $invoice){
            $invoice->change_group =($invoice->groupBY("change_total"));
            foreach ($invoice->change_group as $change){
//                dd($change);
                if (count($change) > 1){
                    $arr[]=$change;
                }
            }
        }
        dd($invoices,$arr);
        return view('vendor.voyager.total_invoice.browse',compact('invoices'));
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $customers=Customer::where('type','usa')->with('open_payments')->get();

        $maxId=UsCustomerInvoice::max('id');

        return view('vendor.voyager.us-customer-invoice.create',compact('customers','maxId'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function dollar_current_price(){
        try{

        $httpClient = new \GuzzleHttp\Client();

        $response = $httpClient->get('https://www.forex.com.pk/inter_bank_rates.asp');

        $htmlString = (string) $response->getBody();

        $array = preg_split("/\r\n|\n|\r/", $htmlString);

        $us_dollar=trim(strip_tags($array[364])," \t\t\t  &nbsp;");


        if ($us_dollar == "US Dollar" ){
            $data=(double)trim(strip_tags($array[365])," ");
        }else{
            $message=new ChatMessage();
            $message->boldHeader('Exchange Rate Conflict');
            $message->dotline();
            $message->detail('There is an issue with Exchange rate');
            $message->nline();
            $message->dotline();

            $whatsapp_group=WhatsappGroup::where('name','exchange_rate_alert')->where('is_active',1)->first();
            $number=($whatsapp_group->groupDetails);



                foreach ($number as $key1=> $numb) {

                    $mobile_no=($numb->number->mobile_no);
                    $numb1=(string)$mobile_no;

                    $btn_arr = [

                        [
                            "id" => "1",
                            "text" => "Approve"
                        ],
                    ];

                        $post = array('number' => $numb1,"text"=>$message->pre,'token'=>'e575949feaea3f032eef6d6fc719e709','instance'=>'biotech');
                        $msg_response = $this->sendText($post);

                }

            $data=0;
        }

        return $data;
    }
        catch (\Exception $e)
        {
            $message=new ChatMessage();
            $message->boldHeader('Exchange Rate Conflict');
            $message->dotline();
            $message->detail('There is an issue with Exchange rate');
            $message->nline();
            $message->dotline();

            $whatsapp_group=WhatsappGroup::where('name','exchange_rate_alert')->where('is_active',1)->first();
            $number=($whatsapp_group->groupDetails);



            foreach ($number as $key1=> $numb) {

                $mobile_no=($numb->number->mobile_no);
                $numb1=(string)$mobile_no;

                $btn_arr = [

                    [
                        "id" => "1",
                        "text" => "Approve"
                    ],
                ];

                $post = array('number' => $numb1,"text"=>$message->pre,'token'=>'e575949feaea3f032eef6d6fc719e709','instance'=>'biotech');
                $msg_response = $this->sendText($post);

            }

            $data=0;
        return  $data;}
   }
    public function store(Request $request)
    {


        $dollar_current_price=$this->dollar_current_price();
//        dd($request->all());
        try {
            $us_customer_inv=new UsCustomerInvoice();
            $us_customer_inv->inv_type="invoice";
            $us_customer_inv->customer_id=$request->customer_id;
            $us_customer_inv->ship_to=$request->ship_to;
            $time=date('H:i:s');
            $date=$request->date;
            $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
            $us_customer_inv->date=$combinedDT;
            $us_customer_inv->sale_person=$request->sale_person;
            $us_customer_inv->po_num=$request->po_num;
            $us_customer_inv->ship_via=$request->ship_via;
            $us_customer_inv->expected_delivery_date=$request->expected_delivery_date;
            $us_customer_inv->sub_total=$request->sub_total;
            $us_customer_inv->tax_per=$request->tax_per;
            $us_customer_inv->tax=$request->tax;
            $us_customer_inv->discount_amount=$request->discount_amount;
            $us_customer_inv->total=$request->total;
            $us_customer_inv->quotation_id=$request->quotation_id;
            $us_customer_inv->terms=json_encode($request->terms);
            $us_customer_inv->dollar_rate=$dollar_current_price;

            $us_customer_inv->save();
            if ($request->quotation_id){
                $quotation=UsCustomerQuotation::find($request->quotation_id);
                $quotation->status_migrate	= 1;
                $quotation->save();
            }
            foreach ($request->heading as $key=> $heading){
                $us_customer_inv_detail=new UsCustomerInvoiceDetail();
                $us_customer_inv_detail->invoice_id=$us_customer_inv->id;
                $us_customer_inv_detail->heading=$heading;
                $us_customer_inv_detail->detail=$request->detail[$key];
                $us_customer_inv_detail->unit_quantity=$request->unit_quantity[$key];
                $us_customer_inv_detail->unit_price=$request->unit_price[$key];
                $us_customer_inv_detail->line_total=$request->line_total[$key];
                $us_customer_inv_detail->save();
            }
            if(!empty($request->payment_id)) {
                foreach ($request->payment_id as $pid) {

                    $payment_transaction = PaymentTransaction::find($pid);
                    $payment_transaction->invoice_no = $us_customer_inv->id;
                    $payment_transaction->save();
                }
            }
            if ($request->autogen){

                return redirect('admin/us-customer-quotations')->with(['message'=>'Successfully Saved','alert-type'=>'success']);
            }
            return redirect('admin/us-customer-invoice')->with(['message'=>'Successfully Saved','alert-type'=>'success']);
        }catch (\Exception $e){
            dd($e);
            return view('errors.404');
        }


    }

    public function send_email(Request $request){
        $id=$request->invoice_id;
        $invoice=UsCustomerInvoice::with('customer')->find($id);
//          dd($request->all(),$invoice);
        $data["email"]=$request->get("email");
        $data["cc"]=$request->get("email_cc");
        $data["bcc"]=$request->get("email_bcc");
        $data["invoice"]=$invoice;
        $data["subject"]='Invoice';
        $data["client_name"]=$invoice->customer->name;

        // $pdf_content = [
        //     'name'          => "Haroon",
        //     // 'content'       => $request->input('message'),
        //     'quotation'       => $quotation,

        // ];
        $receive_amount=Customer::where('type','usa')->with(['open_close_payments'=>function ($q) use($id) {
            $q->where('invoice_no',$id);
        }])->find($invoice->customer_id);
        $receive_amount=$receive_amount->open_close_payments->sum('amount');
        $data["receive_amount"]=$receive_amount;

        $pdf = PDF::loadView('vendor.voyager.us-customer-invoice.pdf',$data);
//return(PDF::loadView('vendor.voyager.us-estimate-invoice.pdf', $data));
        // try{
        Mail::send('vendor.voyager.us-customer-invoice.email',compact('invoice','data','receive_amount'), function($message)use($data,$pdf) {
            $message->to($data["email"], $data["client_name"])->cc($data["cc"])->cc($data["bcc"])
                ->subject($data["subject"]) ->attachData($pdf->output(), "Invoice.pdf");
            $message->from('sales@print247.us','Invoice');

        });

        return redirect('admin/us-customer-invoice')->with(['message'=>'Mail sent','alert-type'=>'success']) ;
    }

    public function download_pdf($id){


        $invoice = UsCustomerInvoice::with('invoice_detail')->find($id);
        foreach($invoice->invoice_detail as $detail){
            $s_heading=($this->makeBoldText($detail->heading));
            $s_detail=($this->makeBoldText($detail->detail));
            $detail->s_heading=$s_heading;
            $detail->s_detail=$s_detail;

        }
        $receive_amount=Customer::where('type','usa')->with(['open_close_payments'=>function ($q) use($id) {
            $q->where('invoice_no',$id);
        }])->find($invoice->customer_id);
        $receive_amount=$receive_amount->open_close_payments->sum('amount');
        $customers=Customer::where('type','usa')->with(['open_close_payments'=>function ($q) use($id) {
            $q->where('invoice_no',null);
        }])->find($invoice->customer_id);
        $pdf = PDF::loadView('vendor.voyager.us-customer-invoice.pdf', compact('invoice','customers','receive_amount','id'));

        //dd($pdf);
        return $pdf->download($invoice->customer->company_name.' Invoice.pdf');

    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request,$id)
    {
        $pkr=$request->pkr;
        $invoice=UsCustomerInvoice::find($id);
        foreach($invoice->invoice_detail as $detail){
            $s_heading=($this->makeBoldText($detail->heading));
            $s_detail=($this->makeBoldText($detail->detail));
            $detail->s_heading=$s_heading;
            $detail->s_detail=$s_detail;

        }
        $receive_amount=Customer::where('type','usa')->with(['open_close_payments'=>function ($q) use($id) {
            $q->where('invoice_no',$id);
        }])->find($invoice->customer_id);
        $receive_amount=$receive_amount->open_close_payments->sum('amount');
        $customers=Customer::where('type','usa')->with(['open_close_payments'=>function ($q) use($id) {
            $q->where('invoice_no',null);
        }])->find($invoice->customer_id);
        if(@$_REQUEST['type']==1){
            return view('vendor.voyager.us-customer-invoice.pdf2',compact('invoice','customers','receive_amount','id','pkr'));

        }

        return view('vendor.voyager.us-customer-invoice.read',compact('invoice','customers','receive_amount','id','pkr'));
    }
    public function create_auto(Request $request,$id)
    {
       // dd('ok');
        $maxId=UsCustomerInvoice::max('id');
        $quotation=UsCustomerQuotation::find($id);
        $customers=Customer::where('type','usa')->with('open_payments')->get();
        $ship_tos=CustomerShipTo::orderBy('id','desc')->get();

//        $quotation->status_migrate=1;
//        $quotation->save();
        return view('vendor.voyager.us-customer-invoice.create_auto',compact('quotation','customers','ship_tos','maxId'));
    }

//    public function close_form($id)
//    {
//        $invoice=UsCustomerInvoice::find($id);
//        foreach($invoice->invoice_detail as $detail){
//            $s_heading=($this->makeBoldText($detail->heading));
//            $s_detail=($this->makeBoldText($detail->detail));
//            $detail->s_heading=$s_heading;
//            $detail->s_detail=$s_detail;
//
//        }
//        $receive_amount=Customer::where('type','usa')->with(['open_close_payments'=>function ($q) use($id) {
//            $q->where('invoice_no',$id);
//        }])->find($invoice->customer_id);
//        $receive_amount=$receive_amount->open_close_payments->sum('amount');
//        $customers=Customer::where('type','usa')->with(['open_close_payments'=>function ($q) use($id) {
//            $q->where('invoice_no',null);
//        }])->find($invoice->customer_id);
//        return view('vendor.voyager.us-customer-invoice.close_form',compact('invoice','customers','receive_amount','id'));
//    }
    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $customers=Customer::where('type','usa')->with(['open_close_payments'=>function ($q) use($id) {
            $q->where('invoice_no',$id)->orwhere('invoice_no',null);
        }])->get();
//dd($customers);

        $invoice=UsCustomerInvoice::find($id);
//        dd($invoice->invoice_detail);
//        $customers=Customer::where('type','usa')->get();
        $ship_tos=CustomerShipTo::orderBy('id','desc')->get();
        return view('vendor.voyager.us-customer-invoice.edit',compact('invoice','customers','ship_tos'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
//        dd($request->all());
//        try {
        $us_customer_inv=UsCustomerInvoice::find($id);
        $us_customer_inv->inv_type="invoice";
        $us_customer_inv->customer_id=$request->customer_id;
        $us_customer_inv->ship_to=$request->ship_to;
        $time=date('H:i:s');
        $date=$request->date;
        $combinedDT = date('Y-m-d H:i:s', strtotime("$date $time"));
        $us_customer_inv->date=$combinedDT;
        $us_customer_inv->sale_person=$request->sale_person;
        $us_customer_inv->po_num=$request->po_num;
        $us_customer_inv->ship_via=$request->ship_via;
        $us_customer_inv->expected_delivery_date=$request->expected_delivery_date;
        $us_customer_inv->sub_total=$request->sub_total;
        $us_customer_inv->tax_per=$request->tax_per;
        $us_customer_inv->tax=$request->tax;
        $us_customer_inv->discount_amount=$request->discount_amount;
        $us_customer_inv->total=$request->total;
        $us_customer_inv->terms=json_encode($request->terms);
        $us_customer_inv->save();
        $invoice_detail_id = array();
        $j = 0;
        foreach ($request->heading as $key=> $heading){
            if ($request->invoice_detail_id[$key] != null){

                $invoice_detail_id[$j]=$request->invoice_detail_id[$key];

                $us_customer_inv_detail=UsCustomerInvoiceDetail::find($request->invoice_detail_id[$key]);
                $us_customer_inv_detail->invoice_id=$id;
                $us_customer_inv_detail->heading=$heading;
                $us_customer_inv_detail->detail=$request->detail[$key];
                $us_customer_inv_detail->unit_quantity=$request->unit_quantity[$key];
                $us_customer_inv_detail->unit_price=$request->unit_price[$key];
                $us_customer_inv_detail->line_total=$request->line_total[$key];
                $us_customer_inv_detail->save();
                $j++;

            }elseif ($request->invoice_detail_id[$key] == null){

                $us_customer_inv_detail=new UsCustomerInvoiceDetail();
                $us_customer_inv_detail->invoice_id=$id;
                $us_customer_inv_detail->heading=$heading;
                $us_customer_inv_detail->detail=$request->detail[$key];
                $us_customer_inv_detail->unit_quantity=$request->unit_quantity[$key];
                $us_customer_inv_detail->unit_price=$request->unit_price[$key];
                $us_customer_inv_detail->line_total=$request->line_total[$key];
                $us_customer_inv_detail->save();
                $invoice_detail_id[$j] = $us_customer_inv_detail->id;
                $j++;
            }

        }
        $payment_invoice_change=PaymentTransaction::where('invoice_no',$id)->get();
foreach ($payment_invoice_change as $pt){
    $payment_transaction=PaymentTransaction::find($pt->id);
    $payment_transaction->invoice_no=null;
//    dd($payment_transaction);
    $payment_transaction->save();
}
if(!empty($request->payment_id)){
        foreach ($request->payment_id as $pid) {

            $payment_transaction = PaymentTransaction::find($pid);
            $payment_transaction->invoice_no = $id;
            $payment_transaction->save();
        }}
//        dd($request->all(),$invoice_detail_id);

        $data = UsCustomerInvoiceDetail::where('invoice_id', $id)->whereNotIn('id', $invoice_detail_id)->delete();
        return redirect('admin/us-customer-invoice')->with(['message'=>'Successfully Updated','alert-type'=>'info']);
//        }catch (\Exception $e){
//            dd($e);
//            return view('errors.404');
//        }
    }
    public function close_form_update_old(Request $request,$id){
//        dd($request);
        if(!empty($request->payment_id)){
            foreach ($request->payment_id as $pid) {

                $payment_transaction = PaymentTransaction::find($pid);
                $payment_transaction->invoice_no = $id;
                $payment_transaction->save();
            }}
        $us_customer_inv=UsCustomerInvoice::find($id);
        (int) $discount_amount=$us_customer_inv->discount_amount;
        (int) $total=$us_customer_inv->total;

        (int)$discount=$request->discount;
        (int) $sum=$discount+$discount_amount;
        (int) $sum2=$total-$discount;

        $us_customer_inv->discount_amount=$sum;
        $us_customer_inv->total=$sum2;

        $us_customer_inv->status=1;
        $us_customer_inv->save();
        return redirect('admin/us-customer-invoice')->with(['message'=>'Successfully Updated','alert-type'=>'info']);

    }

    public function close_form_update(Request $request, $id)
    {
        $data = UsCustomerInvoice::find($id);


        $invoice = UsCustomerInvoice::where('customer_id', $data->customer_id)->where('status', 1)->sum('total');
        $paid = PaymentTransaction::where('reference_id', $data->customer_id)->where('reference_type', 'customer')->sum('amount');
        $inv_total = $data->total + $invoice;
        if ($inv_total <= $paid) {

            $data->status = 1;
            $data->save();
            return redirect('admin/us-customer-invoice')->with(['message' => 'Successfully Paid Invoice', 'alert-type' => 'info']);

        } else {

            return redirect('admin/us-customer-invoice')->with(['message' => 'UnSuccessfully Paid Invoice', 'alert-type' => 'error']);

        }


    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
        //dd($id);
        UsCustomerInvoice::find($id)->delete();
        UsCustomerInvoiceDetail::where('invoice_id',$id)->delete();
        return redirect('admin/us-customer-invoice')->with(['message'=>'Successfully Deleted','alert-type'=>'info']);

    }
    public function export_csv()
    {
        $total=UsCustomerInvoice::where('inv_type','invoice')->
            selectRaw("SUM(total) as total")->selectRaw("customer_id")
            ->groupBy('customer_id')
            ->get();

foreach($total as $totals) {
    $customer_id=$totals->customer_id;
    if ($customer_id == "0") {
        dd('in working');
        $payment_transactions = PaymentTransaction::where('transaction_type', '=', 'payment_in')->where('reference_type', '=', 'customer')->get();

        $customer_invoices = UsCustomerInvoice::where('inv_type', '=', 'invoice')->get();
    } else {
        $payment_transactions_before = PaymentTransaction::where('transaction_type', '=', 'payment_in')->where('reference_id', '=', $customer_id)->where('reference_type', '=', 'customer')
          ->with('customer')->sum('amount');

        $customer_invoices_before = UsCustomerInvoice::where('inv_type', '=', 'invoice')->where('customer_id', '=', $customer_id)->with('invoice_detail', 'customer')
        ->sum('total');

        $sale_return_before = UsCustomerInvoice::where('inv_type', '=', 'sale_return')->where('customer_id', '=', $customer_id)->with('invoice_detail', 'customer')
            ->sum('total');

        $payment_refund_before = PaymentTransaction::where('transaction_type', '=', 'payment_in')->where('reference_id', '=', $customer_id)->where('reference_type', '=', 'refund')->with('customer')
            ->sum('amount');

        $payment_transactions = PaymentTransaction::where('transaction_type', '=', 'payment_in')->where('reference_id', '=', $customer_id)->where('reference_type', '=', 'customer')->with('customer', 'invoice')
->get();

        $customer_invoices = UsCustomerInvoice::where('inv_type', '=', 'invoice')->where('customer_id', '=', $customer_id)->with('invoice_detail', 'customer')
           ->get();

        $sale_return = UsCustomerInvoice::where('inv_type', '=', 'sale_return')->where('customer_id', '=', $customer_id)->with('invoice_detail', 'customer')
    ->get();

        $payment_refund = PaymentTransaction::where('transaction_type', '=', 'payment_in')->where('reference_id', '=', $customer_id)->where('reference_type', '=', 'refund')->with('customer')
        ->get();
        $brought_forward = 0;
//            dd($brought_forward,$customer_invoices_before,$payment_refund_before,$sale_return_before,$payment_transactions_before);
//            dd($brought_forward,$payment_transactions,$customer_invoices,$sale_return,$payment_refund);
    }


    $result1 = $payment_transactions->merge($customer_invoices);
    $result2 = $result1->merge($sale_return);
    $result = $result2->merge($payment_refund);

    $result = json_decode($result, true);

    $temp = 0;
    $temp = $temp + $brought_forward;
//        $monthly_expense = 0;
    $data = [];
    foreach ($result as $key => $results) {

        if (@$results['amount'] && $results['reference_type'] == 'customer' || @$results['amount'] == '0') {

            $data[$key]['payment'] = $results['amount'];
            $temp = $temp - $results['amount'];
            $data[$key]['balance'] = $temp;
            $data[$key]['voucher'] = $results['ref_xid'];
            $data[$key]['created_at'] = $results['date'];
            $data[$key]['customer_id'] = $results['reference_id'];
            $data[$key]['customer_name'] = $results['customer']["company_name"];
            $data[$key]['type'] = 'customer_payment';
            $data[$key]['sr'] = ($key + 1);
            if (!empty($results['invoice_no'])) {
                $data[$key]['narration'] = 'Payment Against' . ' on Inv#' . $results['invoice']['inv_ref'] . '  on' . Date('d-M-Y', strtotime($results['date']));
            } else {
                $data[$key]['narration'] = 'Payment Against' . ' on Inv#[] on' . Date('d-M-Y', strtotime($results['date']));

            }
        } elseif (@$results['total'] && $results['inv_type'] == "invoice" || @$results['total'] == '0') {

            $data[$key]['inv_amount'] = $results['total'];
            $temp = $temp + $results['total'];
            $data[$key]['balance'] = $temp;
            $data[$key]['voucher'] = 'INV#-' . $results['inv_ref'];
            $data[$key]['created_at'] = $results['date'];
            $data[$key]['customer_id'] = $results['customer_id'];
            $data[$key]['customer_name'] = $results['customer']["company_name"];
            $data[$key]['type'] = 'invoice';
            $data[$key]['sr'] = ($key + 1);

            $data[$key]['narration'] = 'Invoice Sent' . ' on ' . Date('d-M-Y', strtotime($results['date']));

        } elseif (@$results['total'] && $results['inv_type'] == "sale_return" || @$results['total'] == '0') {

            $data[$key]['return_amount'] = $results['total'];
            $temp = $temp - $results['total'];
            $data[$key]['balance'] = $temp;
            $data[$key]['voucher'] = 'SRT#' . $results['id'];
            $data[$key]['created_at'] = $results['date'];
            $data[$key]['customer_id'] = $results['customer_id'];
            $data[$key]['customer_name'] = $results['customer']["company_name"];
            $data[$key]['type'] = 'sale_return';
            $data[$key]['sr'] = ($key + 1);

            $data[$key]['narration'] = 'Sale Return' . ' on ' . Date('d-M-Y', strtotime($results['date']));
        } elseif (@$results['amount'] && $results['reference_type'] == 'refund' || @$results['amount'] == '0') {

            $data[$key]['payment'] = $results['amount'];
            $temp = $temp + $results['amount'];
            $data[$key]['balance'] = $temp;
            $data[$key]['voucher'] = $results['ref_xid'];
            $data[$key]['created_at'] = $results['date'];
            $data[$key]['customer_id'] = $results['reference_id'];
            $data[$key]['customer_name'] = $results['customer']["company_name"];
            $data[$key]['type'] = 'refund';
            $data[$key]['sr'] = ($key + 1);

            $data[$key]['narration'] = 'Payment Refund' . ' on ' . Date('d-M-Y', strtotime($results['date']));
        }
    }

//        $customers_ledger = $customers;


    $customer_ledgers = $data;

    $group = array();

    foreach ($customer_ledgers as $value) {
        $group[$value['customer_id']][] = $value;
    }


    $g_customer_ledger = $group;
$totals->temp=$temp;
//    $customers = Customer::orderBy('id', "desc")->uscustomer()->get();
}
//dd($total);
        return view('vendor.voyager.us-customer-invoice.export',compact('total'));

        //
    }
}
