<?php

namespace App\Http\Controllers;

use App\CountrySource;
use App\FinishingSourcePrice;
use App\Models\FileType;
use App\Models\Location;
use App\XmlMachine;
use Illuminate\Http\Request;

class XMLMachineController extends Controller
{
    public function index()
    {
        $machines = XmlMachine::get();
        return view('vendor.voyager.xml-machines.browse', compact('machines'));
    }

    public function create()
    {
        $machines = XmlMachine::all();
        $countries = CountrySource::all();
        $types = FileType::all();
        $locations = Location::all();
        return view('vendor.voyager.xml-machines.create-edit',compact('countries','types','locations','machines'));
    }

    public function store(Request $request)
    {
        return $this->storeAndUpdate($request);
    }

    public function edit($id)
    {
        $machine = XmlMachine::find($id);
        $countries = CountrySource::all();
        $types = FileType::all();
        $locations = Location::all();
        return view('vendor.voyager.xml-machines.create-edit', compact('countries','types','locations','machine'));
    }

    public function update(Request $request, $id)
    {
        return $this->storeAndUpdate($request,$id);
    }

    public function destroy($id)
    {
        $machine = XmlMachine::find($id);
        if ($machine) {
            FinishingSourcePrice::where("machine_id",$id)->delete();
            $machine->delete();
            return redirect('admin/xml-machines')->with(['message' => 'Deleted Successfully', 'alert-type' => 'success']);
        }
        return redirect()->back()->with(['message' => 'Record Not Found', 'alert-type' => 'error']);

    }

    public function updateStatus(Request $request, $id)
    {
        $machine = XmlMachine::find($id);
        if ($machine) {
            $machine->status = $request->status;
            $machine->save();
            return redirect()->back()->with(['message' => 'Status Updated Successfully', 'alert-type' => 'success']);
        }
        return redirect()->back()->with(['message' => 'Record Not Found', 'alert-type' => 'error']);
    }

    protected function storeAndUpdate($request, $id = null)
    {

        try {
            $machine = XmlMachine::find($id) ?? new XmlMachine();
            $machine->name = $request->name;
            $machine->color = $request->color;
            $machine->die_cutting = $request->die_cutting;
            $machine->die_making = $request->die_making;
            $machine->material = $request->material;
            $machine->machine_inflow_name = $request->machine_inflow_name;
            $machine->country = $request->country;
            $machine->file_type = $request->file_type;
            $machine->location_id = $request->location_id;
            $machine->max_color = $request->max_color;
            $machine->qty_check = $request->qty_check;
            $machine->width = $request->width;
            $machine->length = $request->length;
            $machine->save();

            if(!$id){
                $country_id = $request->country;
                $machine_id = $machine->id;
                $finishingSourcePrices = FinishingSourcePrice::where("machine_id",$request->clone_from)->get()->toArray();
                if($finishingSourcePrices){
                    $finishingSourcePrices = array_map(function ($item) use ($machine_id,$country_id){
                        unset($item["id"]);
                        $item["country_source_id"] = $country_id;
                        $item["machine_id"] = $machine_id;
                        $item["created_at"] = now();
                        $item["updated_at"] = now();
                        return $item;
                    },$finishingSourcePrices);
                    FinishingSourcePrice::insert($finishingSourcePrices);
                }
            }
            $action = $id ? "Updated" : "Created";
            return redirect('admin/xml-machines')->with(['message' => "$action Successfully", 'alert-type' => 'success']);
        } catch (\Exception $e) {
            return redirect()->back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

    }

}
