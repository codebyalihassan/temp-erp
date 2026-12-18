<?php

namespace App\Http\Controllers;

use App\CountrySource;
use App\FinishingOption;
use App\FinishingSourcePrice;
use App\Models\FileType;
use App\Models\Location;
use App\Models\LocationWiseFinishingOption;
use App\Models\LocationWiseMaterialOption;
use App\Models\UsCustomerOrderImg;
use App\Models\UsOrderMaterial;
use App\XmlMachine;
use Illuminate\Http\Request;
use App\Verify;
class LocationWiseFinishingController extends Controller
{
    public function index(Request $request){

        $location=Location::with('location_wise_finishing')->get();
        return view('vendor.voyager.location-wise-finishing.browse', compact('location'));
    }
    public function create()
    {
        $filetype = FileType::all();

        $attributes = FileType::where("id", 2)->first()->all_material_finishes;
        $attributes = $attributes ? json_decode($attributes) : [];
//        dd($attributes);
        $country=CountrySource::all();
        return view('vendor.voyager.location-wise-finishing.create', compact('filetype', 'attributes','country'));
    }
    public function store(Request $request)
    {
        $this->storeAndUpdate($request,null);
        return redirect(url('admin/locations/'));
    }
    public function edit($id)
    {
        $location=Location::with('location_wise_finishing')->find($id);
        $type=$location->type ?? 1;
//dd($location);
        $filetype = FileType::all();
        $attributes = FileType::where("id", $type)->first()->all_material_finishes;
//        dd($attributes);
        $attributes = $attributes ? json_decode($attributes) : [];
        $country=CountrySource::all();
        $location=Location::with('location_wise_finishing')->find($id);

        return view('vendor.voyager.location-wise-finishing.create', compact('filetype', 'attributes','country','location'));
    }
    public function update(Request $request,$id){
        $this->storeAndUpdate($request,$id);
        return redirect(url('admin/locations/'));
    }
    public function storeAndUpdate($data,$id){
//      dd($data,@$data['name']);
        $location = Location::find($id) ?? new Location();
        $location->name=$data->name;
        $location->country=$data->country;
        $location->type=$data->type;
        $location->save();
        $finishIds = [];


// Delete material options not in the new list
        $finishIds = [];
        foreach ($data->options as $single_option) {
            $location_wise_option = LocationWiseFinishingOption::where('finishing_id', $single_option)
                ->where('type', $data->type)
                ->where('location_id', $location->id)
                ->first();
            if (!$location_wise_option) {
                $location_wise_option = new LocationWiseFinishingOption();
                $location_wise_option->finishing_id = $single_option;
                $location_wise_option->type = $data->type;
                $location_wise_option->location_id = $location->id;
                $location_wise_option->save();
            }
            $finishIds[] = $location_wise_option->id; // Add the current ID to keep list
        }
        LocationWiseFinishingOption::where('type', $data->type)->where('location_id', $location->id)->whereNotIn('id', $finishIds)->delete();

// IDs to keep for material options
        $materialIds = [];
        foreach ($data->material as $single_option) {
            $location_wise_option = LocationWiseMaterialOption::where('material_id', $single_option)
                ->where('type', $data->type)
                ->where('location_id', $location->id)
                ->first();
            if (!$location_wise_option) {
                $location_wise_option = new LocationWiseMaterialOption();
                $location_wise_option->material_id = $single_option;
                $location_wise_option->type = $data->type;
                $location_wise_option->location_id = $location->id;
                $location_wise_option->save();
            }
            $materialIds[] = $location_wise_option->id; // Add the current ID to keep list
        }

// Delete material options not in the new list
        LocationWiseMaterialOption::where('type', $data->type)->where('location_id', $location->id)->whereNotIn('id', $materialIds)->delete();



        return 1;
    }


}
