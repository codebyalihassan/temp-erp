<?php

namespace App\Http\Controllers;

use App\BiotechBasePrice;
use App\ClearImageBasePrice;
use App\ClearImageCostCalculator;
use App\Http\Controllers\Controller;
use App\JobcardCostCalculator;
use App\LabelPriceCalculator;
use App\LabelPriceCalJobProcess;
use App\LamitechBoard;
use App\LamitechPattern;
use App\Machine;
use App\ClearImageBoard;
use Illuminate\Http\Request;
use function view;

class CostCalculatorController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $cost=ClearImageCostCalculator::all();
//dd($cost);
        return view('vendor.voyager.jobcard-cost-calculator.browse',compact('cost'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $boards=ClearImageBoard::all();
        $quot_id=JobcardCostCalculator::max('id');
        $machines=Machine::where('active',1)->get();
        $jobcard_baseprices=BiotechBasePrice::where('type','jobcard_process')->get();
        $clear_image_base_price=ClearImageBasePrice::all();




//        dd(ClearImageBasePrice::getValueById(1));

//dd($machines);

        return view('vendor.voyager.jobcard-cost-calculator.create',compact('quot_id','machines','boards','jobcard_baseprices'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        $cost=new ClearImageCostCalculator();
        $cost->job_name = $request->job_name;
        $cost->board_id = $request->board_id;
        $cost->job_date = $request->job_date;
        $cost->length = $request->length;
        $cost->width = $request->width;
        $cost->quantity = $request->quantity;
        $cost->box_per_sheet = $request->box_per_sheet;
        $cost->sheet_quantity = $request->sheet_quantity;
        $cost->machine_name = $request->machine_name;
        $cost->colorname = $request->colorname;
        $cost->job_process = json_encode($request->job_process);
        $cost->calculation_view1 = json_encode($request->check1);
        $cost->calculation_view2 = json_encode($request->check2);
        $cost->calculation_view3 = json_encode($request->check3);
        $cost->die_tool = $request->die_tool;
        $cost->embose_tool = $request->embose_tool;
        $cost->total_price = $request->total_price;
        $cost->unit_price = $request->unit_price;
        $cost->setup_sheet = $request->setup_sheet;
        $cost->save();

        return redirect('admin/jobcard-cost-calculators');


    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {


        $boards=ClearImageBoard::all();
        $quot_id=JobcardCostCalculator::max('id');
        $machines=Machine::all();
        $jobcard_baseprices=BiotechBasePrice::where('type','jobcard_process')->get();
        $cost=ClearImageCostCalculator::find($id);


        return view('vendor.voyager.jobcard-cost-calculator.view',compact('quot_id','machines','boards','jobcard_baseprices','cost'));

        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
//        alert('as');

        $patterns=BiotechBasePrice::where('type','display_name_film')->get();
        $boards=BiotechBasePrice::where('type','board')->get();
        $quot_id=JobcardCostCalculator::max('id');
        $machines=Machine::with('baseprice')->where('type','printing')->get();
        $jobcard_baseprices=BiotechBasePrice::where('type','jobcard_process')->get();
        $cost=JobcardCostCalculator::with('board','pattern')->find($id);


        return view('vendor.voyager.jobcard-cost-calculator.edit',compact('quot_id','machines','patterns','boards','jobcard_baseprices','cost'));



        //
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
        $cost=JobcardCostCalculator::find($id);
        $cost->jobname=$request->job_name;
        $cost->date=$request->job_date;
        $cost->machine_name=json_encode($request->machine_name);
        $cost->board_id=$request->board_id;
        $cost->gram=$request->gram;
        $cost->pattern_id=$request->pattern_id;
        $cost->film_per_sqm=$request->fps;
        $cost->rate_per_kg=$request->rpk;
        $cost->rate_per_sqm=$request->rps;
        $cost->width=$request->width;
        $cost->cutoff=$request->cutoff;
        $cost->quantity=$request->quantity;
        $cost->total_waste_packing_cost=$request->total_waste_packing_cost;
        $cost->rate_per_sheet=$request->rate_per_sheet;
        $cost->box_per_sheet=$request->box_per_sheet;
        $cost->freight=$request->freight;
        $cost->profit=$request->profit;
        $cost->sqm=$request->sqm;
        $cost->pricesqm=$request->pricesqm;
        $cost->colorname=$request->colorname;
        $cost->initial_cost=$request->initial_cost;
        $cost->sumcolor=$request->sumcolor;
        $cost->job_card_color=$request->job_card_color;
        $cost->quote_price=$request->quote_price;
        $cost->uv_varnish=$request->uv_varnish;
        $cost->special_uv=$request->special_uv;
        $cost->emboss_cost=$request->emboss_cost;
        $cost->die_cost=$request->die_cost;
        $cost->pasting_cost=$request->pasting_cost;
        $cost->sheetcost=$request->sheetcost;
        $cost->cost=$request->cost;
        $cost->lemi_exp=$request->lemi_exp;
        $cost->total_cost_of_sheet=$request->total_cost_of_sheet;
        $cost->save();
        return redirect('admin/jobcard-cost-calculators');

        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request)
    {
        $id=$request->deleteid;
        $del=ClearImageCostCalculator::find($id);
        $del->delete();
        return redirect('admin/jobcard-cost-calculators')->with(['message'=>'Deleted Successfully','alert-type'=>'error']);
        //
    }
}
