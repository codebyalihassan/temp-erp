<?php

namespace App\Http\Controllers;

use App\PackingListsCarton;
use App\Traits\ShipmentTracking;
use Illuminate\Http\Request;
use App\Verify;

class PackingListCartonController extends Controller
{
    use ShipmentTracking;

    public function index(Request $request)
    {
        $cartons = PackingListsCarton::orderBY("id","DESC")->get();
        return view('vendor.voyager.packing-lists-cartons.browse', compact('cartons'));

    }

    public function show($id)
    {
        $carton = PackingListsCarton::with("packing_list")->findOrFail($id);
        $siblings = $carton->siblings ? json_decode($carton->siblings) : [];
        return view('vendor.voyager.packing-lists-cartons.read', compact("carton","siblings"));
    }

    public function cartonDetail($trackingNumber): string
    {
        $carton = PackingListsCarton::with("packing_list")->where("tracking_id", $trackingNumber)->first();
        if ($carton) {
            return view('vendor.voyager.packing-lists-cartons.carton-detail', compact('carton'))->render();
        } else {
            return "Carton Not Found";
        }
    }
}
