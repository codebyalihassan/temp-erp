<?php

namespace App\Http\Controllers\UsCustomers;

use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Http\Controllers\Controller;
use App\Models\UsCustomerInvoice;
use App\Models\UsCustomerQuotation;
use App\Models\UsCustomerQuotationsDetail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Mail;
use phpDocumentor\Descriptor\Interfaces\VisibilityInterface;
use phpDocumentor\Descriptor\Tag\ReturnDescriptor;

class UsCustomerQuoataionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $quotaions=UsCustomerQuotation::orderBy('id','desc')->get();

//        $negative_quotaions=UsCustomerQuotation::with('quotation_detail')->wherehas('quotation_detail',function ($query){
//            $query->where('unit_price','<',0);
//        })->orderBy('id','desc')->get();
//
//        dd($negative_quotaions);

        $arr=[];
        $arr2=[];



//
//        foreach ($quotaions as $quotaion){
//            $invoices=UsCustomerInvoice::orderBy('id','desc')->wheredate('date',$quotaion->date)->where('customer_id',$quotaion->customer_id)->where('sub_total',$quotaion->sub_total)->where('inv_type','invoice')->get();
//            if (count($invoices)> 0){
//                $arr[]=$invoices;
//            }else{
//              $arr2[]=$quotaion;
//            }
//
//        }
//        foreach ($arr2 as $quot){
////            dd($quot);
//            $quot->status_migrate=0;
//            $quot->save();
//        }
//        dd($arr,$arr2);
        return view('vendor.voyager.us-customer-quotations.browse',compact('quotaions'));
    }
    function makeBoldText($orimessage) {
        $styles = array ( '*' => 'b', '_' => 'i', '~' => 'strike');

        return preg_replace_callback('/(?<!\w)([*~_])(.+?)\1(?!\w)/',
            function($m) use($styles) {
                return '<'. $styles[$m[1]]. '>'. $m[2]. '</'. $styles[$m[1]]. '>';
            },
            $orimessage);

    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $customers=Customer::where('type','usa')->get();
        $maxId=UsCustomerQuotation::max('id');

        return view('vendor.voyager.us-customer-quotations.create',compact('customers','maxId'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
//        dd($request->all(),json_encode($request->terms));
        try {
            $us_customer_quot=new UsCustomerQuotation();
            $us_customer_quot->inv_type=$request->inv_type;
            $us_customer_quot->customer_id=$request->customer_id;
            $us_customer_quot->ship_to=$request->ship_to;
            $us_customer_quot->date=$request->date;
            $us_customer_quot->sale_person=$request->sale_person;
            $us_customer_quot->po_num=$request->po_num;
            $us_customer_quot->ship_via=$request->ship_via;
            $us_customer_quot->expected_delivery_date=$request->expected_delivery_date;
            $us_customer_quot->sub_total=$request->sub_total;
            $us_customer_quot->tax_per=$request->tax_per;
            $us_customer_quot->tax=$request->tax;
            $us_customer_quot->discount_amount=$request->discount_amount;
            $us_customer_quot->total=$request->total;
            $us_customer_quot->terms=json_encode($request->terms);
            $us_customer_quot->banks=$request->bank;

            $us_customer_quot->save();

            foreach ($request->heading as $key=> $heading){
                $us_customer_quot_detail=new UsCustomerQuotationsDetail();
                $us_customer_quot_detail->quotation_id=$us_customer_quot->id;
                $us_customer_quot_detail->heading=$heading;
                $us_customer_quot_detail->detail=$request->detail[$key];
                $us_customer_quot_detail->unit_quantity=$request->unit_quantity[$key];
                $us_customer_quot_detail->unit_price=$request->unit_price[$key];
                $us_customer_quot_detail->line_total=$request->line_total[$key];
                $us_customer_quot_detail->save();
            }
            return redirect('admin/us-customer-quotations')->with(['message'=>'Successfully Saved','alert-type'=>'success']);
        }catch (\Exception $e){
            dd($e);
            return view('errors.404');
        }


    }

    public function send_email(Request $request){

        $id=$request->quotation_id;
        $quotation=UsCustomerQuotation::find($id);
        //  dd($request->all(),$quotation);
        $data["email"]=$request->get("email");
        $data["cc"]=$request->get("email_cc");
        $data["bcc"]=$request->get("email_bcc");
        $data["quotation"]=$quotation;
        $data["subject"]='Quotation';
        $data["client_name"]=$quotation->customer->name;

        // $pdf_content = [
        //     'name'          => "Haroon",
        //     // 'content'       => $request->input('message'),
        //     'quotation'       => $quotation,

        // ];


        $pdf = PDF::loadView('vendor.voyager.us-customer-quotations.pdf', $data);

        // return $pdf->download('medium.pdf');
        // try{
        Mail::send('vendor.voyager.us-customer-quotations.email',compact('quotation','data'), function($message)use($data,$pdf) {
            $message->to($data["email"], $data["client_name"])->cc($data["cc"])->cc($data["bcc"])
                ->subject($data["subject"]) ->attachData($pdf->output(), "quotation.pdf");
            $message->from('sales@print247.us','Customer Quotation');

        });

        return redirect('admin/us-customer-quotations')->with(['message'=>'Mail sent','alert-type'=>'success']) ;
    }

    public function download_pdf($id){


        $quotation = UsCustomerQuotation::with('quotation_detail')->find($id);
        foreach($quotation->quotation_detail as $detail){
            $s_heading=($this->makeBoldText($detail->heading));
            $s_detail=($this->makeBoldText($detail->detail));
            $detail->s_heading=$s_heading;
            $detail->s_detail=$s_detail;

        }
//         return view('vendor.voyager.us-customer-quotations.pdf',compact('quotation'));
        $pdf = PDF::loadView('vendor.voyager.us-customer-quotations.pdf', compact('quotation'));;

        //dd($pdf);
        return $pdf->download($quotation->customer->company_name.' QUOTATION.pdf');

    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $quotation=UsCustomerQuotation::find($id);
        foreach($quotation->quotation_detail as $detail){
            $s_heading=($this->makeBoldText($detail->heading));
            $s_detail=($this->makeBoldText($detail->detail));
            $detail->s_heading=$s_heading;
            $detail->s_detail=$s_detail;

        }
        return view('vendor.voyager.us-customer-quotations.read',compact('quotation'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $quotation=UsCustomerQuotation::find($id);
        $customers=Customer::where('type','usa')->get();
        $ship_tos=CustomerShipTo::orderBy('id','desc')->get();
        return view('vendor.voyager.us-customer-quotations.edit',compact('quotation','customers','ship_tos'));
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
            $us_customer_quot=UsCustomerQuotation::find($id);
            $us_customer_quot->inv_type=$request->inv_type;
            $us_customer_quot->customer_id=$request->customer_id;
            $us_customer_quot->ship_to=$request->ship_to;
            $us_customer_quot->date=$request->date;
            $us_customer_quot->sale_person=$request->sale_person;
            $us_customer_quot->po_num=$request->po_num;
            $us_customer_quot->ship_via=$request->ship_via;
            $us_customer_quot->expected_delivery_date=$request->expected_delivery_date;
            $us_customer_quot->sub_total=$request->sub_total;
            $us_customer_quot->tax_per=$request->tax_per;
            $us_customer_quot->tax=$request->tax;
            $us_customer_quot->discount_amount=$request->discount_amount;
            $us_customer_quot->total=$request->total;
            $us_customer_quot->terms=json_encode($request->terms);
            $us_customer_quot->save();
            $quotation_detail_id = array();
            $j = 0;
            foreach ($request->heading as $key=> $heading){
                if ($request->quotation_detail_id[$key] != null){
                    $quotation_detail_id[$j]=$request->quotation_detail_id[$key];
                    $us_customer_quot_detail=UsCustomerQuotationsDetail::find($request->quotation_detail_id[$key]);
                    $us_customer_quot_detail->quotation_id=$id;
                    $us_customer_quot_detail->heading=$heading;
                    $us_customer_quot_detail->detail=$request->detail[$key];
                    $us_customer_quot_detail->unit_quantity=$request->unit_quantity[$key];
                    $us_customer_quot_detail->unit_price=$request->unit_price[$key];
                    $us_customer_quot_detail->line_total=$request->line_total[$key];
                    $us_customer_quot_detail->save();
                    $j++;
                }elseif ($request->quotation_detail_id[$key] == null){
                    $us_customer_quot_detail=new UsCustomerQuotationsDetail();
                    $us_customer_quot_detail->quotation_id=$id;
                    $us_customer_quot_detail->heading=$heading;
                    $us_customer_quot_detail->detail=$request->detail[$key];
                    $us_customer_quot_detail->unit_quantity=$request->unit_quantity[$key];
                    $us_customer_quot_detail->unit_price=$request->unit_price[$key];
                    $us_customer_quot_detail->line_total=$request->line_total[$key];
                    $us_customer_quot_detail->save();
                    $quotation_detail_id[$j] = $us_customer_quot_detail->id;
                    $j++;
                }

            }

            $data = UsCustomerQuotationsDetail::where('quotation_id', $id)->whereNotIn('id', $quotation_detail_id)->delete();
            return redirect('admin/us-customer-quotations')->with(['message'=>'Successfully Updated','alert-type'=>'info']);
//        }catch (\Exception $e){
//            dd($e);
//            return view('errors.404');
//        }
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
      //  dd('ok');
        UsCustomerQuotation::find($id)->delete();
        UsCustomerQuotationsDetail::where('quotation_id', $id)->delete();
        return redirect('admin/us-customer-quotations')->with(['message'=>'Successfully Deleted','alert-type'=>'info']);

    }
    public function cancel_quote($id){
        UsCustomerQuotation::where('id',$id)->update([
            'status_migrate'=>2
        ]);
        return redirect('admin/us-customer-quotations')->with(['message'=>'Successfully Canceled','alert-type'=>'info']);
    }
}
