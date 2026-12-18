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
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\CommercialOrderCategory;
use App\CommercialOrderProduct;
use App\CommercialOrder;
use App\CommercialOrderDetail;
use App\Models\UsOrderMaterial;
use App\ProductMachineWisePrice;
use App\Traits\CommercialOrderTrait;
use App\XmlMachine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use function PHPUnit\Framework\returnArgument;

class ProductMachineWisePriceController extends Controller
{

    public function index()
    {

        $countries=CountrySource::where("id",3)->get();


        foreach ($countries as $country) {
            $machines = XmlMachine::where("id", 17)->get();
            foreach ($machines as $machine) {
                $products = UsCustomerOrderImg::where("type", 1)->where("status",1)->get();
                foreach ($products as $product) {
                    $product->all_prices = ProductMachineWisePrice::where("product_id", $product->id)->where("machine_id", $machine->id)->first();
                }
                $machine->selected_products = $products;
            }
            $country->selected_machines = $machines;
        }
        $selectOne = true;


        return view('vendor.voyager.product-machine-wise-prices.browse', compact("countries","selectOne"));
    }




    public function create()
    {
    }

    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $product = UsCustomerOrderImg::find($request->product_id);
            if(!$product){
                return ["status" => "error", "message" => "Product not found"];
            }
            $machine = XmlMachine::find($request->machine_id);
            if(!$machine){
                return ["status" => "error", "message" => "Machine not found"];
            }
            $record = ProductMachineWisePrice::where("product_id", $request->product_id)->where("machine_id", $request->machine_id)->first();
            if(!$record){
                $record = new ProductMachineWisePrice();
                $record->product_id = $request->product_id;
                $record->machine_id = $request->machine_id;
            }
            $record->startup_delay_time = $request->startup_delay_time;
            $record->speed_reduction_factor = $request->speed_reduction_factor;
            $record->save();
            DB::commit();
            return ["status" => "success", "message" => "Updated Successfully"];
        }catch (\Exception $e) {
            DB::rollBack();
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }

    public function show($id)
    {
    }

    public function edit($id)
    {
    }

    public function update(Request $request, $id)
    {
    }

    public function destroy(Request $request, $id)
    {
    }

}
