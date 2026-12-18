<?php

namespace App\Http\Controllers;

use App\CommercialOrdersIgnorId;
use App\CountrySource;
use App\FinishingAttribute;
use App\FinishingOption;
use App\FinishingSourcePrice;
use App\Machine;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Models\FileType;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\CommercialOrderCategory;
use App\CommercialOrderProduct;
use App\CommercialOrder;
use App\CommercialOrderDetail;
use App\Models\UsOrderMaterial;
use App\Traits\CommercialOrderTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use function PHPUnit\Framework\returnArgument;

class FinishingSourcePriceController extends Controller
{

    public function index()
    {

        $countries=CountrySource::with('countrySourceFileType')->get();
        $machines=Machine::all();

        foreach ($countries as $country){

            foreach ($country->countrySourceFileType as $countrysourcemachine){
                $enable_finishing=$countrysourcemachine->machine->location->location_wise_finishing->pluck('finishing_id')->toArray();
                $finishingoption=FinishingOption::wherein('id',$enable_finishing)->where('file_type',$countrysourcemachine->machine->file_type)->get()->groupBy('finishing_attribute');
//               dd($finishingoption,$enable_finishing,$countrysourcemachine->machine);
                $arrayfinishing=array();
                foreach ($finishingoption as $key=>$singleoption){
                    foreach ($singleoption as $key1=>$singlefinishing){
                        $finishing_price=FinishingSourcePrice::where('finishing_id',$singlefinishing->id)->where('country_source_id',$country->id)->where('type','finishes')->where('machine_id',$countrysourcemachine->machine->id)->first();
                        $singleoption[$key1]->finish_price_all=$finishing_price;
                    }
                    $arrayfinishing[$singleoption[0]->attribute->name]=$singleoption;
                }
                $enable_machine=$countrysourcemachine->machine->location->location_wise_material->pluck('material_id')->toArray();
//                dd($enable_machine);

                $material=UsOrderMaterial::wherein('id',$enable_machine)->where('type',$countrysourcemachine->machine->file_type)->where('active',1)->get();
                foreach ($material as $key=>$singlematerial){
                    $finishing_price=FinishingSourcePrice::where('finishing_id',$singlematerial->id)->where('country_source_id',$country->id)->where('type','material')->where('machine_id',$countrysourcemachine->machine->id)->first();
                    $material[$key]->finish_price_all=$finishing_price;
                }
                $arrayfinishing['material']=$material;
                $countrysourcemachine->finishingattribute=$arrayfinishing;
            }
        }
//        dd($countries);
        $selectOne = true;


        return view('vendor.voyager.finishing-source-price.browse', compact("countries","selectOne"));
    }




    public function create()
    {
        $types = FileType::all();
        $attributes = FinishingAttribute::all();
        return view("vendor.voyager.finishing-options.create",compact("types","attributes"));
    }

    public function store(Request $request)
    {
        return $this->storeAndUpdate($request);
    }

    public function show($id)
    {
        $estimate_invoice = UsEstimateInvoice::where("invoice_type", 1)->where("po_num", $id)->first("id");
        if ($estimate_invoice) {
            $url = "/admin/view_order/{$estimate_invoice->id}";
            return redirect(url($url));
        }
        $commercial_order = CommercialOrder::with('customer', 'order_Detail', 'sale_represent')->find($id);

        $customers = Customer::all();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $categories = CommercialOrderCategory::with("detail")->get();
        $products = CommercialOrderProduct::all();
        $read = $proceed = true;
        return view("vendor.voyager.commercial-orders.create", compact('read','proceed', 'commercial_order', 'customers', "sale_represents", 'products', 'categories'));
    }

    public function edit($id)
    {
        $finishing = FinishingOption::find($id);
        $types = FileType::all();
        $attributes = FinishingAttribute::all();
        return view("vendor.voyager.finishing-options.create",compact("types","attributes","finishing"));
    }

    public function update(Request $request, $id)
    {
        return $this->storeAndUpdate($request, $id);
    }

    public function destroy(Request $request, $id)
    {
        $finishing = FinishingOption::find($id);
        if($finishing){
            $finishing->delete();
        }
        return redirect()->route('voyager.finishing-options.index');
    }

    protected function storeAndUpdate($request, $id = null)
    {
        if($id){
            $finishingOption = FinishingOption::find($id);
        }else{
            $finishingOption=new FinishingOption();
            $max=FinishingOption::max('order_no');
            $finishingOption->order_no=$max+1;
        }


        $finishingOption->name = $request->name;
        $finishingOption->finishing_attribute = $request->finishing_attribute;
        $finishingOption->price = $request->price;
        $finishingOption->unit = $request->unit;
        $finishingOption->value = $request->value;
        $finishingOption->file_type = $request->file_type;
        $finishingOption->save_attribute = $request->save_attribute;
        $finishingOption->select_type = $request->select_type;
        $finishingOption->class_name = $request->class_name;
        $finishingOption->input = $request->input;
        $finishingOption->save();
        return redirect()->route('voyager.finishing-options.index');
    }






}
